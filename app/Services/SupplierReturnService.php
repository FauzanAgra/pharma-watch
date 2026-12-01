<?php

namespace App\Services;

use App\Enums\BatchStatus;
use App\Enums\MovementType;
use App\Enums\ReturnStatus;
use App\Models\MedicineBatch;
use App\Models\StockMovement;
use App\Models\SupplierReturn;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class SupplierReturnService
{
    public function __construct(
        private readonly ExpiryClassificationService $expiryService,
        private readonly AuditLogService $auditLogService,
    ) {}

    public function createDraft(
        User $user,
        int $batchId,
        int $quantity,
        string $reason,
        ?Request $request = null,
    ): SupplierReturn {
        return DB::transaction(function () use ($user, $batchId, $quantity, $reason, $request): SupplierReturn {
            $batch = MedicineBatch::query()
                ->with(['medicine:id,name,sku', 'supplier:id,name,return_window_days'])
                ->whereKey($batchId)
                ->lockForUpdate()
                ->firstOrFail();

            if ($batch->status !== BatchStatus::Active || (int) $batch->current_qty <= 0) {
                throw ValidationException::withMessages([
                    'medicine_batch_id' => 'Hanya batch berstatus aktif dengan stok tersedia yang dapat diajukan retur.',
                ]);
            }

            if ($quantity > (int) $batch->current_qty) {
                throw ValidationException::withMessages([
                    'quantity' => sprintf('Jumlah retur melebihi stok batch saat ini (%d unit).', $batch->current_qty),
                ]);
            }

            $eval = $this->expiryService->evaluateBatch($batch);
            if (! $eval['is_return_eligible']) {
                throw ValidationException::withMessages([
                    'medicine_batch_id' => 'Batch ini sudah melewati batas return window PBF atau sudah kadaluarsa. Gunakan alur Karantina & Pemusnahan.',
                ]);
            }

            $now = Carbon::now();
            $returnNumber = $this->generateReturnNumber($now);
            $estimatedValue = round($quantity * (float) $batch->unit_price, 2);

            $supplierReturn = SupplierReturn::query()->create([
                'return_number' => $returnNumber,
                'supplier_id' => $batch->supplier_id,
                'medicine_batch_id' => $batch->id,
                'quantity' => $quantity,
                'estimated_value' => $estimatedValue,
                'status' => ReturnStatus::Draft,
                'reason' => trim($reason),
                'requested_by' => $user->id,
            ]);

            $this->auditLogService->record(
                user: $user,
                action: 'return.draft_created',
                auditableType: SupplierReturn::class,
                auditableId: $supplierReturn->id,
                description: sprintf(
                    'Mengajukan draft retur %s untuk batch %s (%d unit, Rp %s).',
                    $returnNumber,
                    $batch->batch_number,
                    $quantity,
                    number_format($estimatedValue, 0, ',', '.'),
                ),
                newValues: [
                    'return_number' => $returnNumber,
                    'batch_number' => $batch->batch_number,
                    'quantity' => $quantity,
                    'estimated_value' => $estimatedValue,
                ],
                request: $request,
            );

            return $supplierReturn;
        });
    }

    public function approve(User $pharmacist, SupplierReturn $supplierReturn, ?Request $request = null): SupplierReturn
    {
        return DB::transaction(function () use ($pharmacist, $supplierReturn, $request): SupplierReturn {
            $lockedReturn = SupplierReturn::query()
                ->whereKey($supplierReturn->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedReturn->status !== ReturnStatus::Draft) {
                throw ValidationException::withMessages([
                    'status' => 'Hanya pengajuan retur berstatus draft yang dapat disetujui.',
                ]);
            }

            $batch = MedicineBatch::query()
                ->with(['medicine:id,name,sku', 'supplier:id,name'])
                ->whereKey($lockedReturn->medicine_batch_id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($batch->status !== BatchStatus::Active || (int) $batch->current_qty < (int) $lockedReturn->quantity) {
                throw ValidationException::withMessages([
                    'quantity' => sprintf('Stok batch saat ini (%d unit) tidak cukup untuk menyetujui retur %d unit.', $batch->current_qty, $lockedReturn->quantity),
                ]);
            }

            $now = Carbon::now();
            $balanceBefore = (int) $batch->current_qty;
            $qty = (int) $lockedReturn->quantity;
            $balanceAfter = $balanceBefore - $qty;

            $batch->current_qty = $balanceAfter;
            if ($balanceAfter === 0) {
                $batch->status = BatchStatus::Returned;
            }
            $batch->save();

            StockMovement::query()->create([
                'medicine_id' => $batch->medicine_id,
                'medicine_batch_id' => $batch->id,
                'movement_type' => MovementType::ReturnOut,
                'quantity_delta' => -$qty,
                'balance_before' => $balanceBefore,
                'balance_after' => $balanceAfter,
                'unit_price_snapshot' => (float) $batch->unit_price,
                'reference_type' => SupplierReturn::class,
                'reference_id' => $lockedReturn->id,
                'reference_number' => $lockedReturn->return_number,
                'performed_by' => $pharmacist->id,
                'notes' => sprintf('Retur disetujui ke %s: %s', $batch->supplier?->name ?? 'PBF', $lockedReturn->reason),
                'occurred_at' => $now,
            ]);

            $lockedReturn->update([
                'status' => ReturnStatus::Approved,
                'approved_by' => $pharmacist->id,
                'approved_at' => $now,
                'returned_at' => $now,
            ]);

            $this->auditLogService->record(
                user: $pharmacist,
                action: 'return.approved',
                auditableType: SupplierReturn::class,
                auditableId: $lockedReturn->id,
                description: sprintf(
                    'Menyetujui Nota Retur %s (%d unit batch %s, nilai diselamatkan Rp %s).',
                    $lockedReturn->return_number,
                    $qty,
                    $batch->batch_number,
                    number_format((float) $lockedReturn->estimated_value, 0, ',', '.'),
                ),
                oldValues: ['status' => ReturnStatus::Draft->value, 'batch_qty' => $balanceBefore],
                newValues: ['status' => ReturnStatus::Approved->value, 'batch_qty' => $balanceAfter],
                request: $request,
            );

            return $lockedReturn->refresh();
        });
    }

    public function reject(User $pharmacist, SupplierReturn $supplierReturn, ?Request $request = null): SupplierReturn
    {
        return DB::transaction(function () use ($pharmacist, $supplierReturn, $request): SupplierReturn {
            $lockedReturn = SupplierReturn::query()
                ->whereKey($supplierReturn->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedReturn->status !== ReturnStatus::Draft) {
                throw ValidationException::withMessages([
                    'status' => 'Hanya pengajuan retur berstatus draft yang dapat ditolak.',
                ]);
            }

            $lockedReturn->update([
                'status' => ReturnStatus::Rejected,
                'approved_by' => $pharmacist->id,
                'approved_at' => Carbon::now(),
            ]);

            $this->auditLogService->record(
                user: $pharmacist,
                action: 'return.rejected',
                auditableType: SupplierReturn::class,
                auditableId: $lockedReturn->id,
                description: sprintf('Menolak pengajuan retur %s.', $lockedReturn->return_number),
                oldValues: ['status' => ReturnStatus::Draft->value],
                newValues: ['status' => ReturnStatus::Rejected->value],
                request: $request,
            );

            return $lockedReturn->refresh();
        });
    }

    private function generateReturnNumber(Carbon $date): string
    {
        $prefix = 'RET-'.$date->format('Ym').'-';
        $last = SupplierReturn::query()
            ->where('return_number', 'like', $prefix.'%')
            ->lockForUpdate()
            ->orderByDesc('return_number')
            ->value('return_number');

        $next = is_string($last) ? ((int) Str::after($last, $prefix)) + 1 : 1;

        return sprintf('%s%04d', $prefix, $next);
    }
}
