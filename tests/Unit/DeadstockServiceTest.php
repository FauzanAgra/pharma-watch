<?php

use App\Enums\BatchStatus;
use App\Enums\MovementType;
use App\Models\Medicine;
use App\Models\MedicineBatch;
use App\Models\StockMovement;
use App\Models\User;
use App\Services\DeadstockService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

test('calculates projected waste using 90-day burn rate and subtracts earlier active FEFO queue stock', function () {
    $today = Carbon::parse('2026-12-01');
    $user = User::factory()->pharmacist()->create();
    $medicine = Medicine::factory()->create();

    // Batch 1 (earlier ED: +60 days, 50 units) and Batch 2 (later ED: +100 days, 80 units)
    $batchEarlier = MedicineBatch::factory()->create([
        'medicine_id' => $medicine->id,
        'expired_at' => $today->copy()->addDays(60),
        'initial_qty' => 50,
        'current_qty' => 50,
        'unit_price' => 10000,
        'status' => BatchStatus::Active,
        'created_at' => $today->copy()->subDays(45),
    ]);

    $batchLater = MedicineBatch::factory()->create([
        'medicine_id' => $medicine->id,
        'expired_at' => $today->copy()->addDays(100),
        'initial_qty' => 80,
        'current_qty' => 80,
        'unit_price' => 10000,
        'status' => BatchStatus::Active,
        'created_at' => $today->copy()->subDays(20),
    ]);

    // 90 units dispensed over last 90 days -> avg_daily_burn = 1.0 unit/day
    StockMovement::query()->create([
        'medicine_id' => $medicine->id,
        'medicine_batch_id' => $batchEarlier->id,
        'movement_type' => MovementType::OutFefo,
        'quantity_delta' => -90,
        'balance_before' => 140,
        'balance_after' => 50,
        'unit_price_snapshot' => 10000,
        'performed_by' => $user->id,
        'occurred_at' => $today->copy()->subDays(15),
    ]);

    $service = app(DeadstockService::class);
    $results = $service->evaluateBatches(collect([$batchEarlier, $batchLater]), $today);

    // Batch 1: projected_demand = floor(1.0 * 60) = 60, earlier = 0 -> available = 60 >= 50 -> waste = 0
    expect($results[$batchEarlier->id]['avg_daily_burn'])->toBe(1.0)
        ->and($results[$batchEarlier->id]['cumulative_earlier_stock'])->toBe(0)
        ->and($results[$batchEarlier->id]['projected_waste_qty'])->toBe(0)
        ->and($results[$batchEarlier->id]['is_deadstock_risk'])->toBeFalse();

    // Batch 2: projected_demand = floor(1.0 * 100) = 100, earlier = 50 -> available = 50 < 80 -> waste = 30
    expect($results[$batchLater->id]['cumulative_earlier_stock'])->toBe(50)
        ->and($results[$batchLater->id]['available_demand_for_batch'])->toBe(50)
        ->and($results[$batchLater->id]['projected_waste_qty'])->toBe(30)
        ->and($results[$batchLater->id]['projected_waste_value'])->toBe(300000.0)
        ->and($results[$batchLater->id]['is_deadstock_risk'])->toBeTrue();
});

test('flags zero-movement medicine aged >= 30 days as deadstock risk while ignoring safe >365d batches', function () {
    $today = Carbon::parse('2026-12-01');
    $medStagnant = Medicine::factory()->create();
    $medSafe = Medicine::factory()->create();

    $warningStagnant = MedicineBatch::factory()->create([
        'medicine_id' => $medStagnant->id,
        'expired_at' => $today->copy()->addDays(240),
        'initial_qty' => 25,
        'current_qty' => 25,
        'unit_price' => 20000,
        'status' => BatchStatus::Active,
        'created_at' => $today->copy()->subDays(40),
    ]);

    $safeStagnant = MedicineBatch::factory()->create([
        'medicine_id' => $medSafe->id,
        'expired_at' => $today->copy()->addDays(420),
        'initial_qty' => 25,
        'current_qty' => 25,
        'unit_price' => 20000,
        'status' => BatchStatus::Active,
        'created_at' => $today->copy()->subDays(40),
    ]);

    $service = app(DeadstockService::class);
    $results = $service->evaluateBatches(collect([$warningStagnant, $safeStagnant]), $today);

    expect($results[$warningStagnant->id]['is_zero_movement_30d'])->toBeTrue()
        ->and($results[$warningStagnant->id]['is_deadstock_risk'])->toBeTrue()
        ->and($results[$warningStagnant->id]['projected_waste_qty'])->toBe(25)
        ->and($results[$safeStagnant->id]['is_deadstock_risk'])->toBeFalse();
});
