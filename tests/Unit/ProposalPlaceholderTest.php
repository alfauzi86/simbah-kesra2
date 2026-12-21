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

        $this->assertCount(26, $daftar);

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
        $this->assertSame(25, $placeholder->temukan(1)['persen'] ?? null);
        $this->assertNull($placeholder->temukan(999));
    }

    public function test_total_and_total_rab_match_the_dataset(): void
    {
        $proposal = new ProposalPlaceholder;

        $this->assertSame(26, $proposal->total());
        $this->assertSame(
            (int) $proposal->semua()->sum('nilai_rab'),
            $proposal->totalRab(),
        );
    }

    public function test_progress_stages_use_ascending_percentages(): void
    {
        $persen = array_values(ProposalPlaceholder::PROGRES);

        $this->assertSame([10, 25, 40, 55, 70, 85, 90, 100], $persen);
    }

    public function test_search_is_case_insensitive_and_matches_partial_text(): void
    {
        $hasil = (new ProposalPlaceholder)->cari('MASJID HIKMAH');

        $this->assertCount(3, $hasil);
        $this->assertSame('Masjid Al-Hikmah', $hasil->first()['nama_lembaga']);
    }

    public function test_search_requires_every_term_and_can_cross_fields(): void
    {
        $placeholder = new ProposalPlaceholder;

        $hasil = $placeholder->cari('fauzan ngasem');

        $this->assertCount(3, $hasil);
        $this->assertSame(1, $hasil->first()['id']);

        $this->assertCount(0, $placeholder->cari('masjid wates'));
    }

    public function test_blank_search_returns_every_proposal(): void
    {
        $placeholder = new ProposalPlaceholder;

        $this->assertCount(26, $placeholder->cari(''));
        $this->assertCount(26, $placeholder->cari('   '));
    }
}
