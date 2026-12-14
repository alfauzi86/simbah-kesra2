<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('proposals', function (Blueprint $table) {
            // Nomor SKT/IJOP menjadi identitas utama proposal.
            $table->string('nomor_skt_ijop', 100)->primary();
            // Slug URL yang aman, karena nomor SKT/IJOP dapat memuat tanda "/".
            $table->string('slug', 150)->unique();

            $table->string('nomor_proposal', 100);
            $table->date('tanggal_proposal');
            $table->date('tanggal_masuk');
            $table->string('rekomendasi', 150);

            $table->string('nama_lembaga', 150);
            $table->string('ketua', 150);
            $table->string('nomor_hp', 30)->nullable();
            $table->string('alamat', 255);
            $table->string('kecamatan', 100);
            $table->string('desa', 100);

            $table->unsignedBigInteger('nilai_rab');
            $table->string('peruntukan', 255);
            $table->string('pengirim', 150);
            $table->string('penerima', 150);
            $table->string('nomor_rekening_bank_jatim', 50)->nullable();

            // Kolom pendukung tampilan daftar dan detail.
            $table->string('jenis', 50)->default('Lembaga');
            $table->string('progres', 30)->default('Berkas Masuk');

            $table->timestamps();

            $table->index('kecamatan');
            $table->index('desa');
            $table->index('tanggal_masuk');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('proposals');
    }
};
