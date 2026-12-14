<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('satuan', function (Blueprint $table) {
            $table->id();
            $table->string('nama', 20)->unique();          // pcs, roll, bal, kg, dus, set
            $table->timestamps();
        });

        Schema::create('jenis_barang', function (Blueprint $table) {
            $table->id();
            $table->string('nama', 100)->unique();         // Terpal, Tambang, ...
            $table->string('kode_prefix', 10)->unique();   // TRP, TMB, ...
            $table->timestamps();
        });

        Schema::create('barang', function (Blueprint $table) {
            $table->id();
            $table->foreignId('jenis_barang_id')->constrained('jenis_barang')->restrictOnDelete();
            $table->foreignId('satuan_id')->constrained('satuan')->restrictOnDelete();
            $table->string('ukuran', 50);                   // 2x3, 4 mm, 100 m, Standar
            $table->string('merek', 100)->nullable();
            $table->string('kode_barang', 30)->unique();    // isi QR code
            $table->decimal('harga_jual', 15, 2)->nullable(); // harga saran
            $table->decimal('stok', 12, 2)->default(0);       // desimal karena ada barang per kg
            $table->decimal('stok_minimum', 12, 2)->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->unique(['jenis_barang_id', 'ukuran', 'merek']);
        });

        Schema::create('distributor', function (Blueprint $table) {
            $table->id();
            $table->string('nama', 150);
            $table->string('kota', 100)->nullable();
            $table->string('no_telp', 30)->nullable();
            $table->text('alamat')->nullable();
            $table->boolean('is_active')->default(true);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        // Kamus nama barang dari dokumen -> barang di sistem (dipakai Scan AI)
        Schema::create('barang_alias', function (Blueprint $table) {
            $table->id();
            $table->foreignId('distributor_id')->nullable()->constrained('distributor')->cascadeOnDelete();
            $table->string('nama_di_dokumen', 200);
            $table->foreignId('barang_id')->constrained('barang')->cascadeOnDelete();
            $table->timestamps();
            $table->unique(['distributor_id', 'nama_di_dokumen']);
        });

        Schema::create('rute', function (Blueprint $table) {
            $table->id();
            $table->string('kode', 5)->unique();            // A, B, C
            $table->string('nama', 100);
            $table->text('keterangan')->nullable();
            $table->timestamps();
        });

        Schema::create('customer', function (Blueprint $table) {
            $table->id();
            $table->foreignId('rute_id')->constrained('rute')->restrictOnDelete();
            $table->string('nama_toko', 150);
            $table->string('daerah', 100)->nullable();       // contoh: Gedung Ram, P.U.A
            $table->string('no_telp', 30)->nullable();
            $table->text('alamat')->nullable();
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->unsignedInteger('urutan')->default(0);  // urutan kunjungan di rute
            $table->enum('jenis_langganan', ['pesan_dulu', 'tidak_pesan'])->default('tidak_pesan');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('customer');
        Schema::dropIfExists('rute');
        Schema::dropIfExists('barang_alias');
        Schema::dropIfExists('distributor');
        Schema::dropIfExists('barang');
        Schema::dropIfExists('jenis_barang');
        Schema::dropIfExists('satuan');
    }
};
