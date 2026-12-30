<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Buat tabel daftar sub kegiatan untuk master NPHD.
     */
    public function up(): void
    {
        Schema::create('sub_kegiatan', function (Blueprint $table) {
            $table->id();
            $table->string('kode', 50)->unique();
            $table->string('nama', 255);
            $table->timestamps();
        });
    }

    /**
     * Hapus tabel daftar sub kegiatan.
     */
    public function down(): void
    {
        Schema::dropIfExists('sub_kegiatan');
    }
};
