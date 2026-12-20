<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\BarangController;
use App\Http\Controllers\Api\BarangMasukController;
use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\MasterController;
use App\Http\Controllers\Api\PenjualanController;
use App\Http\Controllers\Api\PerjalananController;
use App\Http\Controllers\Api\ScanController;
use App\Http\Controllers\Api\StokController;
use Illuminate\Support\Facades\Route;

/*
| INVENTRA REST API untuk aplikasi Flutter.
| Semua alamat diawali /api/v1. Kirim header:
|   Accept: application/json
|   Authorization: Bearer {token}   (kecuali /login)
*/

Route::prefix('v1')->group(function () {
    Route::post('login', [AuthController::class, 'login'])->middleware('throttle:10,1');

    Route::middleware('auth:sanctum')->group(function () {
        Route::post('logout', [AuthController::class, 'logout']);
        Route::get('me', [AuthController::class, 'me']);
        Route::get('dashboard', [DashboardController::class, 'index']);

        // Data barang dan stok
        Route::get('barang', [BarangController::class, 'index']);
        Route::get('barang/kode/{kode}', [BarangController::class, 'byKode']);
        Route::get('barang/{barang}', [BarangController::class, 'show']);
        Route::get('barang/{barang}/riwayat', [BarangController::class, 'riwayat']);
        Route::get('mutasi-stok', [StokController::class, 'mutasi']);

        // Data pendukung
        Route::get('jenis-barang', [MasterController::class, 'jenisBarang']);
        Route::get('satuan', [MasterController::class, 'satuan']);
        Route::get('rute', [MasterController::class, 'rute']);
        Route::get('rute/{rute}/customer', [MasterController::class, 'customerRute']);
        Route::get('distributor', [MasterController::class, 'distributor']);
        Route::post('distributor', [MasterController::class, 'simpanDistributor']);

        // Alur 1: barang masuk
        Route::get('barang-masuk', [BarangMasukController::class, 'index']);
        Route::post('barang-masuk', [BarangMasukController::class, 'store']);
        Route::get('barang-masuk/{barangMasuk}', [BarangMasukController::class, 'show']);

        // Alur 2-4: perjalanan canvas
        Route::get('perjalanan', [PerjalananController::class, 'index']);
        Route::post('perjalanan', [PerjalananController::class, 'store']);
        Route::get('perjalanan/{perjalanan}', [PerjalananController::class, 'show']);
        Route::put('perjalanan/{perjalanan}/muatan/{barang}', [PerjalananController::class, 'simpanMuatan']);
        Route::delete('perjalanan/{perjalanan}/muatan/{barang}', [PerjalananController::class, 'hapusMuatan']);
        Route::patch('perjalanan/{perjalanan}/berangkat', [PerjalananController::class, 'berangkat']);
        Route::post('perjalanan/{perjalanan}/sisa', [PerjalananController::class, 'catatSisa']);
        Route::get('perjalanan/{perjalanan}/penjualan', [PenjualanController::class, 'index']);

        // Scan AI: foto dokumen -> isian form (pengguna tetap memeriksa sebelum menyimpan)
        Route::post('scan', [ScanController::class, 'baca'])->middleware('throttle:10,1');
        Route::post('barang-alias', [ScanController::class, 'simpanAlias']);

        // Khusus pemilik
        Route::middleware('peran:pemilik')->group(function () {
            Route::patch('barang/{barang}/stok-minimum', [BarangController::class, 'updateStokMinimum']);
            Route::post('perjalanan/{perjalanan}/penjualan', [PenjualanController::class, 'store']);
            Route::get('penjualan/{penjualan}/nota', fn (\App\Models\Penjualan $penjualan) => \App\Services\NotaPdf::buat($penjualan));
            Route::post('penyesuaian-stok', [StokController::class, 'sesuaikan']);
            Route::patch('customer/{customer}/lokasi', [MasterController::class, 'lokasiCustomer']);
        });
    });
});
