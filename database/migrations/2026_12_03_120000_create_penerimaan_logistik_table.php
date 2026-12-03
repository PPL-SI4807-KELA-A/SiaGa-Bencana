<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('penerimaan_logistik', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('posko_id');
            $table->unsignedBigInteger('stok_posko_id');
            $table->unsignedBigInteger('sumber_bantuan_id');
            $table->unsignedInteger('jumlah');
            $table->timestamps();

            $table->index(['posko_id', 'created_at'], 'penerimaan_logistik_posko_created_at_index');
            $table->index('stok_posko_id', 'penerimaan_logistik_stok_posko_id_index');
            $table->index('sumber_bantuan_id', 'penerimaan_logistik_sumber_bantuan_id_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('penerimaan_logistik');
    }
};
