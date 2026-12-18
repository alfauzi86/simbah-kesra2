<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    /**
     * Tambahkan slug unik agar detail lembaga dapat diakses lewat URL
     * tanpa masalah tanda "/" pada nomor SKT/IJOP.
     */
    public function up(): void
    {
        Schema::table('lembaga', function (Blueprint $table) {
            $table->string('slug', 150)->nullable()->unique()->after('nomor_skt_ijop');
        });

        DB::table('lembaga')
            ->orderBy('nomor_skt_ijop')
            ->get(['nomor_skt_ijop'])
            ->each(function (object $lembaga): void {
                $nomor = (string) $lembaga->nomor_skt_ijop;
                $dasar = Str::slug($nomor);

                if ($dasar === '') {
                    $dasar = 'lembaga';
                }

                DB::table('lembaga')
                    ->where('nomor_skt_ijop', $nomor)
                    ->update(['slug' => $dasar.'-'.substr(sha1($nomor), 0, 6)]);
            });
    }

    /**
     * Hapus slug lembaga.
     */
    public function down(): void
    {
        Schema::table('lembaga', function (Blueprint $table) {
            $table->dropUnique(['slug']);
            $table->dropColumn('slug');
        });
    }
};
