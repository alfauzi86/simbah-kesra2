<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Sesuaikan status progres lama dengan tujuh tahapan yang baru.
     */
    public function up(): void
    {
        DB::table('proposals')
            ->where('progres', 'Verifikasi')
            ->update(['progres' => 'Verifikasi Berkas']);

        DB::table('proposals')
            ->where('progres', 'Disetujui')
            ->update(['progres' => 'Realisasi']);
    }

    /**
     * Kembalikan status ke nama tahapan sebelumnya.
     */
    public function down(): void
    {
        DB::table('proposals')
            ->where('progres', 'Verifikasi Berkas')
            ->update(['progres' => 'Verifikasi']);

        DB::table('proposals')
            ->where('progres', 'Realisasi')
            ->update(['progres' => 'Disetujui']);
    }
};
