<?php

namespace Tests\Unit;

use App\Support\ProposalPlaceholder;
use Tests\TestCase;

class ProposalPlaceholderTest extends TestCase
{
    public function test_every_proposal_has_the_required_fields(): void
    {
        $placeholder = new ProposalPlaceholder;
        $daftar = $placeholder->semua();

        $this->assertCount(12, $daftar);

        foreach ($daftar as $proposal) {
            foreach ([
                'id',
                'nama_lembaga',
                'jenis',
                'nomor_proposal',
                'nomor_skt_ijop',
                'tanggal_proposal',
                'tanggal_masuk',
                'alamat',
                'desa',
                'kecamatan',
                'ketua',
                'nomor_hp',
                'rekom',
                'nama_pengirim',
                'nama_penerima',
                'nomor_rekening',
                'nilai_rab',
                'peruntukan',
                'progres',
                'persen',
            ] as $field) {
                $this->assertArrayHasKey($field, $proposal);
            }

            $this->assertGreaterThan(0, $proposal['nilai_rab']);
            $this->assertArrayHasKey($proposal['progres'], ProposalPlaceholder::PROGRES);
            $this->assertNotFalse(strtotime($proposal['tanggal_proposal']));
            $this->assertNotFalse(strtotime($proposal['tanggal_masuk']));
        }
    }

    public function test_proposal_can_be_found_by_id(): void
    {
        $placeholder = new ProposalPlaceholder;

        $this->assertSame('Masjid Al-Hikmah', $placeholder->temukan(1)['nama_lembaga'] ?? null);
        $this->assertSame(50, $placeholder->temukan(1)['persen'] ?? null);
        $this->assertNull($placeholder->temukan(999));
    }

    public function test_total_and_total_rab_match_the_dataset(): void
    {
        $proposal = new ProposalPlaceholder;

        $this->assertSame(12, $proposal->total());
        $this->assertSame(
            (int) $proposal->semua()->sum('nilai_rab'),
            $proposal->totalRab(),
        );
    }

    public function test_progress_stages_use_ascending_percentages(): void
    {
        $persen = array_values(ProposalPlaceholder::PROGRES);

        $this->assertSame([25, 50, 75, 100], $persen);
    }
}
