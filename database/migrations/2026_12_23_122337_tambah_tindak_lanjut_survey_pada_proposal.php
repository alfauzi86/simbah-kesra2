<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Simpan tindak lanjut survey lokasi beserta alasan bila ditolak.
     */
    public function up(): void
    {
        Schema::table('proposals', function (Blueprint $table) {
            $table->string('tindak_lanjut_survey', 20)->nullable()->after('tanggal_survey_lokasi');
            $table->text('alasan_survey_ditolak')->nullable()->after('tindak_lanjut_survey');
        });
    }

    /**
     * Hapus kolom tindak lanjut survey lokasi.
     */
    public function down(): void
    {
        Schema::table('proposals', function (Blueprint $table) {
            $table->dropColumn(['tindak_lanjut_survey', 'alasan_survey_ditolak']);
        });
    }
};
