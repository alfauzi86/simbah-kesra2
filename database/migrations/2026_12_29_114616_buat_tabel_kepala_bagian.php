<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Buat tabel data kepala bagian untuk master NPHD.
     */
    public function up(): void
    {
        Schema::create('kepala_bagian', function (Blueprint $table) {
            $table->id();
            $table->string('nama', 150);
            $table->string('nip', 30);
            $table->string('golongan_pangkat', 100);
            $table->string('jabatan', 150);
            $table->timestamps();
        });
    }

    /**
     * Hapus tabel data kepala bagian.
     */
    public function down(): void
    {
        Schema::dropIfExists('kepala_bagian');
    }
};
