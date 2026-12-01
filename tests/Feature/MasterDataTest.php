<?php

use App\Enums\StorageZone;
use App\Models\AuditLog;
use App\Models\Medicine;
use App\Models\StorageLocation;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

test('pharmacist can manage medicines while warehouse staff is read-only', function () {
    $pharmacist = User::factory()->pharmacist()->create();
    $staff = User::factory()->warehouseStaff()->create();
    $location = StorageLocation::factory()->create();

    // Pharmacist creates medicine
    $this->actingAs($pharmacist)
        ->post(route('medicines.store'), [
            'sku' => 'OBT-TEST-01',
            'name' => 'Captopril 25mg',
            'generic_name' => 'Captopril',
            'category' => 'Kardiovaskular',
            'dosage_form' => 'Tablet',
            'base_unit' => 'Strip',
            'min_stock_threshold' => 25,
            'storage_requirement' => StorageZone::Ambient->value,
            'default_location_id' => $location->id,
        ])
        ->assertRedirect();

    $medicine = Medicine::query()->where('sku', 'OBT-TEST-01')->firstOrFail();
    expect($medicine->name)->toBe('Captopril 25mg')
        ->and(AuditLog::query()->where('action', 'medicine.created')->exists())->toBeTrue();

    // Pharmacist updates & deactivates medicine
    $this->actingAs($pharmacist)
        ->patch(route('medicines.update', $medicine), [
            'sku' => 'OBT-TEST-01',
            'name' => 'Captopril 25mg Generik',
            'generic_name' => 'Captopril',
            'category' => 'Kardiovaskular',
            'dosage_form' => 'Tablet',
            'base_unit' => 'Strip',
            'min_stock_threshold' => 30,
            'storage_requirement' => StorageZone::Ambient->value,
            'default_location_id' => $location->id,
            'is_active' => false,
        ])
        ->assertRedirect();

    expect($medicine->refresh()->is_active)->toBeFalse();

    // Warehouse staff can view index (canManage = false) but gets 403 on mutations
    $this->actingAs($staff)
        ->get(route('medicines.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('medicines/index')
            ->where('canManage', false),
        );

    $this->actingAs($staff)
        ->post(route('medicines.store'), [
            'sku' => 'OBT-NOPE-01',
            'name' => 'Unauthorized',
            'category' => 'Analgesik',
            'dosage_form' => 'Tablet',
            'base_unit' => 'Strip',
            'min_stock_threshold' => 10,
            'storage_requirement' => StorageZone::Ambient->value,
        ])
        ->assertForbidden();

    $this->actingAs($staff)
        ->patch(route('medicines.update', $medicine), [
            'sku' => 'OBT-TEST-01',
            'name' => 'Hacked',
            'category' => 'Analgesik',
            'dosage_form' => 'Tablet',
            'base_unit' => 'Strip',
            'min_stock_threshold' => 10,
            'storage_requirement' => StorageZone::Ambient->value,
            'is_active' => true,
        ])
        ->assertForbidden();
});

test('pharmacist can manage suppliers with return_window_days validation while staff gets 403', function () {
    $pharmacist = User::factory()->pharmacist()->create();
    $staff = User::factory()->warehouseStaff()->create();

    // return_window_days = 0 rejected
    $this->actingAs($pharmacist)
        ->post(route('suppliers.store'), [
            'code' => 'PBF-BAD',
            'name' => 'PT Invalid Retur',
            'return_window_days' => 0,
        ])
        ->assertSessionHasErrors('return_window_days');

    // Valid supplier created
    $this->actingAs($pharmacist)
        ->post(route('suppliers.store'), [
            'code' => 'PBF-NEW',
            'name' => 'PT Kalbe Farma Distribusi',
            'contact_person' => 'Rudi',
            'phone' => '021-5551234',
            'return_window_days' => 120,
        ])
        ->assertRedirect();

    $supplier = Supplier::query()->where('code', 'PBF-NEW')->firstOrFail();
    expect($supplier->return_window_days)->toBe(120);

    // Warehouse staff can view, cannot create/update
    $this->actingAs($staff)
        ->get(route('suppliers.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('suppliers/index')
            ->where('canManage', false),
        );

    $this->actingAs($staff)
        ->post(route('suppliers.store'), [
            'code' => 'PBF-STAFF',
            'name' => 'Blocked',
            'return_window_days' => 90,
        ])
        ->assertForbidden();
});

test('pharmacist can manage 2d storage locations with composite grid uniqueness while staff gets 403', function () {
    $pharmacist = User::factory()->pharmacist()->create();
    $staff = User::factory()->warehouseStaff()->create();

    $this->actingAs($pharmacist)
        ->post(route('storage-locations.store'), [
            'code' => 'C-01',
            'name' => 'Rak Reguler C1',
            'zone' => StorageZone::Ambient->value,
            'rack_group' => 'Rak C',
            'grid_row' => 3,
            'grid_col' => 1,
            'max_capacity_units' => 250,
            'temperature_range' => '15–25°C',
        ])
        ->assertRedirect();

    expect(StorageLocation::query()->where('code', 'C-01')->exists())->toBeTrue();

    // Duplicate (zone, grid_row, grid_col) rejected
    $this->actingAs($pharmacist)
        ->post(route('storage-locations.store'), [
            'code' => 'C-02',
            'name' => 'Tabrakan Koordinat',
            'zone' => StorageZone::Ambient->value,
            'rack_group' => 'Rak C',
            'grid_row' => 3,
            'grid_col' => 1,
            'max_capacity_units' => 200,
        ])
        ->assertSessionHasErrors('grid_col');

    // Warehouse staff can view, cannot mutate
    $this->actingAs($staff)
        ->get(route('storage-locations.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('storage-locations/index')
            ->where('canManage', false),
        );

    $this->actingAs($staff)
        ->post(route('storage-locations.store'), [
            'code' => 'C-09',
            'name' => 'Blocked',
            'zone' => StorageZone::Ambient->value,
            'rack_group' => 'Rak C',
            'grid_row' => 4,
            'grid_col' => 1,
            'max_capacity_units' => 100,
        ])
        ->assertForbidden();
});
