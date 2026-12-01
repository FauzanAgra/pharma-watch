<?php

namespace App\Services;

use App\Enums\BatchStatus;
use App\Enums\ExpiryTier;
use App\Models\MedicineBatch;
use Illuminate\Support\Carbon;

class ExpiryClassificationService
{
    public function daysUntilExpiry(Carbon|string $expiredAt, ?Carbon $today = null): int
    {
        $reference = ($today ?? Carbon::today())->copy()->startOfDay();
        $expiryDate = Carbon::parse($expiredAt)->startOfDay();

        return (int) $reference->diffInDays($expiryDate, false);
    }

    public function classify(Carbon|string $expiredAt, ?Carbon $today = null): ExpiryTier
    {
        return $this->classifyByDays($this->daysUntilExpiry($expiredAt, $today));
    }

    public function classifyByDays(int $daysUntilExpiry): ExpiryTier
    {
        $criticalDays = (int) config('pharmawatch.expiry_critical_days', 180);
        $warningDays = (int) config('pharmawatch.expiry_warning_days', 365);

        if ($daysUntilExpiry <= 0) {
            return ExpiryTier::Expired;
        }

        if ($daysUntilExpiry <= $criticalDays) {
            return ExpiryTier::Critical;
        }

        if ($daysUntilExpiry <= $warningDays) {
            return ExpiryTier::Warning;
        }

        return ExpiryTier::Safe;
    }

    /**
     * Evaluate supplier return window deadline relative to expiry date.
     *
     * @return array{
     *     return_deadline: string,
     *     days_to_return_deadline: int,
     *     is_return_eligible: bool,
     *     is_return_urgent: bool,
     *     is_return_missed: bool
     * }
     */
    public function evaluateReturnWindow(
        Carbon|string $expiredAt,
        int $returnWindowDays,
        ?Carbon $today = null,
    ): array {
        $reference = ($today ?? Carbon::today())->copy()->startOfDay();
        $expiryDate = Carbon::parse($expiredAt)->startOfDay();
        $daysUntilExpiry = (int) $reference->diffInDays($expiryDate, false);
        $urgentDays = (int) config('pharmawatch.return_urgent_days', 30);

        $returnDeadline = $expiryDate->copy()->subDays(max(0, $returnWindowDays));
        $daysToReturnDeadline = (int) $reference->diffInDays($returnDeadline, false);

        return [
            'return_deadline' => $returnDeadline->toDateString(),
            'days_to_return_deadline' => $daysToReturnDeadline,
            'is_return_eligible' => $daysUntilExpiry > 0 && $daysToReturnDeadline >= 0,
            'is_return_urgent' => $daysUntilExpiry > 0 && $daysToReturnDeadline >= 0 && $daysToReturnDeadline <= $urgentDays,
            'is_return_missed' => $daysUntilExpiry > 0 && $daysToReturnDeadline < 0,
        ];
    }

    public function calculateStockValue(int $currentQty, float $unitPrice): float
    {
        return round(max(0, $currentQty) * max(0.0, $unitPrice), 2);
    }

    public function isRupiahAtRisk(ExpiryTier $tier, BatchStatus $status): bool
    {
        return in_array($status, [BatchStatus::Active, BatchStatus::Quarantined], true)
            && in_array($tier, [ExpiryTier::Expired, ExpiryTier::Critical], true);
    }

    /**
     * Produce full deterministic expiry, valuation, and return-window metrics for a batch.
     *
     * @return array{
     *     days_until_expiry: int,
     *     expiry_tier: ExpiryTier,
     *     stock_value: float,
     *     is_at_risk: bool,
     *     is_expired_locked: bool,
     *     return_deadline: string|null,
     *     days_to_return_deadline: int|null,
     *     is_return_eligible: bool,
     *     is_return_urgent: bool,
     *     is_return_missed: bool
     * }
     */
    public function evaluateBatch(MedicineBatch $batch, ?Carbon $today = null): array
    {
        $daysUntilExpiry = $this->daysUntilExpiry($batch->expired_at, $today);
        $tier = $this->classifyByDays($daysUntilExpiry);
        $stockValue = $this->calculateStockValue((int) $batch->current_qty, (float) $batch->unit_price);
        $isAtRisk = $this->isRupiahAtRisk($tier, $batch->status);

        $returnWindow = $batch->supplier
            ? $this->evaluateReturnWindow($batch->expired_at, (int) $batch->supplier->return_window_days, $today)
            : [
                'return_deadline' => null,
                'days_to_return_deadline' => null,
                'is_return_eligible' => false,
                'is_return_urgent' => false,
                'is_return_missed' => false,
            ];

        return [
            'days_until_expiry' => $daysUntilExpiry,
            'expiry_tier' => $tier,
            'stock_value' => $stockValue,
            'is_at_risk' => $isAtRisk,
            'is_expired_locked' => $daysUntilExpiry <= 0,
            'return_deadline' => $returnWindow['return_deadline'],
            'days_to_return_deadline' => $returnWindow['days_to_return_deadline'],
            'is_return_eligible' => $batch->status === BatchStatus::Active && $returnWindow['is_return_eligible'],
            'is_return_urgent' => $batch->status === BatchStatus::Active && $returnWindow['is_return_urgent'],
            'is_return_missed' => $batch->status === BatchStatus::Active && $returnWindow['is_return_missed'],
        ];
    }
}
