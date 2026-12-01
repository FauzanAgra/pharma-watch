<?php

use App\Enums\BatchStatus;
use App\Enums\DisposalStatus;
use App\Enums\MovementType;
use App\Enums\ReturnStatus;
use App\Enums\StorageZone;
use App\Models\DisposalRecord;
use App\Models\Medicine;
use App\Models\MedicineBatch;
use App\Models\StockMovement;
use App\Models\StorageLocation;
use App\Models\Supplier;
use App\Models\SupplierReturn;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

test('supplier return workflow enforces return window, pharmacist approval rbac, return_out ledger, and pdf export', function () {
    $pharmacist = User::factory()->pharmacist()->create();
    $staff = User::factory()->warehouseStaff()->create();
    $supplier = Supplier::factory()->create(['return_window_days' => 90]);
    $location = StorageLocation::factory()->create();
    $medicine = Medicine::factory()->create(['default_location_id' => $location->id]);

    // Eligible batch: expires in 110 days (> 90 days return window)
    $eligibleBatch = MedicineBatch::factory()->create([
        'medicine_id' => $medicine->id,
        'supplier_id' => $supplier->id,
        'storage_location_id' => $location->id,
        'batch_number' => 'RET-ELIG-01',
        'expired_at' => now()->addDays(110),
        'initial_qty' => 20,
        'current_qty' => 20,
        'unit_price' => 25000,
        'status' => BatchStatus::Active,
    ]);

    // Missed-window batch: expires in 45 days (< 90 days return window)
    $missedBatch = MedicineBatch::factory()->create([
        'medicine_id' => $medicine->id,
        'supplier_id' => $supplier->id,
        'storage_location_id' => $location->id,
        'batch_number' => 'RET-MISSED-01',
        'expired_at' => now()->addDays(45),
        'initial_qty' => 10,
        'current_qty' => 10,
        'unit_price' => 25000,
        'status' => BatchStatus::Active,
    ]);

    // Reject missed-window return draft
    $this->actingAs($staff)
        ->post(route('returns.store'), [
            'medicine_batch_id' => $missedBatch->id,
            'quantity' => 5,
            'reason' => 'Terlambat mengajukan retur',
        ])
        ->assertSessionHasErrors('medicine_batch_id');

    // Warehouse staff submits valid return draft
    $this->actingAs($staff)
        ->post(route('returns.store'), [
            'medicine_batch_id' => $eligibleBatch->id,
            'quantity' => 20,
            'reason' => 'Mendekati batas retur PBF 90 hari',
        ])
        ->assertRedirect(route('returns.index'));

    $return = SupplierReturn::query()->firstOrFail();
    expect($return->return_number)->toMatch('/^RET-\d{6}-0001$/')
        ->and($return->status)->toBe(ReturnStatus::Draft)
        ->and((float) $return->estimated_value)->toBe(500000.0);

    // Warehouse staff receives 403 on approve, reject, and PDF
    $this->actingAs($staff)->post(route('returns.approve', $return))->assertForbidden();
    $this->actingAs($staff)->post(route('returns.reject', $return))->assertForbidden();
    $this->actingAs($staff)->get(route('returns.pdf', $return))->assertForbidden();

    // Pharmacist approves return -> atomic return_out & batch status = returned
    $this->actingAs($pharmacist)
        ->post(route('returns.approve', $return))
        ->assertRedirect(route('returns.index'));

    expect($return->refresh()->status)->toBe(ReturnStatus::Approved)
        ->and($eligibleBatch->refresh()->current_qty)->toBe(0)
        ->and($eligibleBatch->status)->toBe(BatchStatus::Returned)
        ->and(StockMovement::query()
            ->where('movement_type', MovementType::ReturnOut->value)
            ->where('reference_number', $return->return_number)
            ->where('quantity_delta', -20)
            ->exists())->toBeTrue();

    // Pharmacist downloads Nota Retur PDF
    $pdfResponse = $this->actingAs($pharmacist)
        ->get(route('returns.pdf', $return))
        ->assertOk()
        ->assertHeader('Content-Type', 'application/pdf');

    expect($pdfResponse->getContent())->toStartWith('%PDF');
});

