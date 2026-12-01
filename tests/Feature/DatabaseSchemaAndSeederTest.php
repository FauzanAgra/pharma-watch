<?php

use App\Enums\BatchStatus;
use App\Enums\ExpiryTier;
use App\Enums\InputMethod;
use App\Enums\MovementType;
use App\Enums\StorageZone;
use App\Enums\UserRole;
use App\Models\AuditLog;
use App\Models\GoodsReceipt;
use App\Models\Medicine;
use App\Models\MedicineBatch;
use App\Models\StockMovement;
use App\Models\StorageLocation;
use App\Models\Supplier;
use App\Models\User;
use Database\Seeders\PharmaWatchDemoSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

uses(RefreshDatabase::class);

test('domain backed enums provide labels and severity ordering', function () {
    expect(UserRole::Pharmacist->label())->toBe('Apoteker (Admin)')
        ->and(UserRole::WarehouseStaff->shortLabel())->toBe('Staf Gudang')
        ->and(ExpiryTier::Expired->severity())->toBeGreaterThan(ExpiryTier::Critical->severity())
        ->and(ExpiryTier::Critical->severity())->toBeGreaterThan(ExpiryTier::Warning->severity())
        ->and(ExpiryTier::Warning->severity())->toBeGreaterThan(ExpiryTier::Safe->severity())
        ->and(BatchStatus::Active->label())->toBe('Aktif')
        ->and(MovementType::OutFefo->label())->toBe('Pengeluaran FEFO')
        ->and(StorageZone::ColdChain->shortLabel())->toBe('Cold Chain')
        ->and(InputMethod::AiOcr->label())->toBe('AI Scan Faktur');
});

test('demo seeder creates realistic portfolio dataset with mathematically consistent ledger', function () {
    $this->seed(PharmaWatchDemoSeeder::class);

    $pharmacist = User::query()->where('email', 'apoteker@pharmawatch.test')->firstOrFail();
    $staff = User::query()->where('email', 'gudang@pharmawatch.test')->firstOrFail();

    expect($pharmacist->isPharmacist())->toBeTrue()
        ->and($staff->isWarehouseStaff())->toBeTrue()
        ->and(Supplier::query()->count())->toBe(4)
        ->and(StorageLocation::query()->count())->toBe(16)
        ->and(Medicine::query()->count())->toBe(25)
        ->and(GoodsReceipt::query()->count())->toBe(12)
        ->and(MedicineBatch::query()->count())->toBeGreaterThanOrEqual(50)
        ->and(AuditLog::query()->count())->toBeGreaterThanOrEqual(15);

    // Ensure all 4 expiry tiers + depleted + price spike > 10% are represented
    $today = now()->startOfDay();
    $expiredCount = MedicineBatch::query()->whereDate('expired_at', '<=', $today)->count();
    $criticalCount = MedicineBatch::query()
        ->whereDate('expired_at', '>', $today)
        ->whereDate('expired_at', '<=', $today->copy()->addDays(180))
        ->count();
    $warningCount = MedicineBatch::query()
        ->whereDate('expired_at', '>', $today->copy()->addDays(180))
        ->whereDate('expired_at', '<=', $today->copy()->addDays(365))
        ->count();
    $safeCount = MedicineBatch::query()
        ->whereDate('expired_at', '>', $today->copy()->addDays(365))
        ->count();
    $depletedCount = MedicineBatch::query()->where('status', BatchStatus::Depleted)->count();
    $spikeCount = MedicineBatch::query()->where('price_change_pct', '>', 10)->count();

    expect($expiredCount)->toBeGreaterThanOrEqual(3)
        ->and($criticalCount)->toBeGreaterThanOrEqual(10)
        ->and($warningCount)->toBeGreaterThanOrEqual(10)
        ->and($safeCount)->toBeGreaterThanOrEqual(18)
        ->and($depletedCount)->toBeGreaterThanOrEqual(3)
        ->and($spikeCount)->toBeGreaterThanOrEqual(3);

    // Every stock_movement must obey balance_before + quantity_delta === balance_after
    // and final balance_after per batch must match medicine_batches.current_qty
    $batches = MedicineBatch::query()->with(['stockMovements' => fn ($q) => $q->orderBy('id')])->get();
    foreach ($batches as $batch) {
        expect($batch->stockMovements)->not->toBeEmpty();
        foreach ($batch->stockMovements as $movement) {
            expect($movement->balance_before + $movement->quantity_delta)
                ->toBe($movement->balance_after);
        }

        /** @var StockMovement $last */
        $last = $batch->stockMovements->last();
        expect($last->balance_after)->toBe($batch->current_qty);
    }
});

test('unique constraints prevent duplicate invoice per supplier and duplicate 2d shelf coordinates', function () {
    $supplier = Supplier::factory()->create();
    $user = User::factory()->pharmacist()->create();

    GoodsReceipt::factory()->create([
        'supplier_id' => $supplier->id,
        'received_by' => $user->id,
        'invoice_number' => 'INV-DUP-001',
    ]);

    expect(fn () => GoodsReceipt::factory()->create([
        'supplier_id' => $supplier->id,
        'received_by' => $user->id,
        'invoice_number' => 'INV-DUP-001',
    ]))->toThrow(QueryException::class);

    StorageLocation::factory()->create([
        'code' => 'Z-01',
        'zone' => StorageZone::ColdChain,
        'grid_row' => 9,
        'grid_col' => 9,
    ]);

    expect(fn () => StorageLocation::factory()->create([
        'code' => 'Z-02',
        'zone' => StorageZone::ColdChain,
        'grid_row' => 9,
        'grid_col' => 9,
    ]))->toThrow(QueryException::class);
});

test('foreign key restrict prevents deleting supplier or medicine referenced by batches', function () {
    if (DB::getDriverName() === 'sqlite') {
        DB::statement('PRAGMA foreign_keys = ON');
    }

    $supplier = Supplier::factory()->create();
    $location = StorageLocation::factory()->create();
    $medicine = Medicine::factory()->create(['default_location_id' => $location->id]);
    $user = User::factory()->pharmacist()->create();
    $receipt = GoodsReceipt::factory()->create([
        'supplier_id' => $supplier->id,
        'received_by' => $user->id,
    ]);

    MedicineBatch::factory()->create([
        'medicine_id' => $medicine->id,
        'goods_receipt_id' => $receipt->id,
        'supplier_id' => $supplier->id,
        'storage_location_id' => $location->id,
    ]);

    expect(fn () => $supplier->delete())->toThrow(QueryException::class);
    expect(fn () => $medicine->delete())->toThrow(QueryException::class);
});
