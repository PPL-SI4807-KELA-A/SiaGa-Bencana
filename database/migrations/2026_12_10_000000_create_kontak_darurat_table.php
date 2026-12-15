<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('kontak_darurat', function (Blueprint $table) {
            $table->id();
            // Tanpa foreign key: pengungsi_id merupakan kolom biasa sesuai aturan PBI.
            $table->unsignedBigInteger('pengungsi_id');
            $table->string('nama_kontak', 100);
            $table->string('hubungan', 50);
            $table->string('no_telepon', 13);
            $table->timestamps();

            $table->index('pengungsi_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('kontak_darurat');
    }
};
