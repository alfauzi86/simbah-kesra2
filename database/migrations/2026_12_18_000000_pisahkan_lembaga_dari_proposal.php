<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    /**
     * Pisahkan identitas lembaga (SKT/IJOP) dari data proposal.
     *
     * Data lama digabung per nama lembaga dengan memilih nomor SKT/IJOP dari
     * proposal terbaru sebagai identitas lembaga tersebut.
     */
    public function up(): void
    {
        Schema::create('lembaga', function (Blueprint $table) {
            $table->string('nomor_skt_ijop', 100)->primary();
            $table->string('nama_lembaga', 150);
            $table->string('jenis', 50)->default('Lembaga');
            $table->string('ketua', 150);
            $table->string('nomor_hp', 30)->nullable();
            $table->string('alamat', 255);
            $table->string('kecamatan', 100);
            $table->string('desa', 100);
            $table->string('nomor_rekening_bank_jatim', 50)->nullable();
            $table->timestamps();

            $table->index('kecamatan');
            $table->index('desa');
        });

        Schema::create('proposals_baru', function (Blueprint $table) {
            $table->id();
            $table->string('nomor_skt_ijop', 100);
            $table->string('slug', 150)->unique();
            $table->string('nomor_proposal', 100)->unique();
            $table->date('tanggal_proposal');
            $table->date('tanggal_masuk');
            $table->string('rekomendasi', 150);
            $table->unsignedBigInteger('nilai_rab');
            $table->string('peruntukan', 255);
            $table->string('pengirim', 150);
            $table->string('penerima', 150);
            $table->string('progres', 30)->default('Berkas Masuk');
            $table->timestamps();

            $table->index('nomor_skt_ijop');
            $table->index('tanggal_masuk');
            $table->foreign('nomor_skt_ijop')
                ->references('nomor_skt_ijop')
                ->on('lembaga')
                ->restrictOnDelete()
                ->cascadeOnUpdate();
        });

        $lama = DB::table('proposals')
            ->orderBy('tanggal_proposal')
            ->orderBy('tanggal_masuk')
            ->orderBy('created_at')
            ->orderBy('nomor_skt_ijop')
            ->get();

        if ($lama->isNotEmpty()) {
            $kelompok = [];

            foreach ($lama as $baris) {
                $kunci = mb_strtolower(trim((string) $baris->nama_lembaga));
                $kelompok[$kunci] = $baris;
            }

            $pemilik = [];
            $waktu = now();

            foreach ($kelompok as $kunci => $terbaru) {
                $nomorSkt = mb_strtoupper(preg_replace('/\s+/u', ' ', trim((string) $terbaru->nomor_skt_ijop)) ?? '');
                $pemilik[$kunci] = $nomorSkt;

                DB::table('lembaga')->insert([
                    'nomor_skt_ijop' => $nomorSkt,
                    'nama_lembaga' => $terbaru->nama_lembaga,
                    'jenis' => $terbaru->jenis ?? 'Lembaga',
                    'ketua' => $terbaru->ketua,
                    'nomor_hp' => $terbaru->nomor_hp,
                    'alamat' => $terbaru->alamat,
                    'kecamatan' => $terbaru->kecamatan,
                    'desa' => $terbaru->desa,
                    'nomor_rekening_bank_jatim' => $terbaru->nomor_rekening_bank_jatim,
                    'created_at' => $waktu,
                    'updated_at' => $waktu,
                ]);
            }

            foreach ($lama as $baris) {
                $kunci = mb_strtolower(trim((string) $baris->nama_lembaga));
                $slug = trim((string) ($baris->slug ?? ''));

                if ($slug === '') {
                    $dasar = Str::slug((string) $baris->nomor_proposal) ?: 'proposal';
                    $slug = $dasar.'-'.substr(sha1((string) $baris->nomor_proposal), 0, 6);
                }

                DB::table('proposals_baru')->insert([
                    'nomor_skt_ijop' => $pemilik[$kunci],
                    'slug' => $slug,
                    'nomor_proposal' => $baris->nomor_proposal,
                    'tanggal_proposal' => $baris->tanggal_proposal,
                    'tanggal_masuk' => $baris->tanggal_masuk,
                    'rekomendasi' => $baris->rekomendasi,
                    'nilai_rab' => $baris->nilai_rab,
                    'peruntukan' => $baris->peruntukan,
                    'pengirim' => $baris->pengirim,
                    'penerima' => $baris->penerima,
                    'progres' => $baris->progres ?? 'Berkas Masuk',
                    'created_at' => $baris->created_at,
                    'updated_at' => $baris->updated_at,
                ]);
            }
        }

        Schema::drop('proposals');
        Schema::rename('proposals_baru', 'proposals');
    }

    /**
     * Kembalikan struktur lama (satu proposal per SKT). Bila satu lembaga
     * sudah memiliki lebih dari satu proposal, hanya proposal pertama yang
     * dipertahankan pada struktur lama.
     */
    public function down(): void
    {
        Schema::create('proposals_lama', function (Blueprint $table) {
            $table->string('nomor_skt_ijop', 100)->primary();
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
            $table->string('jenis', 50)->default('Lembaga');
            $table->string('progres', 30)->default('Berkas Masuk');
            $table->timestamps();

            $table->index('kecamatan');
            $table->index('desa');
            $table->index('tanggal_masuk');
        });

        $lembaga = DB::table('lembaga')->get()->keyBy('nomor_skt_ijop');
        $proposals = DB::table('proposals')->orderBy('id')->get()->groupBy('nomor_skt_ijop');

        foreach ($proposals as $nomorSkt => $daftar) {
            $proposal = $daftar->first();
            $induk = $lembaga->get($nomorSkt);

            if ($induk === null || $proposal === null) {
                continue;
            }

            DB::table('proposals_lama')->insert([
                'nomor_skt_ijop' => $proposal->nomor_skt_ijop,
                'slug' => $proposal->slug,
                'nomor_proposal' => $proposal->nomor_proposal,
                'tanggal_proposal' => $proposal->tanggal_proposal,
                'tanggal_masuk' => $proposal->tanggal_masuk,
                'rekomendasi' => $proposal->rekomendasi,
                'nama_lembaga' => $induk->nama_lembaga,
                'ketua' => $induk->ketua,
                'nomor_hp' => $induk->nomor_hp,
                'alamat' => $induk->alamat,
                'kecamatan' => $induk->kecamatan,
                'desa' => $induk->desa,
                'nilai_rab' => $proposal->nilai_rab,
                'peruntukan' => $proposal->peruntukan,
                'pengirim' => $proposal->pengirim,
                'penerima' => $proposal->penerima,
                'nomor_rekening_bank_jatim' => $induk->nomor_rekening_bank_jatim,
                'jenis' => $induk->jenis,
                'progres' => $proposal->progres,
                'created_at' => $proposal->created_at,
                'updated_at' => $proposal->updated_at,
            ]);
        }

        Schema::drop('proposals');
        Schema::drop('lembaga');
        Schema::rename('proposals_lama', 'proposals');
    }
};
