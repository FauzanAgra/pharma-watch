<?php

namespace App\Services;

use App\Enums\BatchStatus;
use App\Enums\StorageZone;
use App\Models\MedicineBatch;
use App\Models\StorageLocation;
use Illuminate\Support\Carbon;

class ShelfHeatmapService
{
    public function __construct(
        private readonly ExpiryClassificationService $expiryService,
        private readonly DeadstockService $deadstockService,
    ) {}

    /**
     * Build 2D Shelf Heatmap grouped by storage zone following worst-tier and occupancy rules (PRD §9.7).
     *
     * @return array{
     *     zones: list<array<string, mixed>>,
     *     summary: array{total_bins: int, occupied_bins: int, at_risk_bins: int}
     * }
     */
    public function buildHeatmap(?Carbon $today = null): array
    {
        $reference = ($today ?? Carbon::today())->copy()->startOfDay();

        $locations = StorageLocation::query()
            ->where('is_active', true)
            ->orderBy('zone')
            ->orderBy('grid_row')
            ->orderBy('grid_col')
            ->get();

        $batchesByLocation = MedicineBatch::query()
            ->select(['id', 'storage_location_id', 'expired_at', 'current_qty', 'unit_price', 'status'])
            ->whereIn('status', [BatchStatus::Active->value, BatchStatus::Quarantined->value])
            ->where('current_qty', '>', 0)
            ->get()
            ->groupBy('storage_location_id');

        $zoneBuckets = [];
        foreach (StorageZone::cases() as $zone) {
            $zoneBuckets[$zone->value] = [
                'zone' => $zone->value,
                'label' => $zone->label(),
                'short_label' => $zone->shortLabel(),
                'bins' => [],
                'max_row' => 0,
                'max_col' => 0,
                'total_bins' => 0,
                'at_risk_bins' => 0,
                'total_batches' => 0,
            ];
        }

        $totalBins = 0;
        $occupiedBins = 0;
        $atRiskBins = 0;

        foreach ($locations as $loc) {
            $locBatches = $batchesByLocation->get($loc->id, collect());
            $totalQty = 0;
            $totalValue = 0.0;
            $atRiskCount = 0;
            $worstTier = 'empty';
            $worstSeverity = 0;

            foreach ($locBatches as $batch) {
                $qty = (int) $batch->current_qty;
                $totalQty += $qty;
                $totalValue = round($totalValue + ($qty * (float) $batch->unit_price), 2);

                $tier = $this->expiryService->classify($batch->expired_at, $reference);
                if ($tier->severity() > $worstSeverity) {
                    $worstSeverity = $tier->severity();
                    $worstTier = $tier->value;
                }

                if ($this->expiryService->isRupiahAtRisk($tier, $batch->status)) {
                    $atRiskCount++;
                }
            }

            $occupancyPct = $loc->max_capacity_units > 0
                ? min(100, (int) round(($totalQty / $loc->max_capacity_units) * 100))
                : 0;

            $zoneKey = $loc->zone->value;
            $zoneBuckets[$zoneKey]['bins'][] = [
                'id' => $loc->id,
                'code' => $loc->code,
                'name' => $loc->name,
                'rack_group' => $loc->rack_group,
                'grid_row' => (int) $loc->grid_row,
                'grid_col' => (int) $loc->grid_col,
                'temperature_range' => $loc->temperature_range,
                'max_capacity_units' => (int) $loc->max_capacity_units,
                'total_qty' => $totalQty,
                'occupancy_pct' => $occupancyPct,
                'batch_count' => $locBatches->count(),
                'at_risk_count' => $atRiskCount,
                'total_value' => $totalValue,
                'worst_tier' => $totalQty === 0 ? 'empty' : $worstTier,
            ];

            $zoneBuckets[$zoneKey]['max_row'] = max($zoneBuckets[$zoneKey]['max_row'], (int) $loc->grid_row);
            $zoneBuckets[$zoneKey]['max_col'] = max($zoneBuckets[$zoneKey]['max_col'], (int) $loc->grid_col);
            $zoneBuckets[$zoneKey]['total_bins']++;
            $zoneBuckets[$zoneKey]['total_batches'] += $locBatches->count();

            $totalBins++;
            if ($totalQty > 0) {
                $occupiedBins++;
            }
            if (in_array($worstTier, ['expired', 'critical'], true)) {
                $atRiskBins++;
                $zoneBuckets[$zoneKey]['at_risk_bins']++;
            }
        }

        return [
            'zones' => array_values($zoneBuckets),
            'summary' => [
                'total_bins' => $totalBins,
                'occupied_bins' => $occupiedBins,
                'at_risk_bins' => $atRiskBins,
            ],
        ];
    }

