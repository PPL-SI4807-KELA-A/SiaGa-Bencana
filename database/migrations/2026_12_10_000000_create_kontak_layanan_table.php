<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('kontak_layanan', function (Blueprint $table) {
            $table->id();
            $table->string('nama_instansi', 150);
            $table->string('jenis_layanan', 50);
            $table->string('nomor_telepon', 20);
            $table->string('desa_kelurahan', 100)->nullable();
            $table->boolean('aktif')->default(true);
            // Tanpa foreign key: tabel users milik PBI lain (aturan CONTRIBUTING).
            $table->unsignedBigInteger('dicatat_oleh')->nullable();
            $table->timestamps();

            $table->index(['aktif', 'jenis_layanan']);
            $table->index('desa_kelurahan');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('kontak_layanan');
    }
};