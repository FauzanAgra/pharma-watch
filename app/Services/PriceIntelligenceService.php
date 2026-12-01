<?php

namespace App\Services;

use App\Models\MedicineBatch;

class PriceIntelligenceService
{
    /**
     * Compare a new purchase unit price against the most recent recorded batch price for the same medicine.
     *
     * @return array{
     *     has_previous: bool,
     *     previous_unit_price: float|null,
     *     price_change_pct: float|null,
     *     is_spike: bool,
     *     threshold_pct: float
     * }
     */
    public function evaluatePriceChange(int $medicineId, float $newUnitPrice): array
    {
        $threshold = (float) config('pharmawatch.price_spike_threshold_pct', 10);

        $previousBatch = MedicineBatch::query()
            ->where('medicine_id', $medicineId)
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->first(['id', 'unit_price']);

        if (! $previousBatch || (float) $previousBatch->unit_price <= 0) {
            return [
                'has_previous' => false,
                'previous_unit_price' => null,
                'price_change_pct' => null,
                'is_spike' => false,
                'threshold_pct' => $threshold,
            ];
        }

        $previousPrice = (float) $previousBatch->unit_price;
        $changePct = round((($newUnitPrice - $previousPrice) / $previousPrice) * 100, 2);

        return [
            'has_previous' => true,
            'previous_unit_price' => $previousPrice,
            'price_change_pct' => $changePct,
            'is_spike' => $changePct > $threshold,
            'threshold_pct' => $threshold,
        ];
    }
}
