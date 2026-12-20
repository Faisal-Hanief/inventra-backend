<?php

use App\Http\Controllers\Web\AuthController;
use App\Http\Controllers\Web\BarangController;
use App\Http\Controllers\Web\BarangMasukController;
use App\Http\Controllers\Web\PerjalananController;
use App\Http\Controllers\Web\StokController;
use App\Http\Controllers\Web\DashboardController;
use App\Http\Controllers\Web\LaporanController;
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

    Route::get('/barang-masuk', [BarangMasukController::class, 'index'])->name('barang-masuk.index');
    Route::get('/barang-masuk/{barangMasuk}', [BarangMasukController::class, 'show'])->name('barang-masuk.show');
    Route::get('/perjalanan', [PerjalananController::class, 'index'])->name('perjalanan.index');
    Route::get('/perjalanan/{perjalanan}', [PerjalananController::class, 'show'])->name('perjalanan.show');

    Route::get('/mutasi', [StokController::class, 'mutasi'])->name('mutasi.index');
    Route::get('/penyesuaian', [StokController::class, 'penyesuaian'])->name('penyesuaian.index');
    Route::post('/penyesuaian', [StokController::class, 'simpanPenyesuaian'])->name('penyesuaian.store');

    Route::get('/laporan', [LaporanController::class, 'index'])->name('laporan.index');
    Route::get('/laporan/pdf', [LaporanController::class, 'pdf'])->name('laporan.pdf');
    Route::get('/laporan/excel', [LaporanController::class, 'excel'])->name('laporan.excel');

    Route::post('/logout', [AuthController::class, 'keluar'])->name('logout');
});
