<?php

use App\Enums\BatchStatus;
use App\Enums\StorageZone;
use App\Models\Medicine;
use App\Models\MedicineBatch;
use App\Models\StorageLocation;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

test('dashboard renders 4 kpis, 12-month expiry cliff, and 2d shelf heatmap with worst-tier rules', function () {
    $pharmacist = User::factory()->pharmacist()->create();
    $supplier = Supplier::factory()->create(['return_window_days' => 90]);

    $rackRisk = StorageLocation::factory()->create([
        'code' => 'A-01',
        'zone' => StorageZone::Ambient,
        'grid_row' => 1,
        'grid_col' => 1,
        'max_capacity_units' => 100,
    ]);

    $rackEmpty = StorageLocation::factory()->create([
        'code' => 'A-02',
        'zone' => StorageZone::Ambient,
        'grid_row' => 1,
        'grid_col' => 2,
        'max_capacity_units' => 100,
    ]);

    $medicine = Medicine::factory()->create(['default_location_id' => $rackRisk->id]);

    // Safe batch (30 units) + Expired batch (20 units) in same rack A-01 -> worst_tier MUST be 'expired', occupancy = 50%
    MedicineBatch::factory()->create([
        'medicine_id' => $medicine->id,
        'supplier_id' => $supplier->id,
        'storage_location_id' => $rackRisk->id,
        'batch_number' => 'SAFE-LATER',
        'expired_at' => now()->addDays(500),
        'initial_qty' => 30,
        'current_qty' => 30,
        'unit_price' => 10000,
        'status' => BatchStatus::Active,
    ]);

    MedicineBatch::factory()->create([
        'medicine_id' => $medicine->id,
        'supplier_id' => $supplier->id,
        'storage_location_id' => $rackRisk->id,
        'batch_number' => 'EXP-WORST',
        'expired_at' => now()->subDays(2),
        'initial_qty' => 20,
        'current_qty' => 20,
        'unit_price' => 25000,
        'status' => BatchStatus::Active,
    ]);

    // Critical batch (+105 days -> return deadline +15 days -> urgent)
    MedicineBatch::factory()->create([
        'medicine_id' => $medicine->id,
        'supplier_id' => $supplier->id,
        'storage_location_id' => $rackRisk->id,
        'batch_number' => 'CRT-URGENT',
        'expired_at' => now()->addDays(105),
        'initial_qty' => 10,
        'current_qty' => 10,
        'unit_price' => 15000,
        'status' => BatchStatus::Active,
    ]);

    // Rupiah-at-Risk = (20*25000) + (10*15000) = 650000; Total Asset = 650000 + 300000 = 950000
    $this->actingAs($pharmacist)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('dashboard')
            ->where('metrics.kpis.rupiah_at_risk', 650000)
            ->where('metrics.kpis.total_asset_value', 950000)
            ->where('metrics.kpis.return_urgent_count', 1)
            ->has('metrics.expiry_cliff', 12)
            ->where('heatmap.summary.total_bins', 2)
            ->where('heatmap.summary.occupied_bins', 1)
            ->where('heatmap.summary.at_risk_bins', 1),
        );

    // Shelf Inspector returns FEFO-ordered batches (EXP-WORST -> CRT-URGENT -> SAFE-LATER) & 60% occupancy
    $this->actingAs($pharmacist)
        ->getJson(route('shelves.inspector', $rackRisk))
        ->assertOk()
        ->assertJsonPath('location.code', 'A-01')
        ->assertJsonPath('location.worst_tier', 'expired')
        ->assertJsonPath('location.occupancy_pct', 60)
        ->assertJsonCount(3, 'batches')
        ->assertJsonPath('batches.0.batch_number', 'EXP-WORST')
        ->assertJsonPath('batches.1.batch_number', 'CRT-URGENT')
        ->assertJsonPath('batches.2.batch_number', 'SAFE-LATER');

    // Empty rack returns empty tier and 0% occupancy
    $this->actingAs($pharmacist)
        ->getJson(route('shelves.inspector', $rackEmpty))
        ->assertOk()
        ->assertJsonPath('location.worst_tier', 'empty')
        ->assertJsonPath('location.occupancy_pct', 0)
        ->assertJsonCount(0, 'batches');
});
