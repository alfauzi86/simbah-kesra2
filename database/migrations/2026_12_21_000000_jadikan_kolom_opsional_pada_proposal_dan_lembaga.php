<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Jadikan desa serta field opsional proposal boleh kosong.
     */
    public function up(): void
    {
        Schema::table('lembaga', function (Blueprint $table) {
            $table->string('desa', 100)->nullable()->change();
        });

        Schema::table('proposals', function (Blueprint $table) {
            $table->string('nomor_proposal', 100)->nullable()->change();
            $table->date('tanggal_proposal')->nullable()->change();
            $table->date('tanggal_masuk')->nullable()->change();
            $table->string('rekomendasi', 150)->nullable()->change();
            $table->string('pengirim', 150)->nullable()->change();
            $table->string('penerima', 150)->nullable()->change();
        });
    }

    /**
     * Kembalikan kolom menjadi wajib diisi dengan mengisi nilai kosong lebih dulu.
     */
    public function down(): void
    {
        DB::table('lembaga')->whereNull('desa')->update(['desa' => '-']);
        DB::table('proposals')->whereNull('rekomendasi')->update(['rekomendasi' => '-']);
        DB::table('proposals')->whereNull('pengirim')->update(['pengirim' => '-']);
        DB::table('proposals')->whereNull('penerima')->update(['penerima' => '-']);

        DB::table('proposals')
            ->whereNull('nomor_proposal')
            ->orderBy('id')
            ->get(['id'])
            ->each(function (object $proposal): void {
                DB::table('proposals')
                    ->where('id', $proposal->id)
                    ->update(['nomor_proposal' => 'TANPA-NOMOR-'.$proposal->id]);
            });

        DB::table('proposals')
            ->whereNull('tanggal_proposal')
            ->update(['tanggal_proposal' => DB::raw('COALESCE(created_at, CURRENT_TIMESTAMP)')]);

        DB::table('proposals')
            ->whereNull('tanggal_masuk')
            ->update(['tanggal_masuk' => DB::raw('COALESCE(created_at, CURRENT_TIMESTAMP)')]);

        Schema::table('proposals', function (Blueprint $table) {
            $table->string('nomor_proposal', 100)->nullable(false)->change();
            $table->date('tanggal_proposal')->nullable(false)->change();
            $table->date('tanggal_masuk')->nullable(false)->change();
            $table->string('rekomendasi', 150)->nullable(false)->change();
            $table->string('pengirim', 150)->nullable(false)->change();
            $table->string('penerima', 150)->nullable(false)->change();
        });

        Schema::table('lembaga', function (Blueprint $table) {
            $table->string('desa', 100)->nullable(false)->change();
        });
    }
};