    /**
     * Return FEFO-ordered batch inventory and rack specs for the Bin Inspector Drawer.
     *
     * @return array<string, mixed>
     */
    public function inspectLocation(StorageLocation $location, ?Carbon $today = null): array
    {
        $reference = ($today ?? Carbon::today())->copy()->startOfDay();

        $batches = MedicineBatch::query()
            ->with([
                'medicine:id,sku,name,base_unit',
                'supplier:id,code,name,return_window_days',
            ])
            ->where('storage_location_id', $location->id)
            ->whereIn('status', [BatchStatus::Active->value, BatchStatus::Quarantined->value])
            ->where('current_qty', '>', 0)
            ->orderBy('expired_at')
            ->orderBy('id')
            ->get();

        $deadstockMap = $this->deadstockService->evaluateBatches($batches, $reference);

        $totalQty = 0;
        $totalValue = 0.0;
        $worstTier = 'empty';
        $worstSeverity = 0;
        $items = [];

        foreach ($batches as $batch) {
            $eval = $this->expiryService->evaluateBatch($batch, $reference);
            $deadstock = $deadstockMap[$batch->id] ?? null;

            $totalQty += (int) $batch->current_qty;
            $totalValue = round($totalValue + $eval['stock_value'], 2);

            if ($eval['expiry_tier']->severity() > $worstSeverity) {
                $worstSeverity = $eval['expiry_tier']->severity();
                $worstTier = $eval['expiry_tier']->value;
            }

            $items[] = [
                'id' => $batch->id,
                'sku' => $batch->medicine?->sku ?? '—',
                'medicine_name' => $batch->medicine?->name ?? '—',
                'base_unit' => $batch->medicine?->base_unit ?? 'Unit',
                'batch_number' => $batch->batch_number,
                'supplier_code' => $batch->supplier?->code ?? '—',
                'status' => $batch->status->value,
                'status_label' => $batch->status->label(),
                'current_qty' => (int) $batch->current_qty,
                'initial_qty' => (int) $batch->initial_qty,
                'expired_at' => $batch->expired_at->toDateString(),
                'expired_at_formatted' => $batch->expired_at->format('d M Y'),
                'days_until_expiry' => $eval['days_until_expiry'],
                'expiry_tier' => $eval['expiry_tier']->value,
                'expiry_tier_label' => $eval['expiry_tier']->label(),
                'is_expired_locked' => $eval['is_expired_locked'],
                'is_return_urgent' => $eval['is_return_urgent'],
                'days_to_return_deadline' => $eval['days_to_return_deadline'],
                'is_deadstock_risk' => (bool) ($deadstock['is_deadstock_risk'] ?? false),
                'stock_value' => $eval['stock_value'],
            ];
        }

        $occupancyPct = $location->max_capacity_units > 0
            ? min(100, (int) round(($totalQty / $location->max_capacity_units) * 100))
            : 0;

        return [
            'location' => [
                'id' => $location->id,
                'code' => $location->code,
                'name' => $location->name,
                'zone' => $location->zone->value,
                'zone_label' => $location->zone->label(),
                'rack_group' => $location->rack_group,
                'grid_row' => (int) $location->grid_row,
                'grid_col' => (int) $location->grid_col,
                'temperature_range' => $location->temperature_range,
                'max_capacity_units' => (int) $location->max_capacity_units,
                'total_qty' => $totalQty,
                'occupancy_pct' => $occupancyPct,
                'total_value' => $totalValue,
                'worst_tier' => $totalQty === 0 ? 'empty' : $worstTier,
            ],
            'batches' => $items,
        ];
    }
}
