<?php

use App\Enums\MovementType;
use App\Models\AuditLog;
use App\Models\Medicine;
use App\Models\MedicineBatch;
use App\Models\StockMovement;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

test('both pharmacist and warehouse staff can inspect digital stock card and filter by medicine and batch', function () {
    $staff = User::factory()->warehouseStaff()->create();
    $medA = Medicine::factory()->create(['name' => 'Amoxicillin 500mg']);
    $medB = Medicine::factory()->create(['name' => 'Paracetamol 500mg']);

    $batchA = MedicineBatch::factory()->create(['medicine_id' => $medA->id, 'batch_number' => 'AMX-LEDGER-01']);
    $batchB = MedicineBatch::factory()->create(['medicine_id' => $medB->id, 'batch_number' => 'PCM-LEDGER-01']);

    StockMovement::query()->create([
        'medicine_id' => $medA->id,
        'medicine_batch_id' => $batchA->id,
        'movement_type' => MovementType::In,
        'quantity_delta' => 40,
        'balance_before' => 0,
        'balance_after' => 40,
        'unit_price_snapshot' => 15000,
        'reference_number' => 'GR-202612-0001',
        'performed_by' => $staff->id,
        'occurred_at' => now()->subHour(),
    ]);

    StockMovement::query()->create([
        'medicine_id' => $medA->id,
        'medicine_batch_id' => $batchA->id,
        'movement_type' => MovementType::OutFefo,
        'quantity_delta' => -12,
        'balance_before' => 40,
        'balance_after' => 28,
        'unit_price_snapshot' => 15000,
        'reference_number' => 'DSP-202612-0001',
        'performed_by' => $staff->id,
        'occurred_at' => now(),
    ]);

    StockMovement::query()->create([
        'medicine_id' => $medB->id,
        'medicine_batch_id' => $batchB->id,
        'movement_type' => MovementType::In,
        'quantity_delta' => 50,
        'balance_before' => 0,
        'balance_after' => 50,
        'unit_price_snapshot' => 9000,
        'reference_number' => 'GR-202612-0002',
        'performed_by' => $staff->id,
        'occurred_at' => now(),
    ]);

    $this->actingAs($staff)
        ->get(route('stock-card.index', ['medicine_id' => $medA->id, 'batch_id' => $batchA->id]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('stock-card/index')
            ->has('movements', 2)
            ->where('summary.total_in', 40)
            ->where('summary.total_out', 12)
            ->where('movements.0.reference_number', 'DSP-202612-0001')
            ->where('movements.1.reference_number', 'GR-202612-0001'),
        );
});

test('audit logs are accessible strictly to pharmacist and return 403 for warehouse staff', function () {
    $pharmacist = User::factory()->pharmacist()->create();
    $staff = User::factory()->warehouseStaff()->create();

    AuditLog::query()->create([
        'user_id' => $pharmacist->id,
        'action' => 'goods_receipt.created',
        'auditable_type' => Medicine::class,
        'auditable_id' => 1,
        'description' => 'Test audit entry',
        'new_values' => ['total' => 100000],
        'ip_address' => '127.0.0.1',
    ]);

    // AC-008: warehouse_staff MUST receive 403 Forbidden
    $this->actingAs($staff)
        ->get(route('audit-logs.index'))
        ->assertForbidden();

    // Pharmacist can view and filter audit logs
    $this->actingAs($pharmacist)
        ->get(route('audit-logs.index', ['action' => 'goods_receipt.created']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('audit-logs/index')
            ->has('logs', 1)
            ->where('logs.0.action', 'goods_receipt.created'),
        );
});
