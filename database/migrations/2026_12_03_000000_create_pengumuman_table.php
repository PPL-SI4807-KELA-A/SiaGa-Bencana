<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pengumuman', function (Blueprint $table) {
            $table->id();
            $table->string('judul', 150);
            $table->text('isi');
            $table->string('kategori', 30);
            $table->date('tanggal_tayang');
            $table->string('status', 10)->default('Draf');
            // Tanpa foreign key: tabel users milik PBI lain (aturan CONTRIBUTING).
            $table->unsignedBigInteger('dicatat_oleh')->nullable();
            $table->timestamps();

            $table->index(['status', 'tanggal_tayang']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pengumuman');
    }
};