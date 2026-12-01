<?php

use App\Http\Controllers\DemoSwitcherController;
use App\Http\Controllers\MedicineController;
use App\Http\Controllers\StorageLocationController;
use App\Http\Controllers\SupplierController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return Auth::check()
        ? redirect()->route('dashboard')
        : redirect()->route('login');
})->name('home');

Route::post('/demo/switch-role', [DemoSwitcherController::class, 'switch'])
    ->middleware(['demo.mode'])
    ->name('demo.switch-role');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::inertia('dashboard', 'dashboard')->name('dashboard');

    Route::get('medicines', [MedicineController::class, 'index'])->name('medicines.index');
    Route::post('medicines', [MedicineController::class, 'store'])->name('medicines.store');
    Route::patch('medicines/{medicine}', [MedicineController::class, 'update'])->name('medicines.update');

    Route::get('suppliers', [SupplierController::class, 'index'])->name('suppliers.index');
    Route::post('suppliers', [SupplierController::class, 'store'])->name('suppliers.store');
    Route::patch('suppliers/{supplier}', [SupplierController::class, 'update'])->name('suppliers.update');

    Route::get('storage-locations', [StorageLocationController::class, 'index'])->name('storage-locations.index');
    Route::post('storage-locations', [StorageLocationController::class, 'store'])->name('storage-locations.store');
    Route::patch('storage-locations/{storage_location}', [StorageLocationController::class, 'update'])->name('storage-locations.update');
});

require __DIR__.'/settings.php';
