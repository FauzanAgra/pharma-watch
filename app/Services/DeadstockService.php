<?php

namespace App\Services;

use App\Enums\BatchStatus;
use App\Enums\MovementType;
use App\Models\MedicineBatch;
use App\Models\StockMovement;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

class DeadstockService
{
    public function __construct(
        private readonly ExpiryClassificationService $expiryService,
    ) {}

    /**
     * Evaluate deadstock / projected waste risk across a collection of batches in O(1) DB queries (no N+1).
     *
     * Formula (PRD §9.4):
     * 1. avg_daily_burn = |SUM(out_fefo quantity_delta over last 90 days)| / 90
     * 2. projected_demand_until_ed = floor(avg_daily_burn * max(0, days_until_expiry))
     * 3. available_demand_for_batch = max(0, projected_demand_until_ed - cumulative_earlier_active_batch_stock)
     * 4. projected_waste_qty = max(0, current_qty - available_demand_for_batch)
     * 5. is_deadstock_risk = (0 < days_until_expiry <= 365) && (projected_waste_qty > 0 || (avg_daily_burn == 0 && first_stock_age >= 30d))
     *
     * @param  Collection<int, MedicineBatch>  $batches
     * @return array<int, array{
     *     avg_daily_burn: float,
     *     total_90d_out: int,
     *     cumulative_earlier_stock: int,
     *     projected_demand_until_ed: int,
     *     available_demand_for_batch: int,
     *     projected_waste_qty: int,
     *     projected_waste_value: float,
     *     is_zero_movement_30d: bool,
     *     is_deadstock_risk: bool,
     *     reason: string|null
     * }>
     */
    public function evaluateBatches(Collection $batches, ?Carbon $today = null): array
    {
        if ($batches->isEmpty()) {
            return [];
        }

        $reference = ($today ?? Carbon::today())->copy()->startOfDay();
        $windowStart = $reference->copy()->subDays(90)->startOfDay();
        $windowEnd = $reference->copy()->endOfDay();
        $warningDays = (int) config('pharmawatch.expiry_warning_days', 365);

        $medicineIds = $batches->pluck('medicine_id')->unique()->values()->all();

        // 1. 90-day out_fefo totals per medicine
        $burnTotals = StockMovement::query()
            ->selectRaw('medicine_id, SUM(ABS(quantity_delta)) as total_out')
            ->whereIn('medicine_id', $medicineIds)
            ->where('movement_type', MovementType::OutFefo->value)
            ->whereBetween('occurred_at', [$windowStart, $windowEnd])
            ->groupBy('medicine_id')
            ->pluck('total_out', 'medicine_id');

        // 2. Earliest recorded batch creation date per medicine (for 30-day zero-movement rule)
        $firstBatchDates = MedicineBatch::query()
            ->selectRaw('medicine_id, MIN(created_at) as first_created_at')
            ->whereIn('medicine_id', $medicineIds)
            ->groupBy('medicine_id')
            ->pluck('first_created_at', 'medicine_id');

        // 3. Full active FEFO queue per medicine (unexpired, active, current_qty > 0)
        $activeQueueByMedicine = MedicineBatch::query()
            ->select(['id', 'medicine_id', 'expired_at', 'current_qty'])
            ->whereIn('medicine_id', $medicineIds)
            ->where('status', BatchStatus::Active->value)
            ->where('current_qty', '>', 0)
            ->whereDate('expired_at', '>', $reference->toDateString())
            ->orderBy('expired_at')
            ->orderBy('id')
            ->get()
            ->groupBy('medicine_id');

        // Precompute cumulative earlier active stock per batch_id in FEFO order
        $earlierStockByBatchId = [];
        foreach ($activeQueueByMedicine as $queue) {
            $running = 0;
            foreach ($queue as $queuedBatch) {
                $earlierStockByBatchId[$queuedBatch->id] = $running;
                $running += (int) $queuedBatch->current_qty;
            }
        }

        $results = [];

        foreach ($batches as $batch) {
            $medicineId = (int) $batch->medicine_id;
            $total90dOut = (int) ($burnTotals[$medicineId] ?? 0);
            $avgDailyBurn = $total90dOut / 90.0;
            $daysUntilExpiry = $this->expiryService->daysUntilExpiry($batch->expired_at, $reference);

            $firstCreatedRaw = $firstBatchDates[$medicineId] ?? $batch->created_at;
            $firstStockAgeDays = $firstCreatedRaw
                ? (int) Carbon::parse($firstCreatedRaw)->startOfDay()->diffInDays($reference, false)
                : 0;

            $isZeroMovement30d = $total90dOut === 0 && $firstStockAgeDays >= 30;

            if (
                $batch->status !== BatchStatus::Active
                || (int) $batch->current_qty <= 0
                || $daysUntilExpiry <= 0
                || $daysUntilExpiry > $warningDays
            ) {
                $results[$batch->id] = [
                    'avg_daily_burn' => round($avgDailyBurn, 2),
                    'total_90d_out' => $total90dOut,
                    'cumulative_earlier_stock' => $earlierStockByBatchId[$batch->id] ?? 0,
                    'projected_demand_until_ed' => $daysUntilExpiry > 0 ? (int) floor($avgDailyBurn * $daysUntilExpiry) : 0,
                    'available_demand_for_batch' => 0,
                    'projected_waste_qty' => 0,
                    'projected_waste_value' => 0.0,
                    'is_zero_movement_30d' => $isZeroMovement30d,
                    'is_deadstock_risk' => false,
                    'reason' => null,
                ];

                continue;
            }

            $cumulativeEarlier = $earlierStockByBatchId[$batch->id] ?? 0;
            $projectedDemandUntilEd = (int) floor($avgDailyBurn * $daysUntilExpiry);
            $availableDemand = max(0, $projectedDemandUntilEd - $cumulativeEarlier);
            $projectedWasteQty = max(0, (int) $batch->current_qty - $availableDemand);
            $isDeadstockRisk = $projectedWasteQty > 0 || $isZeroMovement30d;

            $reason = null;
            if ($isZeroMovement30d) {
                $reason = sprintf('Zero movement >= 30 hari (usia stok %d hari)', $firstStockAgeDays);
            } elseif ($projectedWasteQty > 0) {
                $reason = sprintf(
                    'Diproyeksikan sisa %d unit sebelum ED (burn %.2f/hari)',
                    $projectedWasteQty,
                    $avgDailyBurn,
                );
            }

            $results[$batch->id] = [
                'avg_daily_burn' => round($avgDailyBurn, 2),
                'total_90d_out' => $total90dOut,
                'cumulative_earlier_stock' => $cumulativeEarlier,
                'projected_demand_until_ed' => $projectedDemandUntilEd,
                'available_demand_for_batch' => $availableDemand,
                'projected_waste_qty' => $projectedWasteQty,
                'projected_waste_value' => round($projectedWasteQty * (float) $batch->unit_price, 2),
                'is_zero_movement_30d' => $isZeroMovement30d,
                'is_deadstock_risk' => $isDeadstockRisk,
                'reason' => $reason,
            ];
        }

        return $results;
    }
}
