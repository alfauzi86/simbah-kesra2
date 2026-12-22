<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Simpan nilai hibah/realisasi yang dapat berbeda dari nilai RAB.
     */
    public function up(): void
    {
        Schema::table('proposals', function (Blueprint $table) {
            $table->unsignedBigInteger('nilai_realisasi')->nullable()->after('nilai_rab');
        });
    }

    /**
     * Hapus kolom nilai realisasi proposal.
     */
    public function down(): void
    {
        Schema::table('proposals', function (Blueprint $table) {
            $table->dropColumn('nilai_realisasi');
        });
    }
};
