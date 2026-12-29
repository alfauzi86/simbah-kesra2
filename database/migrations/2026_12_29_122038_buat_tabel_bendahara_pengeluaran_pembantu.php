<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Buat tabel data bendahara pengeluaran pembantu untuk master NPHD.
     */
    public function up(): void
    {
        Schema::create('bendahara_pengeluaran_pembantu', function (Blueprint $table) {
            $table->id();
            $table->string('nama', 150);
            $table->string('nip', 30);
            $table->timestamps();
        });
    }

    /**
     * Hapus tabel data bendahara pengeluaran pembantu.
     */
    public function down(): void
    {
        Schema::dropIfExists('bendahara_pengeluaran_pembantu');
    }
};
