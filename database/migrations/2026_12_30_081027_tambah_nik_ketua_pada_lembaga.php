<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tambahkan NIK ketua lembaga.
     */
    public function up(): void
    {
        Schema::table('lembaga', function (Blueprint $table) {
            $table->string('nik_ketua', 16)->nullable()->after('ketua');
        });
    }

    /**
     * Hapus kolom NIK ketua lembaga.
     */
    public function down(): void
    {
        Schema::table('lembaga', function (Blueprint $table) {
            $table->dropColumn('nik_ketua');
        });
    }
};
