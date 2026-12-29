<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Buat tabel data kode rekening untuk master NPHD.
     */
    public function up(): void
    {
        Schema::create('kode_rekening', function (Blueprint $table) {
            $table->id();
            $table->string('kode_perangkat_daerah', 100)->nullable();
            $table->string('kode_rekening_belanja', 100)->nullable();
            $table->timestamps();
        });
    }

    /**
     * Hapus tabel data kode rekening.
     */
    public function down(): void
    {
        Schema::dropIfExists('kode_rekening');
    }
};
