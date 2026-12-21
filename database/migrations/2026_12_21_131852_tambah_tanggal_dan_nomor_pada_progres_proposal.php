<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Simpan tanggal tiap tahap progres serta nomor dokumen NPHD, SPP, dan SP2D.
     */
    public function up(): void
    {
        Schema::table('proposals', function (Blueprint $table) {
            $table->date('tanggal_berkas_masuk')->nullable();
            $table->date('tanggal_verifikasi_berkas')->nullable();
            $table->date('tanggal_survey_lokasi')->nullable();
            $table->date('tanggal_diusulkan')->nullable();
            $table->date('tanggal_nphd')->nullable();
            $table->date('tanggal_spp')->nullable();
            $table->date('tanggal_sp2d')->nullable();
            $table->date('tanggal_realisasi')->nullable();

            $table->string('nomor_nphd', 100)->nullable();
            $table->string('nomor_spp', 100)->nullable();
            $table->string('nomor_sp2d', 100)->nullable();
        });
    }

    /**
     * Hapus kolom tanggal dan nomor dokumen progres.
     */
    public function down(): void
    {
        Schema::table('proposals', function (Blueprint $table) {
            $table->dropColumn([
                'tanggal_berkas_masuk',
                'tanggal_verifikasi_berkas',
                'tanggal_survey_lokasi',
                'tanggal_diusulkan',
                'tanggal_nphd',
                'tanggal_spp',
                'tanggal_sp2d',
                'tanggal_realisasi',
                'nomor_nphd',
                'nomor_spp',
                'nomor_sp2d',
            ]);
        });
    }
};
