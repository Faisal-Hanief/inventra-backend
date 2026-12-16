<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * - no_masuk: nomor internal otomatis (BM-20261216-001). no_dokumen tetap = nomor surat jalan dari distributor.
 * - nama_penerima: orang yang menerima barang di gudang (akun bisa dipakai bergantian).
 * - jumlah_coli tidak dipakai di form lagi, kolomnya dibiarkan agar data lama aman.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('barang_masuk', function (Blueprint $table) {
            $table->string('no_masuk', 30)->nullable()->unique()->after('id');
            $table->string('nama_penerima', 100)->nullable()->after('diterima_oleh');
        });

        // Isi nomor untuk data yang sudah ada
        $urut = [];
        foreach (DB::table('barang_masuk')->orderBy('id')->get(['id', 'tanggal_terima']) as $r) {
            $tgl = str_replace('-', '', substr((string) $r->tanggal_terima, 0, 10));
            $urut[$tgl] = ($urut[$tgl] ?? 0) + 1;
            DB::table('barang_masuk')->where('id', $r->id)->update(['no_masuk' => sprintf('BM-%s-%03d', $tgl, $urut[$tgl])]);
        }
    }

    public function down(): void
    {
        Schema::table('barang_masuk', function (Blueprint $table) {
            $table->dropUnique(['no_masuk']);
            $table->dropColumn(['no_masuk', 'nama_penerima']);
        });
    }
};
