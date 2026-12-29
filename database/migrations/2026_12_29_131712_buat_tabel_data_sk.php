<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Buat tabel data SK untuk master NPHD.
     */
    public function up(): void
    {
        Schema::create('data_sk', function (Blueprint $table) {
            $table->id();
            $table->string('nomor_sk', 100);
            $table->date('tanggal_sk');
            $table->string('tentang_sk', 255);
            $table->timestamps();
        });
    }

    /**
     * Hapus tabel data SK.
     */
    public function down(): void
    {
        Schema::dropIfExists('data_sk');
    }
};
