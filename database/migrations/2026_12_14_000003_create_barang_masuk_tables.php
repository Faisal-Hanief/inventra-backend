<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('barang_masuk', function (Blueprint $table) {
            $table->id();
            $table->string('no_dokumen', 50)->nullable();     // no. surat jalan / nota distributor
            $table->foreignId('distributor_id')->nullable()->constrained('distributor')->nullOnDelete();
            $table->date('tanggal_terima');
            $table->string('asal_pengiriman', 100)->nullable();
            $table->string('nama_ekspedisi', 150)->nullable();
            $table->string('no_tanda_terima', 50)->nullable(); // no. TTB ekspedisi
            $table->string('nama_pengantar', 100)->nullable();
            $table->string('no_kendaraan', 20)->nullable();
            $table->unsignedInteger('jumlah_coli')->nullable();
            $table->decimal('ongkos_ekspedisi', 15, 2)->nullable(); // informasi saja
            $table->foreignId('diterima_oleh')->constrained('users')->restrictOnDelete();
            $table->boolean('ada_selisih')->default(false);
            $table->text('catatan')->nullable();
            $table->foreignId('ai_scan_id')->nullable()->constrained('ai_scan')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('barang_masuk_detail', function (Blueprint $table) {
            $table->id();
            $table->foreignId('barang_masuk_id')->constrained('barang_masuk')->cascadeOnDelete();
            $table->foreignId('barang_id')->constrained('barang')->restrictOnDelete();
            $table->decimal('jumlah_dokumen', 12, 2);       // jumlah di surat jalan
            $table->decimal('jumlah_diterima', 12, 2);      // yang benar-benar diterima -> menambah stok
            $table->decimal('selisih', 12, 2)->default(0);  // dokumen - diterima
            $table->decimal('jumlah_kemasan', 12, 2)->nullable(); // contoh: 5 (bal), hanya catatan
            $table->string('satuan_kemasan', 20)->nullable();
            $table->timestamps();
        });

        Schema::create('barang_masuk_foto', function (Blueprint $table) {
            $table->id();
            $table->foreignId('barang_masuk_id')->constrained('barang_masuk')->cascadeOnDelete();
            $table->string('path');
            $table->enum('jenis', ['surat_jalan', 'tanda_terima_ekspedisi', 'barang', 'lainnya']);
            $table->string('keterangan', 200)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('barang_masuk_foto');
        Schema::dropIfExists('barang_masuk_detail');
        Schema::dropIfExists('barang_masuk');
    }
};
