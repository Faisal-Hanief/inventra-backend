<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('penyesuaian_stok', function (Blueprint $table) {
            $table->id();
            $table->foreignId('barang_id')->constrained('barang')->restrictOnDelete();
            $table->decimal('stok_sistem', 12, 2);
            $table->decimal('stok_fisik', 12, 2);
            $table->decimal('selisih', 12, 2);                // fisik - sistem
            $table->text('alasan');
            $table->foreignId('dilakukan_oleh')->constrained('users')->restrictOnDelete();
            $table->timestamps();
        });

        // Kartu stok: setiap perubahan stok gudang tercatat di sini dan tidak boleh dihapus
        Schema::create('mutasi_stok', function (Blueprint $table) {
            $table->id();
            $table->foreignId('barang_id')->constrained('barang')->restrictOnDelete();
            $table->enum('jenis', ['masuk', 'muat', 'batal_muat', 'sisa_kembali', 'penyesuaian']);
            $table->decimal('jumlah', 12, 2);                 // + menambah, - mengurangi
            $table->decimal('stok_sebelum', 12, 2);
            $table->decimal('stok_sesudah', 12, 2);
            $table->nullableMorphs('referensi');              // barang_masuk, perjalanan, penyesuaian_stok
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->string('keterangan', 255)->nullable();
            $table->timestamps();
            $table->index(['barang_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mutasi_stok');
        Schema::dropIfExists('penyesuaian_stok');
    }
};
