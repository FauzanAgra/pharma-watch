<?php

namespace App\Services;

use App\Enums\BatchStatus;
use App\Enums\MovementType;
use App\Exceptions\InsufficientActiveStockException;
use App\Models\Medicine;
use App\Models\MedicineBatch;
use App\Models\StockMovement;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class FefoDispensingService
{
    public function __construct(
        private readonly ExpiryClassificationService $expiryService,
        private readonly AuditLogService $auditLogService,
    ) {}

    /**
     * Simulate FEFO batch allocation without mutating database state.
     *
     * @return array{
     *     medicine_id: int,
     *     medicine_name: string,
     *     base_unit: string,
     *     requested_qty: int,
     *     available_active_qty: int,
     *     locked_expired_qty: int,
     *     can_fulfill: bool,
     *     shortfall_qty: int,
     *     total_estimated_value: float,
     *     allocations: list<array<string, mixed>>,
     *     skipped_batches: list<array<string, mixed>>
     * }
     */
    public function previewAllocation(int $medicineId, int $requestedQty, ?Carbon $today = null): array
    {
        $reference = ($today ?? Carbon::today())->copy()->startOfDay();
        $medicine = Medicine::query()->findOrFail($medicineId);

        $batches = MedicineBatch::query()
            ->with(['storageLocation:id,code,name,zone'])
            ->where('medicine_id', $medicineId)
            ->whereIn('status', [BatchStatus::Active->value, BatchStatus::Quarantined->value])
            ->where('current_qty', '>', 0)
            ->orderBy('expired_at')
            ->orderBy('id')
            ->get();

        $eligible = [];
        $skipped = [];
        $availableActiveQty = 0;
        $lockedExpiredQty = 0;

        foreach ($batches as $batch) {
            $daysLeft = $this->expiryService->daysUntilExpiry($batch->expired_at, $reference);
            $tier = $this->expiryService->classifyByDays($daysLeft);

            if ($batch->status !== BatchStatus::Active || $daysLeft <= 0) {
                $lockedExpiredQty += (int) $batch->current_qty;
                $skipped[] = [
                    'batch_id' => $batch->id,
                    'batch_number' => $batch->batch_number,
                    'location_code' => $batch->storageLocation?->code ?? '—',
                    'expired_at' => $batch->expired_at->toDateString(),
                    'expired_at_formatted' => $batch->expired_at->format('d M Y'),
                    'days_until_expiry' => $daysLeft,
                    'current_qty' => (int) $batch->current_qty,
                    'status' => $batch->status->value,
                    'reason' => $daysLeft <= 0 ? 'Kadaluarsa (Terkunci FEFO)' : 'Status Karantina',
                ];

                continue;
            }

            $availableActiveQty += (int) $batch->current_qty;
            $eligible[] = ['batch' => $batch, 'days_left' => $daysLeft, 'tier' => $tier];
        }

        $remaining = max(0, $requestedQty);
        $allocations = [];
        $totalValue = 0.0;

        foreach ($eligible as $entry) {
            if ($remaining <= 0) {
                break;
            }

            /** @var MedicineBatch $batch */
            $batch = $entry['batch'];
            $available = (int) $batch->current_qty;
            $allocated = min($remaining, $available);
            $after = $available - $allocated;
            $subtotal = round($allocated * (float) $batch->unit_price, 2);

            $allocations[] = [
                'batch_id' => $batch->id,
                'batch_number' => $batch->batch_number,
                'location_code' => $batch->storageLocation?->code ?? '—',
                'location_name' => $batch->storageLocation?->name ?? '—',
                'expired_at' => $batch->expired_at->toDateString(),
                'expired_at_formatted' => $batch->expired_at->format('d M Y'),
                'days_until_expiry' => $entry['days_left'],
                'expiry_tier' => $entry['tier']->value,
                'expiry_tier_label' => $entry['tier']->label(),
                'available_qty' => $available,
                'allocated_qty' => $allocated,
                'remaining_after' => $after,
                'will_deplete' => $after === 0,
                'unit_price' => (float) $batch->unit_price,
                'subtotal' => $subtotal,
            ];

            $totalValue = round($totalValue + $subtotal, 2);
            $remaining -= $allocated;
        }

        return [
            'medicine_id' => $medicine->id,
            'medicine_name' => $medicine->name,
            'base_unit' => $medicine->base_unit,
            'requested_qty' => $requestedQty,
            'available_active_qty' => $availableActiveQty,
            'locked_expired_qty' => $lockedExpiredQty,
            'can_fulfill' => $requestedQty > 0 && $availableActiveQty >= $requestedQty,
            'shortfall_qty' => max(0, $requestedQty - $availableActiveQty),
            'total_estimated_value' => $totalValue,
            'allocations' => $allocations,
            'skipped_batches' => $skipped,
        ];
    }

    /**
     * Atomically dispense stock using FEFO order with pessimistic row locks, skipping expired batches.
     *
     * @return array{
     *     reference_number: string,
     *     medicine_name: string,
     *     total_dispensed: int,
     *     total_value: float,
     *     allocations: list<array{batch_id: int, batch_number: string, qty: int, balance_before: int, balance_after: int, depleted: bool}>
     * }
     */
    public function dispense(
        User $user,
        int $medicineId,
        int $requestedQty,
        ?string $referenceNumber = null,
        ?string $notes = null,
        ?Request $request = null,
        ?Carbon $today = null,
    ): array {
        $now = Carbon::now();
        $referenceDay = ($today ?? $now)->copy()->startOfDay();

        return DB::transaction(function () use ($user, $medicineId, $requestedQty, $referenceNumber, $notes, $request, $now, $referenceDay): array {
            $medicine = Medicine::query()->findOrFail($medicineId);

            // Lock eligible active non-expired batches in deterministic FEFO order
            $eligibleBatches = MedicineBatch::query()
                ->where('medicine_id', $medicineId)
                ->where('status', BatchStatus::Active->value)
                ->where('current_qty', '>', 0)
                ->whereDate('expired_at', '>', $referenceDay->toDateString())
                ->orderBy('expired_at')
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            $availableQty = (int) $eligibleBatches->sum('current_qty');

            if ($availableQty < $requestedQty) {
                throw new InsufficientActiveStockException($requestedQty, $availableQty);
            }

            $docRef = trim((string) $referenceNumber);
            if ($docRef === '') {
                $docRef = $this->generateDispensingReference($now);
            }

            $remaining = $requestedQty;
            $allocations = [];
            $totalValue = 0.0;

            foreach ($eligibleBatches as $batch) {
                if ($remaining <= 0) {
                    break;
                }

                $balanceBefore = (int) $batch->current_qty;
                $take = min($remaining, $balanceBefore);
                $balanceAfter = $balanceBefore - $take;
                $depleted = $balanceAfter === 0;

                $batch->current_qty = $balanceAfter;
                if ($depleted) {
                    $batch->status = BatchStatus::Depleted;
                }
                $batch->save();

                StockMovement::query()->create([
                    'medicine_id' => $medicineId,
                    'medicine_batch_id' => $batch->id,
                    'movement_type' => MovementType::OutFefo,
                    'quantity_delta' => -$take,
                    'balance_before' => $balanceBefore,
                    'balance_after' => $balanceAfter,
                    'unit_price_snapshot' => (float) $batch->unit_price,
                    'reference_type' => MedicineBatch::class,
                    'reference_id' => $batch->id,
                    'reference_number' => $docRef,
                    'performed_by' => $user->id,
                    'notes' => $notes ?: 'Pengeluaran FEFO otomatis',
                    'occurred_at' => $now,
                ]);

                $totalValue = round($totalValue + ($take * (float) $batch->unit_price), 2);
                $allocations[] = [
                    'batch_id' => $batch->id,
                    'batch_number' => $batch->batch_number,
                    'qty' => $take,
                    'balance_before' => $balanceBefore,
                    'balance_after' => $balanceAfter,
                    'depleted' => $depleted,
                ];

                $remaining -= $take;
            }

            $batchList = implode(', ', array_map(
                fn (array $a) => sprintf('%s (-%d)', $a['batch_number'], $a['qty']),
                $allocations,
            ));

            $this->auditLogService->record(
                user: $user,
                action: 'dispensing.fefo_completed',
                auditableType: Medicine::class,
                auditableId: $medicine->id,
                description: sprintf(
                    'Pengeluaran FEFO %s: %d %s %s dari batch [%s].',
                    $docRef,
                    $requestedQty,
                    $medicine->base_unit,
                    $medicine->name,
                    $batchList,
                ),
                newValues: [
                    'reference_number' => $docRef,
                    'medicine_id' => $medicine->id,
                    'requested_qty' => $requestedQty,
                    'total_value' => $totalValue,
                    'allocations' => $allocations,
                ],
                request: $request,
            );

            return [
                'reference_number' => $docRef,
                'medicine_name' => $medicine->name,
                'total_dispensed' => $requestedQty,
                'total_value' => $totalValue,
                'allocations' => $allocations,
            ];
        });
    }

    private function generateDispensingReference(Carbon $date): string
    {
        $prefix = 'DSP-'.$date->format('Ym').'-';

        $lastRef = StockMovement::query()
            ->where('movement_type', MovementType::OutFefo->value)
            ->where('reference_number', 'like', $prefix.'%')
            ->lockForUpdate()
            ->orderByDesc('reference_number')
            ->value('reference_number');

        $nextSeq = 1;
        if (is_string($lastRef)) {
            $nextSeq = ((int) Str::after($lastRef, $prefix)) + 1;
        }

        return sprintf('%s%04d', $prefix, $nextSeq);
    }
}
