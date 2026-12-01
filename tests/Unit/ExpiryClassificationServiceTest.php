<?php

use App\Enums\BatchStatus;
use App\Enums\ExpiryTier;
use App\Services\ExpiryClassificationService;
use Illuminate\Support\Carbon;
use Tests\TestCase;

uses(TestCase::class);

test('classifies exact expiry boundary days according to 3+1 tier rules', function (int $daysOffset, ExpiryTier $expectedTier) {
    $today = Carbon::parse('2026-12-01');
    $service = app(ExpiryClassificationService::class);

    $expiredAt = $today->copy()->addDays($daysOffset);

    expect($service->daysUntilExpiry($expiredAt, $today))->toBe($daysOffset)
        ->and($service->classify($expiredAt, $today))->toBe($expectedTier);
})->with([
    'past expired (-10)' => [-10, ExpiryTier::Expired],
    'exact today (0)' => [0, ExpiryTier::Expired],
    'critical start (1)' => [1, ExpiryTier::Critical],
    'critical end (180)' => [180, ExpiryTier::Critical],
    'warning start (181)' => [181, ExpiryTier::Warning],
    'warning end (365)' => [365, ExpiryTier::Warning],
    'safe start (366)' => [366, ExpiryTier::Safe],
    'far safe (500)' => [500, ExpiryTier::Safe],
]);

test('evaluates supplier return window urgent, eligible, and missed states accurately', function () {
    $today = Carbon::parse('2026-12-01');
    $service = app(ExpiryClassificationService::class);

    // Expired in 110 days, return_window = 90 days -> deadline in 20 days (urgent <= 30)
    $urgent = $service->evaluateReturnWindow($today->copy()->addDays(110), 90, $today);
    expect($urgent['days_to_return_deadline'])->toBe(20)
        ->and($urgent['is_return_eligible'])->toBeTrue()
        ->and($urgent['is_return_urgent'])->toBeTrue()
        ->and($urgent['is_return_missed'])->toBeFalse();

    // Expired in 60 days, return_window = 90 days -> deadline passed 30 days ago (missed)
    $missed = $service->evaluateReturnWindow($today->copy()->addDays(60), 90, $today);
    expect($missed['days_to_return_deadline'])->toBe(-30)
        ->and($missed['is_return_eligible'])->toBeFalse()
        ->and($missed['is_return_urgent'])->toBeFalse()
        ->and($missed['is_return_missed'])->toBeTrue();

    // Expired in 200 days, return_window = 90 days -> deadline in 110 days (eligible, not urgent)
    $eligible = $service->evaluateReturnWindow($today->copy()->addDays(200), 90, $today);
    expect($eligible['days_to_return_deadline'])->toBe(110)
        ->and($eligible['is_return_eligible'])->toBeTrue()
        ->and($eligible['is_return_urgent'])->toBeFalse()
        ->and($eligible['is_return_missed'])->toBeFalse();
});

test('identifies rupiah-at-risk strictly for active or quarantined batches in expired or critical tiers', function () {
    $service = app(ExpiryClassificationService::class);

    expect($service->isRupiahAtRisk(ExpiryTier::Expired, BatchStatus::Active))->toBeTrue()
        ->and($service->isRupiahAtRisk(ExpiryTier::Expired, BatchStatus::Quarantined))->toBeTrue()
        ->and($service->isRupiahAtRisk(ExpiryTier::Critical, BatchStatus::Active))->toBeTrue()
        ->and($service->isRupiahAtRisk(ExpiryTier::Warning, BatchStatus::Active))->toBeFalse()
        ->and($service->isRupiahAtRisk(ExpiryTier::Safe, BatchStatus::Active))->toBeFalse()
        ->and($service->isRupiahAtRisk(ExpiryTier::Critical, BatchStatus::Depleted))->toBeFalse()
        ->and($service->isRupiahAtRisk(ExpiryTier::Expired, BatchStatus::Disposed))->toBeFalse();
});
