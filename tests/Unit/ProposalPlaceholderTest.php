<?php

namespace Tests\Unit;

use App\Support\ProposalPlaceholder;
use Tests\TestCase;

class ProposalPlaceholderTest extends TestCase
{
    public function test_every_proposal_has_the_required_fields(): void
    {
        $daftar = (new ProposalPlaceholder)->semua();

        $this->assertCount(12, $daftar);

        foreach ($daftar as $proposal) {
            foreach ([
                'id',
                'nama_lembaga',
                'jenis',
                'nomor_skt_ijop',
                'alamat',
                'ketua',
                'nilai_rab',
                'peruntukan',
                'progres',
                'persen',
            ] as $field) {
                $this->assertArrayHasKey($field, $proposal);
            }

            $this->assertGreaterThan(0, $proposal['nilai_rab']);
            $this->assertArrayHasKey($proposal['progres'], ProposalPlaceholder::PROGRES);
        }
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
