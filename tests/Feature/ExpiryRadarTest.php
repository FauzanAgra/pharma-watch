<?php

use App\Enums\BatchStatus;
use App\Models\Medicine;
use App\Models\MedicineBatch;
use App\Models\StorageLocation;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

test('expiry radar renders all 4 tiers accurately and supports tier, month, and deadstock filters', function () {
    $staff = User::factory()->warehouseStaff()->create();
    $supplier = Supplier::factory()->create(['return_window_days' => 90]);
    $location = StorageLocation::factory()->create();
    $medicine = Medicine::factory()->create(['default_location_id' => $location->id]);

    // 1. Expired batch (-5 days)
    MedicineBatch::factory()->create([
        'medicine_id' => $medicine->id,
        'supplier_id' => $supplier->id,
        'storage_location_id' => $location->id,
        'batch_number' => 'EXP-001',
        'expired_at' => now()->subDays(5),
        'initial_qty' => 10,
        'current_qty' => 10,
        'unit_price' => 10000,
        'status' => BatchStatus::Active,
    ]);

    // 2. Critical batch (+110 days -> return deadline = +20 days -> urgent)
    $criticalDate = now()->addDays(110);
    MedicineBatch::factory()->create([
        'medicine_id' => $medicine->id,
        'supplier_id' => $supplier->id,
        'storage_location_id' => $location->id,
        'batch_number' => 'CRT-001',
        'expired_at' => $criticalDate,
        'initial_qty' => 20,
        'current_qty' => 20,
        'unit_price' => 15000,
        'status' => BatchStatus::Active,
        'created_at' => now()->subDays(45),
    ]);

    // 3. Safe batch (+450 days)
    MedicineBatch::factory()->create([
        'medicine_id' => $medicine->id,
        'supplier_id' => $supplier->id,
        'storage_location_id' => $location->id,
        'batch_number' => 'SAF-001',
        'expired_at' => now()->addDays(450),
        'initial_qty' => 30,
        'current_qty' => 30,
        'unit_price' => 10000,
        'status' => BatchStatus::Active,
    ]);

    // Unfiltered view shows all 3 batches and accurate Rupiah-at-Risk = (10*10000) + (20*15000) = 400000
    $this->actingAs($staff)
        ->get(route('expiry-radar.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('expiry-radar/index')
            ->has('batches', 3)
            ->where('summary.total_batches', 3)
            ->where('summary.rupiah_at_risk', 400000)
            ->where('summary.return_urgent_count', 1)
            ->where('summary.tiers.expired.count', 1)
            ->where('summary.tiers.critical.count', 1)
            ->where('summary.tiers.safe.count', 1),
        );

    // Tier filter = expired returns only EXP-001
    $this->actingAs($staff)
        ->get(route('expiry-radar.index', ['tier' => 'expired']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('batches', 1)
            ->where('batches.0.batch_number', 'EXP-001')
            ->where('batches.0.is_expired_locked', true),
        );

    // Month deep-link filter returns only critical batch matching YYYY-MM
    $this->actingAs($staff)
        ->get(route('expiry-radar.index', ['month' => $criticalDate->format('Y-m')]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('batches', 1)
            ->where('batches.0.batch_number', 'CRT-001'),
        );

    // Deadstock filter returns zero-movement critical batch
    $this->actingAs($staff)
        ->get(route('expiry-radar.index', ['deadstock' => 1]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('batches', 1)
            ->where('batches.0.batch_number', 'CRT-001'),
        );
});
