<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Riwayat Scan AI: juga dipakai sebagai data pengujian akurasi di jurnal
        Schema::create('ai_scan', function (Blueprint $table) {
            $table->id();
            $table->enum('jenis', ['surat_jalan', 'nota_penjualan']);
            $table->string('foto_path');
            $table->json('hasil_json')->nullable();          // hasil baca AI
            $table->json('hasil_dikonfirmasi')->nullable();  // setelah dicek pengguna
            $table->enum('status', ['diproses', 'berhasil', 'gagal', 'dikonfirmasi'])->default('diproses');
            $table->text('error')->nullable();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ai_scan');
    }
};