test('quarantine and disposal workflow transitions atomically, stores private evidence, enforces rbac, and generates bap pdf', function () {
    Storage::fake('private');

    $pharmacist = User::factory()->pharmacist()->create();
    $staff = User::factory()->warehouseStaff()->create();
    $regularRack = StorageLocation::factory()->create(['zone' => StorageZone::Ambient, 'code' => 'A-01']);
    $quarantineRack = StorageLocation::factory()->create(['zone' => StorageZone::Quarantine, 'code' => 'Q-01']);
    $medicine = Medicine::factory()->create(['default_location_id' => $regularRack->id]);

    $expiredBatch = MedicineBatch::factory()->create([
        'medicine_id' => $medicine->id,
        'storage_location_id' => $regularRack->id,
        'batch_number' => 'DISP-EXP-01',
        'expired_at' => now()->subDays(10),
        'initial_qty' => 12,
        'current_qty' => 12,
        'unit_price' => 30000,
        'status' => BatchStatus::Active,
    ]);

    // Staff moves expired batch to Quarantine
    $this->actingAs($staff)
        ->post(route('disposals.quarantine'), [
            'medicine_batch_id' => $expiredBatch->id,
            'notes' => 'Dipindahkan ke rak Q-01',
        ])
        ->assertRedirect(route('disposals.index'));

    $record = DisposalRecord::query()->firstOrFail();
    expect($record->disposal_number)->toMatch('/^BAP-\d{6}-0001$/')
        ->and($record->status)->toBe(DisposalStatus::Quarantined)
        ->and($expiredBatch->refresh()->status)->toBe(BatchStatus::Quarantined)
        ->and($expiredBatch->storage_location_id)->toBe($quarantineRack->id)
        ->and(StockMovement::query()->where('movement_type', MovementType::QuarantineMove->value)->exists())->toBeTrue();

    // Staff cannot execute disposal or download BAP PDF (403)
    $this->actingAs($staff)
        ->post(route('disposals.dispose', $record), [
            'disposal_method' => 'Insinerasi',
            'witness_name' => 'Saksi',
            'witness_role' => 'Internal',
        ])
        ->assertForbidden();

    $this->actingAs($staff)->get(route('disposals.pdf', $record))->assertForbidden();

    // Pharmacist executes disposal with private photo evidence
    $photo = UploadedFile::fake()->image('bukti-pemusnahan.jpg');
    $this->actingAs($pharmacist)
        ->post(route('disposals.dispose', $record), [
            'disposal_method' => 'Insinerasi Pihak Ketiga KLHK',
            'witness_name' => 'dr. Hendra Wijaya',
            'witness_role' => 'Saksi Pengawas',
            'notes' => 'Dimusnahkan sesuai SOP',
            'evidence_photo' => $photo,
        ])
        ->assertRedirect(route('disposals.index'));

    $record->refresh();
    $expiredBatch->refresh();

    expect($record->status)->toBe(DisposalStatus::Disposed)
        ->and($record->evidence_photo_path)->toStartWith('disposals/')
        ->and($expiredBatch->current_qty)->toBe(0)
        ->and($expiredBatch->status)->toBe(BatchStatus::Disposed)
        ->and(StockMovement::query()
            ->where('movement_type', MovementType::DisposalOut->value)
            ->where('reference_number', $record->disposal_number)
            ->where('quantity_delta', -12)
            ->exists())->toBeTrue();

    Storage::disk('private')->assertExists($record->evidence_photo_path);

    // Stream private evidence & download BAP PDF
    $this->actingAs($pharmacist)
        ->get(route('disposals.evidence', $record))
        ->assertOk();

    $pdfResponse = $this->actingAs($pharmacist)
        ->get(route('disposals.pdf', $record))
        ->assertOk()
        ->assertHeader('Content-Type', 'application/pdf');

    expect($pdfResponse->getContent())->toStartWith('%PDF');
});

test('price intelligence page, expiry calendar data, and utf-8 bom csv exports work cleanly', function () {
    $pharmacist = User::factory()->pharmacist()->create();
    $supplierA = Supplier::factory()->create(['code' => 'PBF-A', 'name' => 'PT Distribusi A']);
    $supplierB = Supplier::factory()->create(['code' => 'PBF-B', 'name' => 'PT Distribusi B']);
    $medicine = Medicine::factory()->create(['sku' => 'OBT-PRICE-01', 'name' => 'Cefixime 200mg']);

    $batch1 = MedicineBatch::factory()->create([
        'medicine_id' => $medicine->id,
        'supplier_id' => $supplierA->id,
        'batch_number' => 'CFX-01',
        'unit_price' => 40000,
        'expired_at' => now()->addMonths(4),
        'current_qty' => 20,
    ]);

    MedicineBatch::factory()->create([
        'medicine_id' => $medicine->id,
        'supplier_id' => $supplierB->id,
        'batch_number' => 'CFX-02',
        'unit_price' => 48000,
        'price_change_pct' => 20.0,
        'expired_at' => now()->addMonths(8),
        'current_qty' => 15,
    ]);

    StockMovement::query()->create([
        'medicine_id' => $medicine->id,
        'medicine_batch_id' => $batch1->id,
        'movement_type' => MovementType::In,
        'quantity_delta' => 20,
        'balance_before' => 0,
        'balance_after' => 20,
        'unit_price_snapshot' => 40000,
        'reference_number' => 'GR-CSV-001',
        'performed_by' => $pharmacist->id,
        'occurred_at' => now(),
    ]);

    // Price intelligence renders comparison & spike alert
    $this->actingAs($pharmacist)
        ->get(route('price-intelligence.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('price-intelligence/index')
            ->has('comparisons', 1)
            ->where('comparisons.0.spread_pct', 20)
            ->has('spikeAlerts', 1)
            ->has('historyPoints', 2),
        );

    // Expiry Radar includes calendarDays for W2-007
    $this->actingAs($pharmacist)
        ->get(route('expiry-radar.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->has('calendarDays', 2));

    // CSV Export Expiry Radar has UTF-8 BOM
    $radarCsv = $this->actingAs($pharmacist)
        ->get(route('expiry-radar.export'))
        ->assertOk();
    $radarContent = $radarCsv->streamedContent();
    expect($radarContent)->toStartWith("\xEF\xBB\xBF")
        ->and($radarContent)->toContain('OBT-PRICE-01')
        ->and($radarContent)->toContain('CFX-01');

    // CSV Export Stock Card has UTF-8 BOM
    $stockCsv = $this->actingAs($pharmacist)
        ->get(route('stock-card.export'))
        ->assertOk();
    $stockContent = $stockCsv->streamedContent();
    expect($stockContent)->toStartWith("\xEF\xBB\xBF")
        ->and($stockContent)->toContain('GR-CSV-001');
});
