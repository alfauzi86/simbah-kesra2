<?php

namespace Database\Seeders;

use App\Models\Proposal;
use App\Support\ProposalPlaceholder;
use Illuminate\Database\Seeder;

class ProposalSeeder extends Seeder
{
    /**
     * Salin data ilustrasi awal ke tabel proposals.
     */
    public function run(): void
    {
        foreach ((new ProposalPlaceholder)->semua() as $item) {
            $nomorSkt = Proposal::normalisasiNomor($item['nomor_skt_ijop']);

            Proposal::query()->updateOrCreate(
                ['nomor_skt_ijop' => $nomorSkt],
                [
                    'slug' => Proposal::buatSlug($nomorSkt),
                    'nomor_proposal' => $item['nomor_proposal'],
                    'tanggal_proposal' => $item['tanggal_proposal'],
                    'tanggal_masuk' => $item['tanggal_masuk'],
                    'rekomendasi' => $item['rekom'],
                    'nama_lembaga' => $item['nama_lembaga'],
                    'ketua' => $item['ketua'],
                    'nomor_hp' => $item['nomor_hp'],
                    'alamat' => $item['alamat'],
                    'kecamatan' => $item['kecamatan'],
                    'desa' => $item['desa'],
                    'nilai_rab' => $item['nilai_rab'],
                    'peruntukan' => $item['peruntukan'],
                    'pengirim' => $item['nama_pengirim'],
                    'penerima' => $item['nama_penerima'],
                    'nomor_rekening_bank_jatim' => preg_replace('/\D+/', '', $item['nomor_rekening']),
                    'jenis' => $item['jenis'],
                    'progres' => $item['progres'],
                ],
            );
        }
    }
}
