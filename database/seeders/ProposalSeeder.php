<?php

namespace Database\Seeders;

use App\Models\Lembaga;
use App\Models\Proposal;
use App\Support\ProposalPlaceholder;
use Illuminate\Database\Seeder;

class ProposalSeeder extends Seeder
{
    /**
     * Salin data ilustrasi awal ke tabel lembaga dan proposals.
     */
    public function run(): void
    {
        $placeholder = new ProposalPlaceholder;

        foreach ($placeholder->lembaga() as $lembaga) {
            Lembaga::query()->updateOrCreate(
                ['nomor_skt_ijop' => $lembaga['nomor_skt_ijop']],
                $lembaga,
            );
        }

        foreach ($placeholder->semua() as $item) {
            $proposal = Proposal::query()->firstOrNew([
                'nomor_proposal' => $item['nomor_proposal'],
            ]);

            $proposal->fill([
                'nomor_skt_ijop' => $item['nomor_skt_ijop'],
                'nomor_proposal' => $item['nomor_proposal'],
                'tanggal_proposal' => $item['tanggal_proposal'],
                'tanggal_masuk' => $item['tanggal_masuk'],
                'rekomendasi' => $item['rekom'],
                'nilai_rab' => $item['nilai_rab'],
                'peruntukan' => $item['peruntukan'],
                'pengirim' => $item['nama_pengirim'],
                'penerima' => $item['nama_penerima'],
                'progres' => $item['progres'],
            ]);

            $proposal->save();
        }
    }
}
