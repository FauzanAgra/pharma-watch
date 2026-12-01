<?php

use App\Models\Medicine;
use App\Models\MedicineBatch;
use App\Services\PriceIntelligenceService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

test('returns no previous price when medicine has no recorded batches', function () {
    $medicine = Medicine::factory()->create();
    $service = app(PriceIntelligenceService::class);

    $result = $service->evaluatePriceChange($medicine->id, 15000);

    expect($result)->toMatchArray([
        'has_previous' => false,
        'previous_unit_price' => null,
        'price_change_pct' => null,
        'is_spike' => false,
        'threshold_pct' => 10.0,
    ]);
});

test('flags price spike strictly above threshold and ignores normal increase or price drop', function () {
    $medicine = Medicine::factory()->create();
    MedicineBatch::factory()->create([
        'medicine_id' => $medicine->id,
        'unit_price' => 10000,
    ]);

    $service = app(PriceIntelligenceService::class);

    // Exactly +10% (boundary -> not a spike)
    $atThreshold = $service->evaluatePriceChange($medicine->id, 11000);
    expect($atThreshold['has_previous'])->toBeTrue()
        ->and($atThreshold['previous_unit_price'])->toBe(10000.0)
        ->and($atThreshold['price_change_pct'])->toBe(10.0)
        ->and($atThreshold['is_spike'])->toBeFalse();

    // +15% (above 10% -> spike)
    $spike = $service->evaluatePriceChange($medicine->id, 11500);
    expect($spike['price_change_pct'])->toBe(15.0)
        ->and($spike['is_spike'])->toBeTrue();

    // -15% (price drop -> not a spike)
    $drop = $service->evaluatePriceChange($medicine->id, 8500);
    expect($drop['price_change_pct'])->toBe(-15.0)
        ->and($drop['is_spike'])->toBeFalse();
});

test('compares new price against the most recently created batch', function () {
    $medicine = Medicine::factory()->create();

    MedicineBatch::factory()->create([
        'medicine_id' => $medicine->id,
        'unit_price' => 10000,
        'created_at' => now()->subDays(10),
    ]);

    MedicineBatch::factory()->create([
        'medicine_id' => $medicine->id,
        'unit_price' => 20000,
        'created_at' => now()->subDay(),
    ]);

    $service = app(PriceIntelligenceService::class);
    $result = $service->evaluatePriceChange($medicine->id, 21000);

    expect($result['previous_unit_price'])->toBe(20000.0)
        ->and($result['price_change_pct'])->toBe(5.0)
        ->and($result['is_spike'])->toBeFalse();
});
