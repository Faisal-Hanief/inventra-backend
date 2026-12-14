<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('perjalanan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('rute_id')->constrained('rute')->restrictOnDelete();
            $table->enum('status', ['persiapan', 'berjalan', 'selesai'])->default('persiapan');
            $table->date('tanggal_rencana')->nullable();
            $table->dateTime('tanggal_berangkat')->nullable();
            $table->dateTime('tanggal_kembali')->nullable();
            $table->text('keterangan_selisih')->nullable();  // wajib jika terjual + sisa != muat
            $table->foreignId('dibuat_oleh')->constrained('users')->restrictOnDelete();
            $table->timestamps();
        });

        Schema::create('perjalanan_muatan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('perjalanan_id')->constrained('perjalanan')->cascadeOnDelete();
            $table->foreignId('barang_id')->constrained('barang')->restrictOnDelete();
            $table->decimal('jumlah_pesanan', 12, 2)->default(0);
            $table->decimal('jumlah_cadangan', 12, 2)->default(0);
            $table->decimal('jumlah_sisa', 12, 2)->nullable(); // diisi saat mobil kembali
            $table->timestamps();
            $table->unique(['perjalanan_id', 'barang_id']);
        });

        Schema::create('penjualan', function (Blueprint $table) {
            $table->id();
            $table->string('no_penjualan', 30)->unique();     // dibuat sistem: PJ-20261205-001
            $table->foreignId('perjalanan_id')->constrained('perjalanan')->restrictOnDelete();
            $table->foreignId('customer_id')->nullable()->constrained('customer')->nullOnDelete();
            $table->date('tanggal');
            $table->enum('metode_bayar', ['cash', 'tempo']);  // cash = nota putih, tempo = nota merah
            $table->decimal('total', 15, 2)->default(0);
            $table->text('catatan')->nullable();
            $table->foreignId('dicatat_oleh')->constrained('users')->restrictOnDelete();
            $table->foreignId('ai_scan_id')->nullable()->constrained('ai_scan')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('penjualan_detail', function (Blueprint $table) {
            $table->id();
            $table->foreignId('penjualan_id')->constrained('penjualan')->cascadeOnDelete();
            $table->foreignId('barang_id')->constrained('barang')->restrictOnDelete();
            $table->decimal('jumlah', 12, 2);
            $table->decimal('harga_satuan', 15, 2);
            $table->decimal('subtotal', 15, 2);
            $table->boolean('sudah_dicek')->default(false);   // pengganti tanda X di nota
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('penjualan_detail');
        Schema::dropIfExists('penjualan');
        Schema::dropIfExists('perjalanan_muatan');
        Schema::dropIfExists('perjalanan');
    }
};
