<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tindak_lanjut_permintaan', function (Blueprint $table) {
            $table->id();
            // ID permintaan disimpan sebagai nilai biasa, tanpa foreign key ke tabel PBI-07.
            $table->unsignedBigInteger('permintaan_id');
            $table->string('prioritas', 10);
            $table->string('status', 20);
            $table->text('alasan')->nullable();
            $table->timestamps();

            $table->index(['permintaan_id', 'created_at'], 'tindak_lanjut_permintaan_parent_latest_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tindak_lanjut_permintaan');
    }
};
