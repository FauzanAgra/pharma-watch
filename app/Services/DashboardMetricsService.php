<?php

namespace App\Services;

use App\Enums\BatchStatus;
use App\Enums\ExpiryTier;
use App\Models\Medicine;
use App\Models\MedicineBatch;
use Illuminate\Support\Carbon;

class DashboardMetricsService
{
    public function __construct(
        private readonly ExpiryClassificationService $expiryService,
        private readonly DeadstockService $deadstockService,
    ) {}

    /**
     * Compute Command Center KPIs, 12-month Expiry Cliff buckets, and urgent action queue without N+1.
     *
     * @return array{
     *     kpis: array<string, mixed>,
     *     expiry_cliff: list<array<string, mixed>>,
     *     urgent_actions: list<array<string, mixed>>,
     *     tier_distribution: array<string, array{count: int, value: float}>
     * }
     */
    public function getMetrics(?Carbon $today = null): array
    {
        $reference = ($today ?? Carbon::today())->copy()->startOfDay();

        $batches = MedicineBatch::query()
            ->with([
                'medicine:id,sku,name,base_unit',
                'supplier:id,code,name,return_window_days',
                'storageLocation:id,code,name,zone',
            ])
            ->whereIn('status', [BatchStatus::Active->value, BatchStatus::Quarantined->value])
            ->where('current_qty', '>', 0)
            ->orderBy('expired_at')
            ->orderBy('id')
            ->get();

        $deadstockMap = $this->deadstockService->evaluateBatches($batches, $reference);

        $totalAssetValue = 0.0;
        $totalActiveUnits = 0;
        $rupiahAtRisk = 0.0;
        $expiredValue = 0.0;
        $expiredCount = 0;
        $criticalValue = 0.0;
        $criticalCount = 0;
        $returnUrgentCount = 0;
        $returnUrgentValue = 0.0;
        $deadstockCount = 0;
        $deadstockWasteValue = 0.0;
        $deadstockWasteQty = 0;

        $tierDistribution = [
            ExpiryTier::Expired->value => ['count' => 0, 'value' => 0.0],
            ExpiryTier::Critical->value => ['count' => 0, 'value' => 0.0],
            ExpiryTier::Warning->value => ['count' => 0, 'value' => 0.0],
            ExpiryTier::Safe->value => ['count' => 0, 'value' => 0.0],
        ];

        // Prepare 12 monthly buckets starting from current month
        $monthBuckets = [];
        $startMonth = $reference->copy()->startOfMonth();
        for ($i = 0; $i < 12; $i++) {
            $monthDate = $startMonth->copy()->addMonths($i);
            $key = $monthDate->format('Y-m');
            $monthBuckets[$key] = [
                'month_key' => $key,
                'label' => $monthDate->translatedFormat('M y'),
                'value' => 0.0,
                'batch_count' => 0,
                'qty' => 0,
                'worst_severity' => 0,
                'tier' => $i < 6 ? ExpiryTier::Critical->value : ExpiryTier::Warning->value,
            ];
        }

        $urgentCandidates = [];

        foreach ($batches as $batch) {
            $eval = $this->expiryService->evaluateBatch($batch, $reference);
            $deadstock = $deadstockMap[$batch->id] ?? null;
            $tier = $eval['expiry_tier'];
            $value = $eval['stock_value'];

            $totalAssetValue = round($totalAssetValue + $value, 2);
            $totalActiveUnits += (int) $batch->current_qty;

            $tierDistribution[$tier->value]['count']++;
            $tierDistribution[$tier->value]['value'] = round($tierDistribution[$tier->value]['value'] + $value, 2);

            if ($tier === ExpiryTier::Expired) {
                $expiredCount++;
                $expiredValue = round($expiredValue + $value, 2);
            } elseif ($tier === ExpiryTier::Critical) {
                $criticalCount++;
                $criticalValue = round($criticalValue + $value, 2);
            }

            if ($eval['is_at_risk']) {
                $rupiahAtRisk = round($rupiahAtRisk + $value, 2);
            }

            if ($eval['is_return_urgent']) {
                $returnUrgentCount++;
                $returnUrgentValue = round($returnUrgentValue + $value, 2);
            }

            if ($deadstock && $deadstock['is_deadstock_risk']) {
                $deadstockCount++;
                $deadstockWasteValue = round($deadstockWasteValue + $deadstock['projected_waste_value'], 2);
                $deadstockWasteQty += (int) $deadstock['projected_waste_qty'];
            }

            // Populate 12-month Expiry Cliff (batches expiring in current month .. +11 months)
            $monthKey = $batch->expired_at->format('Y-m');
            if (isset($monthBuckets[$monthKey])) {
                $monthBuckets[$monthKey]['value'] = round($monthBuckets[$monthKey]['value'] + $value, 2);
                $monthBuckets[$monthKey]['batch_count']++;
                $monthBuckets[$monthKey]['qty'] += (int) $batch->current_qty;
                if ($tier->severity() > $monthBuckets[$monthKey]['worst_severity']) {
                    $monthBuckets[$monthKey]['worst_severity'] = $tier->severity();
                    $monthBuckets[$monthKey]['tier'] = $tier->value;
                }
            }

            // Determine priority for Urgent Action Queue
            $priority = null;
            $actionBadge = null;
            $actionHint = null;

            if ($tier === ExpiryTier::Expired) {
                $priority = 1;
                $actionBadge = 'Expired — Karantina';
                $actionHint = sprintf('Lewat %d hari · Terkunci FEFO', abs($eval['days_until_expiry']));
            } elseif ($eval['is_return_urgent']) {
                $priority = 2;
                $actionBadge = sprintf('Retur H-%d', (int) $eval['days_to_return_deadline']);
                $actionHint = sprintf('Batas retur %s (%s)', $batch->supplier?->code ?? 'PBF', $eval['return_deadline']);
            } elseif ($tier === ExpiryTier::Critical) {
                $priority = 3;
                $actionBadge = 'Kritis < 6 Bln';
                $actionHint = sprintf('ED %d hari lagi · Prioritas FEFO', $eval['days_until_expiry']);
            } elseif ($deadstock && $deadstock['is_deadstock_risk']) {
                $priority = 4;
                $actionBadge = 'Deadstock Risk';
                $actionHint = (string) ($deadstock['reason'] ?? 'Slow moving');
            }

            if ($priority !== null) {
                $urgentCandidates[] = [
                    'priority' => $priority,
                    'days_until_expiry' => $eval['days_until_expiry'],
                    'batch_id' => $batch->id,
                    'sku' => $batch->medicine?->sku ?? '—',
                    'medicine_name' => $batch->medicine?->name ?? '—',
                    'batch_number' => $batch->batch_number,
                    'location_code' => $batch->storageLocation?->code ?? '—',
                    'current_qty' => (int) $batch->current_qty,
                    'base_unit' => $batch->medicine?->base_unit ?? 'Unit',
                    'expired_at_formatted' => $batch->expired_at->format('d M Y'),
                    'expiry_tier' => $tier->value,
                    'stock_value' => $value,
                    'action_badge' => $actionBadge,
                    'action_hint' => $actionHint,
                ];
            }
        }

        usort($urgentCandidates, function (array $a, array $b): int {
            return [$a['priority'], $a['days_until_expiry'], -$a['stock_value']]
                <=> [$b['priority'], $b['days_until_expiry'], -$b['stock_value']];
        });

        $urgentActions = array_map(
            static fn (array $item) => array_diff_key($item, ['priority' => true]),
            array_slice($urgentCandidates, 0, 8),
        );

        $activeSkuCount = Medicine::query()->where('is_active', true)->count();

        $expiryCliff = array_values(array_map(
            static fn (array $bucket) => [
                'month_key' => $bucket['month_key'],
                'label' => $bucket['label'],
                'value' => $bucket['value'],
                'batch_count' => $bucket['batch_count'],
                'qty' => $bucket['qty'],
                'tier' => $bucket['tier'],
            ],
            $monthBuckets,
        ));

        return [
            'kpis' => [
                'rupiah_at_risk' => $rupiahAtRisk,
                'expired_value' => $expiredValue,
                'expired_count' => $expiredCount,
                'critical_value' => $criticalValue,
                'critical_count' => $criticalCount,
                'total_asset_value' => $totalAssetValue,
                'total_active_batches' => $batches->count(),
                'total_active_units' => $totalActiveUnits,
                'active_sku_count' => $activeSkuCount,
                'return_urgent_count' => $returnUrgentCount,
                'return_urgent_value' => $returnUrgentValue,
                'deadstock_count' => $deadstockCount,
                'deadstock_waste_value' => $deadstockWasteValue,
                'deadstock_waste_qty' => $deadstockWasteQty,
            ],
            'expiry_cliff' => $expiryCliff,
            'urgent_actions' => $urgentActions,
            'tier_distribution' => $tierDistribution,
        ];
    }
}
