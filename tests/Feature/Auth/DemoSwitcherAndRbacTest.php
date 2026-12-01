<?php

use App\Enums\UserRole;
use App\Models\AuditLog;
use App\Models\GoodsReceipt;
use App\Models\Medicine;
use App\Models\StorageLocation;
use App\Models\Supplier;
use App\Models\User;
use Database\Seeders\PharmaWatchDemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

test('public registration route is disabled per PharmaWatch MVP', function () {
    $this->get('/register')->assertNotFound();
});

test('deactivated users cannot authenticate via Fortify login', function () {
    $inactive = User::factory()->inactive()->create();

    $this->post(route('login.store'), [
        'email' => $inactive->email,
        'password' => 'password',
    ]);

    $this->assertGuest();
});

test('demo switcher allows 1-click guest login and role switching when demo mode is enabled', function () {
    config(['pharmawatch.demo_mode' => true]);
    $this->seed(PharmaWatchDemoSeeder::class);

    // 1. Guest clicks "Masuk sebagai Apoteker"
    $this->from(route('login'))
        ->post(route('demo.switch-role'), ['role' => UserRole::Pharmacist->value])
        ->assertRedirect(route('dashboard'));

    $this->assertAuthenticated();
    expect(auth()->user()->email)->toBe('apoteker@pharmawatch.test')
        ->and(auth()->user()->isPharmacist())->toBeTrue();

    // 2. Switch live to Staf Gudang
    $this->from(route('dashboard'))
        ->post(route('demo.switch-role'), ['role' => UserRole::WarehouseStaff->value])
        ->assertRedirect(route('dashboard'));

    expect(auth()->user()->email)->toBe('gudang@pharmawatch.test')
        ->and(auth()->user()->isWarehouseStaff())->toBeTrue();

    // 3. Audit trail records demo switch events
    expect(AuditLog::query()->where('action', 'auth.demo_switched')->count())->toBe(2);
});

test('demo switcher returns 403 when demo mode is disabled', function () {
    config(['pharmawatch.demo_mode' => false]);
    User::factory()->pharmacist()->create();

    $this->post(route('demo.switch-role'), ['role' => UserRole::Pharmacist->value])
        ->assertForbidden();

    $this->assertGuest();
});

test('RBAC policies enforce pharmacist vs warehouse staff permissions', function () {
    $pharmacist = User::factory()->pharmacist()->create();
    $staff = User::factory()->warehouseStaff()->create();
    $supplier = Supplier::factory()->create();
    $location = StorageLocation::factory()->create();
    $medicine = Medicine::factory()->create(['default_location_id' => $location->id]);
    $receipt = GoodsReceipt::factory()->create([
        'supplier_id' => $supplier->id,
        'received_by' => $staff->id,
    ]);

    // Pharmacist full control on master + audit log
    expect($pharmacist->can('create', Medicine::class))->toBeTrue()
        ->and($pharmacist->can('update', $medicine))->toBeTrue()
        ->and($pharmacist->can('create', Supplier::class))->toBeTrue()
        ->and($pharmacist->can('create', StorageLocation::class))->toBeTrue()
        ->and($pharmacist->can('viewAny', AuditLog::class))->toBeTrue()
        ->and($pharmacist->can('create', GoodsReceipt::class))->toBeTrue()
        ->and($pharmacist->can('update', $receipt))->toBeFalse();

    // Warehouse staff can view masters & create/view receipts, but denied master mutations & audit log
    expect($staff->can('viewAny', Medicine::class))->toBeTrue()
        ->and($staff->can('create', Medicine::class))->toBeFalse()
        ->and($staff->can('update', $medicine))->toBeFalse()
        ->and($staff->can('create', Supplier::class))->toBeFalse()
        ->and($staff->can('create', StorageLocation::class))->toBeFalse()
        ->and($staff->can('viewAny', AuditLog::class))->toBeFalse()
        ->and($staff->can('create', GoodsReceipt::class))->toBeTrue()
        ->and($staff->can('streamInvoice', $receipt))->toBeTrue()
        ->and($staff->can('delete', $receipt))->toBeFalse();
});

test('role middleware returns 403 for unauthorized role and 200 for authorized role', function () {
    Route::middleware(['web', 'auth', 'role:pharmacist'])->get('/_test/pharmacist-only', fn () => response('ok'));

    $pharmacist = User::factory()->pharmacist()->create();
    $staff = User::factory()->warehouseStaff()->create();

    $this->actingAs($staff)->get('/_test/pharmacist-only')->assertForbidden();
    $this->actingAs($pharmacist)->get('/_test/pharmacist-only')->assertOk();
});

test('dashboard receives typed auth role, demoMode, and sidebarCounts shared props', function () {
    $this->seed(PharmaWatchDemoSeeder::class);
    $pharmacist = User::query()->where('email', 'apoteker@pharmawatch.test')->firstOrFail();

    $this->actingAs($pharmacist)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('auth.user.role', 'pharmacist')
            ->where('auth.user.is_pharmacist', true)
            ->where('demoMode', (bool) config('pharmawatch.demo_mode'))
            ->has('sidebarCounts.expiredCount')
            ->has('sidebarCounts.criticalCount')
            ->has('sidebarCounts.returnDeadlineCount'),
        );
});
