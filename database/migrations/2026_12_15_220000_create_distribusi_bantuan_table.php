<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('distribusi_bantuan', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('posko_id');
            $table->date('tanggal_distribusi');
            $table->string('penerima', 255);
            $table->unsignedBigInteger('stok_posko_id');
            $table->unsignedBigInteger('permintaan_mendesak_id')->nullable();
            $table->unsignedInteger('jumlah');
            $table->timestamps();

            $table->index(['posko_id', 'tanggal_distribusi'], 'distribusi_bantuan_posko_tanggal_index');
            $table->index('stok_posko_id', 'distribusi_bantuan_stok_posko_id_index');
            $table->index('permintaan_mendesak_id', 'distribusi_bantuan_permintaan_id_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('distribusi_bantuan');
    }
};
