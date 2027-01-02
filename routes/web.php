<?php

use App\Http\Controllers\Web\AuthController;
use App\Http\Controllers\Web\BarangController;
use App\Http\Controllers\Web\BarangMasukController;
use App\Http\Controllers\Web\PerjalananController;
use App\Http\Controllers\Web\ProfilController;
use App\Http\Controllers\Web\StokController;
use App\Http\Controllers\Web\DashboardController;
use App\Http\Controllers\Web\LaporanController;
use App\Http\Controllers\Web\Master\DistributorController;
use App\Http\Controllers\Web\Master\JenisSatuanController;
use App\Http\Controllers\Web\Master\PenggunaController;
use App\Http\Controllers\Web\Master\RuteController;
use Illuminate\Support\Facades\Route;

// Beranda publik (tanpa login): perkenalan aplikasi INVENTRA
Route::view('/', 'beranda')->name('beranda');

// Website profil Mega Buwana (publik, tanpa login)
Route::prefix('mega-buwana')->name('profil.')->controller(ProfilController::class)->group(function () {
    Route::get('/', 'beranda')->name('beranda');
    Route::get('/produk', 'produk')->name('produk');
    Route::get('/tentang', 'tentang')->name('tentang');
    Route::get('/galeri', 'galeri')->name('galeri');
    Route::get('/kontak', 'kontak')->name('kontak');
});

// Web hanya untuk pemilik. Petugas gudang memakai aplikasi mobile.
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'form'])->name('login');
    Route::post('/login', [AuthController::class, 'masuk'])->middleware('throttle:10,1');
});

Route::middleware(['auth', 'peran:pemilik'])->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    Route::get('/barang/label', [BarangController::class, 'label'])->name('barang.label');
    Route::get('/barang/data', [BarangController::class, 'data'])->name('barang.data'); // JSON untuk pencarian langsung (Fetch API)
    Route::resource('barang', BarangController::class)->except('destroy');

    Route::get('/barang-masuk', [BarangMasukController::class, 'index'])->name('barang-masuk.index');
    Route::get('/barang-masuk/{barangMasuk}', [BarangMasukController::class, 'show'])->name('barang-masuk.show');
    Route::get('/perjalanan', [PerjalananController::class, 'index'])->name('perjalanan.index');
    Route::get('/perjalanan/{perjalanan}', [PerjalananController::class, 'show'])->name('perjalanan.show');
    Route::get('/penjualan/{penjualan}/nota', fn (\App\Models\Penjualan $penjualan) => \App\Services\NotaPdf::buat($penjualan, request()->boolean('unduh')))->name('penjualan.nota');

    Route::get('/mutasi', [StokController::class, 'mutasi'])->name('mutasi.index');
    Route::get('/penyesuaian', [StokController::class, 'penyesuaian'])->name('penyesuaian.index');
    Route::post('/penyesuaian', [StokController::class, 'simpanPenyesuaian'])->name('penyesuaian.store');

    Route::get('/laporan', [LaporanController::class, 'index'])->name('laporan.index');
    Route::get('/laporan/pdf', [LaporanController::class, 'pdf'])->name('laporan.pdf');
    Route::get('/laporan/excel', [LaporanController::class, 'excel'])->name('laporan.excel');

    // Master data
    Route::get('/distributor', [DistributorController::class, 'index'])->name('distributor.index');
    Route::post('/distributor', [DistributorController::class, 'store'])->name('distributor.store');
    Route::put('/distributor/{distributor}', [DistributorController::class, 'update'])->name('distributor.update');
    Route::delete('/distributor/{distributor}', [DistributorController::class, 'destroy'])->name('distributor.destroy');

    Route::get('/rute', [RuteController::class, 'index'])->name('rute.index');
    Route::post('/rute', [RuteController::class, 'simpanRute'])->name('rute.store');
    Route::put('/rute/{rute}', [RuteController::class, 'simpanRute'])->name('rute.update');
    Route::delete('/rute/{rute}', [RuteController::class, 'hapusRute'])->name('rute.destroy');
    Route::post('/toko', [RuteController::class, 'simpanToko'])->name('toko.store');
    Route::put('/toko/{toko}', [RuteController::class, 'simpanToko'])->name('toko.update');
    Route::patch('/toko/{toko}/geser', [RuteController::class, 'geserToko'])->name('toko.geser');
    Route::patch('/toko/{toko}/lokasi', [RuteController::class, 'lokasiToko'])->name('toko.lokasi');
    Route::patch('/toko/{toko}/aktif', [RuteController::class, 'aktifToko'])->name('toko.aktif');
    Route::delete('/toko/{toko}', [RuteController::class, 'hapusToko'])->name('toko.destroy');

    Route::get('/jenis-satuan', [JenisSatuanController::class, 'index'])->name('jenis.index');
    Route::post('/jenis', [JenisSatuanController::class, 'simpanJenis'])->name('jenis.store');
    Route::put('/jenis/{jenis}', [JenisSatuanController::class, 'simpanJenis'])->name('jenis.update');
    Route::delete('/jenis/{jenis}', [JenisSatuanController::class, 'hapusJenis'])->name('jenis.destroy');
    Route::post('/satuan', [JenisSatuanController::class, 'simpanSatuan'])->name('satuan.store');
    Route::put('/satuan/{satuan}', [JenisSatuanController::class, 'simpanSatuan'])->name('satuan.update');
    Route::delete('/satuan/{satuan}', [JenisSatuanController::class, 'hapusSatuan'])->name('satuan.destroy');

    Route::get('/pengguna', [PenggunaController::class, 'index'])->name('pengguna.index');
    Route::post('/pengguna', [PenggunaController::class, 'store'])->name('pengguna.store');
    Route::put('/pengguna/{pengguna}', [PenggunaController::class, 'update'])->name('pengguna.update');

    Route::post('/logout', [AuthController::class, 'keluar'])->name('logout');
});
