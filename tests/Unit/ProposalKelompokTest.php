<?php

namespace Tests\Unit;

use App\Models\Proposal;
use App\Support\ProposalKelompok;
use Tests\TestCase;

class ProposalKelompokTest extends TestCase
{
    public function test_proposals_are_split_into_the_expected_groups(): void
    {
        $kelompok = new ProposalKelompok(2026);

        $hasil = $kelompok->bagi(collect([
            $this->proposal('2026-11-20', 'Berkas Masuk'),
            $this->proposal('2026-08-11', 'Verifikasi'),
            $this->proposal('2025-09-12', 'Disetujui'),
            $this->proposal('2020-12-01', 'Disetujui'),
            $this->proposal('2027-02-17', 'Berkas Masuk'),
            $this->proposal('2028-02-16', 'Verifikasi'),
            $this->proposal('2029-01-10', 'Berkas Masuk'),
        ]));

        $this->assertCount(1, $hasil['baru']);
        $this->assertSame('2026-11-20', $hasil['baru']->first()->tanggal_proposal->toDateString());

        $this->assertCount(2, $hasil['realisasi']);
        $this->assertSame(
            ['2026-08-11', '2025-09-12'],
            $hasil['realisasi']->map(fn (Proposal $proposal): string => $proposal->tanggal_proposal->toDateString())->all(),
        );

        $this->assertCount(2, $hasil['mendatang']);
        $this->assertSame(
            ['2027-02-17', '2028-02-16'],
            $hasil['mendatang']->map(fn (Proposal $proposal): string => $proposal->tanggal_proposal->toDateString())->all(),
        );
    }

    public function test_proposals_can_be_grouped_by_year_in_both_directions(): void
    {
        $kelompok = new ProposalKelompok(2026);

        $daftar = collect([
            $this->proposal('2024-05-10', 'Disetujui'),
            $this->proposal('2026-02-10', 'Disetujui'),
            $this->proposal('2025-03-10', 'Disetujui'),
        ]);

        $this->assertSame([2026, 2025, 2024], $kelompok->perTahun($daftar)->keys()->all());
        $this->assertSame([2024, 2025, 2026], $kelompok->perTahun($daftar, false)->keys()->all());
    }

    private function proposal(string $tanggalProposal, string $progres): Proposal
    {
        $proposal = new Proposal;
        $proposal->tanggal_proposal = $tanggalProposal;
        $proposal->progres = $progres;

        return $proposal;
    }
}
