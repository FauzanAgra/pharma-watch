<?php

use App\Http\Controllers\AuditLogController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DemoSwitcherController;
use App\Http\Controllers\DispensingController;
use App\Http\Controllers\ExpiryRadarController;
use App\Http\Controllers\GoodsReceiptController;
use App\Http\Controllers\InvoiceOcrController;
use App\Http\Controllers\MedicineController;
use App\Http\Controllers\ShelfInspectorController;
use App\Http\Controllers\StockCardController;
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
    Route::get('dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('shelves/{location}/inspector', [ShelfInspectorController::class, 'show'])->name('shelves.inspector');

    Route::get('medicines', [MedicineController::class, 'index'])->name('medicines.index');
    Route::post('medicines', [MedicineController::class, 'store'])->name('medicines.store');
    Route::patch('medicines/{medicine}', [MedicineController::class, 'update'])->name('medicines.update');

    Route::get('suppliers', [SupplierController::class, 'index'])->name('suppliers.index');
    Route::post('suppliers', [SupplierController::class, 'store'])->name('suppliers.store');
    Route::patch('suppliers/{supplier}', [SupplierController::class, 'update'])->name('suppliers.update');

    Route::get('storage-locations', [StorageLocationController::class, 'index'])->name('storage-locations.index');
    Route::post('storage-locations', [StorageLocationController::class, 'store'])->name('storage-locations.store');
    Route::patch('storage-locations/{storage_location}', [StorageLocationController::class, 'update'])->name('storage-locations.update');

    Route::get('expiry-radar', [ExpiryRadarController::class, 'index'])->name('expiry-radar.index');

    Route::get('receiving', [GoodsReceiptController::class, 'index'])->name('receiving.index');
    Route::get('receiving/create', [GoodsReceiptController::class, 'create'])->name('receiving.create');
    Route::post('receiving', [GoodsReceiptController::class, 'store'])->name('receiving.store');
    Route::post('receiving/check-price', [GoodsReceiptController::class, 'checkPrice'])->name('receiving.check-price');
    Route::post('receiving/ocr-scan', [InvoiceOcrController::class, 'scan'])
        ->middleware('throttle:10,1')
        ->name('receiving.ocr-scan');
    Route::get('receiving/demo-samples/{sampleId}', [InvoiceOcrController::class, 'sampleAsset'])
        ->name('receiving.demo-sample-asset');
    Route::get('receiving/temp-invoice', [GoodsReceiptController::class, 'streamTempInvoice'])
        ->name('receiving.temp-invoice');
    Route::get('receiving/{goodsReceipt}/invoice', [GoodsReceiptController::class, 'streamInvoice'])
        ->name('receiving.stream-invoice');

    Route::get('dispensing', [DispensingController::class, 'index'])->name('dispensing.index');
    Route::post('dispensing/preview-fefo', [DispensingController::class, 'preview'])->name('dispensing.preview');
    Route::post('dispensing', [DispensingController::class, 'store'])->name('dispensing.store');

    Route::get('stock-card', [StockCardController::class, 'index'])->name('stock-card.index');
    Route::get('audit-logs', [AuditLogController::class, 'index'])
        ->middleware('role:pharmacist')
        ->name('audit-logs.index');
});

require __DIR__.'/settings.php';
