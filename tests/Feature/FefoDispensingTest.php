<?php

use App\Enums\BatchStatus;
use App\Enums\MovementType;
use App\Models\AuditLog;
use App\Models\Medicine;
use App\Models\MedicineBatch;
use App\Models\StockMovement;
use App\Models\StorageLocation;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

test('fefo dispensing locks expired batches and splits allocation across active batches by earliest expiry', function () {
    $staff = User::factory()->warehouseStaff()->create();
    $supplier = Supplier::factory()->create();
    $location = StorageLocation::factory()->create();
    $medicine = Medicine::factory()->create(['default_location_id' => $location->id]);

    // 1. Expired batch (-3 days, 50 units) -> MUST be skipped & locked
    $expiredBatch = MedicineBatch::factory()->create([
        'medicine_id' => $medicine->id,
        'supplier_id' => $supplier->id,
        'storage_location_id' => $location->id,
        'batch_number' => 'EXP-LOCKED',
        'expired_at' => now()->subDays(3),
        'initial_qty' => 50,
        'current_qty' => 50,
        'unit_price' => 10000,
        'status' => BatchStatus::Active,
    ]);

    // 2. Earliest active batch (+40 days, 15 units) -> consumed first & depleted
    $batch1 = MedicineBatch::factory()->create([
        'medicine_id' => $medicine->id,
        'supplier_id' => $supplier->id,
        'storage_location_id' => $location->id,
        'batch_number' => 'FEFO-FIRST',
        'expired_at' => now()->addDays(40),
        'initial_qty' => 15,
        'current_qty' => 15,
        'unit_price' => 10000,
        'status' => BatchStatus::Active,
    ]);

    // 3. Second active batch (+120 days, 20 units) -> partially consumed (10 left)
    $batch2 = MedicineBatch::factory()->create([
        'medicine_id' => $medicine->id,
        'supplier_id' => $supplier->id,
        'storage_location_id' => $location->id,
        'batch_number' => 'FEFO-SECOND',
        'expired_at' => now()->addDays(120),
        'initial_qty' => 20,
        'current_qty' => 20,
        'unit_price' => 12000,
        'status' => BatchStatus::Active,
    ]);

    // Page loads cleanly
    $this->actingAs($staff)
        ->get(route('dispensing.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('dispensing/index'));

    // Preview 25 units -> skips EXP-LOCKED, allocates 15 from FEFO-FIRST + 10 from FEFO-SECOND
    $this->actingAs($staff)
        ->postJson(route('dispensing.preview'), [
            'medicine_id' => $medicine->id,
            'qty' => 25,
        ])
        ->assertOk()
        ->assertJsonPath('can_fulfill', true)
        ->assertJsonPath('available_active_qty', 35)
        ->assertJsonPath('locked_expired_qty', 50)
        ->assertJsonCount(2, 'allocations')
        ->assertJsonPath('allocations.0.batch_number', 'FEFO-FIRST')
        ->assertJsonPath('allocations.0.allocated_qty', 15)
        ->assertJsonPath('allocations.0.will_deplete', true)
        ->assertJsonPath('allocations.1.batch_number', 'FEFO-SECOND')
        ->assertJsonPath('allocations.1.allocated_qty', 10)
        ->assertJsonCount(1, 'skipped_batches')
        ->assertJsonPath('skipped_batches.0.batch_number', 'EXP-LOCKED');

    // Execute dispense 25 units
    $this->actingAs($staff)
        ->post(route('dispensing.store'), [
            'medicine_id' => $medicine->id,
            'qty' => 25,
            'reference_number' => 'RX-2026-009',
            'notes' => 'Resep rawat jalan',
        ])
        ->assertRedirect(route('dispensing.index'));

    // Expired batch completely untouched
    expect($expiredBatch->refresh()->current_qty)->toBe(50)
        ->and($expiredBatch->status)->toBe(BatchStatus::Active);

    // First batch depleted to 0
    expect($batch1->refresh()->current_qty)->toBe(0)
        ->and($batch1->status)->toBe(BatchStatus::Depleted);

    // Second batch deducted by 10 -> 10 remaining, still active
    expect($batch2->refresh()->current_qty)->toBe(10)
        ->and($batch2->status)->toBe(BatchStatus::Active);

    // Two immutable out_fefo StockMovements recorded with accurate balances
    $movements = StockMovement::query()
        ->where('movement_type', MovementType::OutFefo->value)
        ->where('reference_number', 'RX-2026-009')
        ->orderBy('id')
        ->get();

    expect($movements)->toHaveCount(2)
        ->and($movements[0]->medicine_batch_id)->toBe($batch1->id)
        ->and($movements[0]->quantity_delta)->toBe(-15)
        ->and($movements[0]->balance_before)->toBe(15)
        ->and($movements[0]->balance_after)->toBe(0)
        ->and($movements[1]->medicine_batch_id)->toBe($batch2->id)
        ->and($movements[1]->quantity_delta)->toBe(-10)
        ->and($movements[1]->balance_before)->toBe(20)
        ->and($movements[1]->balance_after)->toBe(10);

    // Audit log recorded
    expect(AuditLog::query()
        ->where('action', 'dispensing.fefo_completed')
        ->where('auditable_id', $medicine->id)
        ->exists())->toBeTrue();
});

test('dispensing rejects request exceeding active non-expired stock even if expired stock exists', function () {
    $pharmacist = User::factory()->pharmacist()->create();
    $medicine = Medicine::factory()->create();

    // Only expired batch has stock (100 units), plus 5 active units
    $expiredBatch = MedicineBatch::factory()->create([
        'medicine_id' => $medicine->id,
        'expired_at' => now()->toDateString(), // exact today -> expired (<= 0)
        'initial_qty' => 100,
        'current_qty' => 100,
        'status' => BatchStatus::Active,
    ]);

    $activeBatch = MedicineBatch::factory()->create([
        'medicine_id' => $medicine->id,
        'expired_at' => now()->addDays(90),
        'initial_qty' => 5,
        'current_qty' => 5,
        'status' => BatchStatus::Active,
    ]);

    $this->actingAs($pharmacist)
        ->post(route('dispensing.store'), [
            'medicine_id' => $medicine->id,
            'qty' => 10,
        ])
        ->assertSessionHasErrors('qty');

    // No stock mutated and no out_fefo ledger written
    expect($expiredBatch->refresh()->current_qty)->toBe(100)
        ->and($activeBatch->refresh()->current_qty)->toBe(5)
        ->and(StockMovement::query()->where('movement_type', MovementType::OutFefo->value)->count())->toBe(0);
});
