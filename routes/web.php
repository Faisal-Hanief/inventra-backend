<?php

use App\Http\Controllers\Web\AuthController;
use App\Http\Controllers\Web\BarangController;
use App\Http\Controllers\Web\DashboardController;
use Illuminate\Support\Facades\Route;

// Web hanya untuk pemilik. Petugas gudang memakai aplikasi mobile.
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'form'])->name('login');
    Route::post('/login', [AuthController::class, 'masuk'])->middleware('throttle:10,1');
});

Route::middleware(['auth', 'peran:pemilik'])->group(function () {
    Route::get('/', fn () => redirect()->route('dashboard'));
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    Route::get('/barang/label', [BarangController::class, 'label'])->name('barang.label');
    Route::resource('barang', BarangController::class)->except('destroy');

    Route::post('/logout', [AuthController::class, 'keluar'])->name('logout');
});
