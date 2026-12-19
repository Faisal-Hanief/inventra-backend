<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Barang "per bal, harga per kg" (PE Hitam, PE Biru, tambang 3-8 mm, polibag):
 * stok/muat/sisa dihitung dalam bal, harga dihitung dari berat (kg) tiap bal saat dijual.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('barang', function (Blueprint $table) {
            $table->boolean('harga_per_kg')->default(false)->after('harga_jual');
        });

        Schema::table('barang_masuk_detail', function (Blueprint $table) {
            $table->decimal('berat_kg', 12, 2)->nullable()->after('jumlah_diterima'); // total kg di surat jalan (info)
        });

        Schema::table('penjualan_detail', function (Blueprint $table) {
            $table->decimal('berat_kg', 12, 2)->nullable()->after('jumlah');   // total kg semua bal
            $table->json('rincian_berat')->nullable()->after('berat_kg');      // [20.1, 20.5, 21.2]
        });
    }

    public function down(): void
    {
        Schema::table('penjualan_detail', fn (Blueprint $t) => $t->dropColumn(['berat_kg', 'rincian_berat']));
        Schema::table('barang_masuk_detail', fn (Blueprint $t) => $t->dropColumn('berat_kg'));
        Schema::table('barang', fn (Blueprint $t) => $t->dropColumn('harga_per_kg'));
    }
};
