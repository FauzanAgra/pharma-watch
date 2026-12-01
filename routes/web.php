<?php

use App\Http\Controllers\DemoSwitcherController;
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
});

require __DIR__.'/settings.php';
