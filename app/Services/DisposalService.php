<?php

namespace App\Services;

use App\Enums\BatchStatus;
use App\Enums\DisposalStatus;
use App\Enums\MovementType;
use App\Enums\StorageZone;
use App\Models\DisposalRecord;
use App\Models\MedicineBatch;
use App\Models\StockMovement;
use App\Models\StorageLocation;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class DisposalService
{
    public function __construct(
        private readonly AuditLogService $auditLogService,
    ) {}

    public function moveToQuarantine(
        User $user,
        int $batchId,
        ?string $notes = null,
        ?Request $request = null,
    ): DisposalRecord {
        return DB::transaction(function () use ($user, $batchId, $notes, $request): DisposalRecord {
            $batch = MedicineBatch::query()
                ->with(['medicine:id,name,sku', 'storageLocation:id,code,zone'])
                ->whereKey($batchId)
                ->lockForUpdate()
                ->firstOrFail();

            if ($batch->status !== BatchStatus::Active || (int) $batch->current_qty <= 0) {
                throw ValidationException::withMessages([
                    'medicine_batch_id' => 'Hanya batch berstatus aktif dengan stok > 0 yang dapat dipindahkan ke karantina.',
                ]);
            }

            $now = Carbon::now();
            $qty = (int) $batch->current_qty;
            $lossValue = round($qty * (float) $batch->unit_price, 2);

            $quarantineLocation = StorageLocation::query()
                ->where('zone', StorageZone::Quarantine->value)
                ->where('is_active', true)
                ->orderBy('id')
                ->first();

            $oldLocationId = $batch->storage_location_id;

            $batch->status = BatchStatus::Quarantined;
            if ($quarantineLocation) {
                $batch->storage_location_id = $quarantineLocation->id;
            }
            $batch->save();

            $disposalNumber = $this->generateDisposalNumber($now);

            $record = DisposalRecord::query()->create([
                'disposal_number' => $disposalNumber,
                'medicine_batch_id' => $batch->id,
                'quantity' => $qty,
                'loss_value' => $lossValue,
                'status' => DisposalStatus::Quarantined,
                'notes' => $notes ?: 'Dipindahkan ke zona karantina menunggu pemusnahan',
                'quarantined_by' => $user->id,
                'quarantined_at' => $now,
            ]);

            StockMovement::query()->create([
                'medicine_id' => $batch->medicine_id,
                'medicine_batch_id' => $batch->id,
                'movement_type' => MovementType::QuarantineMove,
                'quantity_delta' => 0,
                'balance_before' => $qty,
                'balance_after' => $qty,
                'unit_price_snapshot' => (float) $batch->unit_price,
                'reference_type' => DisposalRecord::class,
                'reference_id' => $record->id,
                'reference_number' => $disposalNumber,
                'performed_by' => $user->id,
                'notes' => sprintf(
                    'Karantina batch %s ke rak %s',
                    $batch->batch_number,
                    $quarantineLocation?->code ?? ($batch->storageLocation?->code ?? 'Karantina'),
                ),
                'occurred_at' => $now,
            ]);

            $this->auditLogService->record(
                user: $user,
                action: 'disposal.quarantined',
                auditableType: DisposalRecord::class,
                auditableId: $record->id,
                description: sprintf(
                    'Memindahkan batch %s (%d unit, kerugian Rp %s) ke karantina (%s).',
                    $batch->batch_number,
                    $qty,
                    number_format($lossValue, 0, ',', '.'),
                    $disposalNumber,
                ),
                oldValues: ['status' => BatchStatus::Active->value, 'storage_location_id' => $oldLocationId],
                newValues: ['status' => BatchStatus::Quarantined->value, 'storage_location_id' => $batch->storage_location_id],
                request: $request,
            );

            return $record;
        });
    }

    public function executeDisposal(
        User $pharmacist,
        DisposalRecord $record,
        string $disposalMethod,
        string $witnessName,
        string $witnessRole,
        ?string $notes = null,
        ?UploadedFile $evidencePhoto = null,
        ?Request $request = null,
    ): DisposalRecord {
        return DB::transaction(function () use (
            $pharmacist,
            $record,
            $disposalMethod,
            $witnessName,
            $witnessRole,
            $notes,
            $evidencePhoto,
            $request,
        ): DisposalRecord {
            $lockedRecord = DisposalRecord::query()
                ->whereKey($record->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedRecord->status !== DisposalStatus::Quarantined) {
                throw ValidationException::withMessages([
                    'status' => 'Batch ini sudah dimusnahkan sebelumnya.',
                ]);
            }

            $batch = MedicineBatch::query()
                ->with(['medicine:id,name,sku'])
                ->whereKey($lockedRecord->medicine_batch_id)
                ->lockForUpdate()
                ->firstOrFail();

            $now = Carbon::now();
            $balanceBefore = (int) $batch->current_qty;
            $qty = max(1, $balanceBefore);
            $lossValue = round($qty * (float) $batch->unit_price, 2);

            $evidencePath = $lockedRecord->evidence_photo_path;
            if ($evidencePhoto !== null) {
                $dir = 'disposals/'.$now->format('Y/m');
                $filename = Str::uuid()->toString().'.'.$evidencePhoto->getClientOriginalExtension();
                $evidencePath = $evidencePhoto->storeAs($dir, $filename, 'private') ?: null;
            }

            $batch->current_qty = 0;
            $batch->status = BatchStatus::Disposed;
            $batch->save();

            StockMovement::query()->create([
                'medicine_id' => $batch->medicine_id,
                'medicine_batch_id' => $batch->id,
                'movement_type' => MovementType::DisposalOut,
                'quantity_delta' => -$qty,
                'balance_before' => $balanceBefore,
                'balance_after' => 0,
                'unit_price_snapshot' => (float) $batch->unit_price,
                'reference_type' => DisposalRecord::class,
                'reference_id' => $lockedRecord->id,
                'reference_number' => $lockedRecord->disposal_number,
                'performed_by' => $pharmacist->id,
                'notes' => sprintf('Pemusnahan (%s) — Saksi: %s (%s)', $disposalMethod, $witnessName, $witnessRole),
                'occurred_at' => $now,
            ]);

            $lockedRecord->update([
                'quantity' => $qty,
                'loss_value' => $lossValue,
                'status' => DisposalStatus::Disposed,
                'disposal_method' => trim($disposalMethod),
                'witness_name' => trim($witnessName),
                'witness_role' => trim($witnessRole),
                'evidence_photo_path' => $evidencePath,
                'notes' => $notes !== null && trim($notes) !== '' ? trim($notes) : $lockedRecord->notes,
                'approved_by' => $pharmacist->id,
                'disposed_at' => $now,
            ]);

            $this->auditLogService->record(
                user: $pharmacist,
                action: 'disposal.executed',
                auditableType: DisposalRecord::class,
                auditableId: $lockedRecord->id,
                description: sprintf(
                    'Mengeksekusi pemusnahan %s untuk batch %s (%d unit, kerugian Rp %s, saksi %s).',
                    $lockedRecord->disposal_number,
                    $batch->batch_number,
                    $qty,
                    number_format($lossValue, 0, ',', '.'),
                    $witnessName,
                ),
                oldValues: ['status' => DisposalStatus::Quarantined->value, 'batch_qty' => $balanceBefore],
                newValues: [
                    'status' => DisposalStatus::Disposed->value,
                    'batch_qty' => 0,
                    'disposal_method' => $disposalMethod,
                    'witness_name' => $witnessName,
                ],
                request: $request,
            );

            return $lockedRecord->refresh();
        });
    }

    private function generateDisposalNumber(Carbon $date): string
    {
        $prefix = 'BAP-'.$date->format('Ym').'-';
        $last = DisposalRecord::query()
            ->where('disposal_number', 'like', $prefix.'%')
            ->lockForUpdate()
            ->orderByDesc('disposal_number')
            ->value('disposal_number');

        $next = is_string($last) ? ((int) Str::after($last, $prefix)) + 1 : 1;

        return sprintf('%s%04d', $prefix, $next);
    }
}
