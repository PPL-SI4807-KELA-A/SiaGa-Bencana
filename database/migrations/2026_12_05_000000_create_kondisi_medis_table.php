<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('kondisi_medis', function (Blueprint $table) {
            $table->id();
            // Tanpa foreign key (aturan CONTRIBUTING): pengungsi dan users disimpan sebagai kolom biasa.
            $table->unsignedBigInteger('pengungsi_id');
            $table->date('tanggal_periksa');
            $table->text('keluhan');
            $table->enum('tingkat_kondisi', ['Ringan', 'Sedang', 'Berat']);
            $table->text('tindakan');
            $table->unsignedBigInteger('dicatat_oleh')->nullable();
            $table->timestamps();

            $table->index(['pengungsi_id', 'tanggal_periksa']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('kondisi_medis');
    }
};
