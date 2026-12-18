<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('verifikasi_laporan', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('laporan_kejadian_id')->unique();
            $table->unsignedBigInteger('user_id')->nullable()->index(); // pencatat (Admin BPBD)
            $table->string('hasil', 20);                // Terverifikasi | Ditolak
            $table->string('prioritas', 10)->nullable(); // Tinggi | Sedang | Rendah
            $table->text('alasan')->nullable();
            $table->text('catatan_internal')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('verifikasi_laporan');
    }
};