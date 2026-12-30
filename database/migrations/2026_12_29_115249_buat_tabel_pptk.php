<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Buat tabel daftar PPTK untuk master NPHD.
     */
    public function up(): void
    {
        Schema::create('pptk', function (Blueprint $table) {
            $table->id();
            $table->string('nama', 150);
            $table->string('nip', 30)->unique();
            $table->timestamps();
        });
    }

    /**
     * Hapus tabel daftar PPTK.
     */
    public function down(): void
    {
        Schema::dropIfExists('pptk');
    }
};
