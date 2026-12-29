<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Catat riwayat perubahan progres proposal beserta penggunanya.
     */
    public function up(): void
    {
        Schema::create('riwayat_progres', function (Blueprint $table) {
            $table->id();
            $table->foreignId('proposal_id')->constrained('proposals')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            // Nama pengguna disimpan sebagai snapshot agar riwayat tetap terbaca
            // meskipun akun pengguna diubah atau dihapus.
            $table->string('nama_pengguna', 150);
            $table->string('tahap', 30);
            $table->string('tahap_sebelumnya', 30)->nullable();
            $table->date('tanggal');
            $table->timestamps();
        });
    }

    /**
     * Hapus tabel riwayat progres.
     */
    public function down(): void
    {
        Schema::dropIfExists('riwayat_progres');
    }
};
