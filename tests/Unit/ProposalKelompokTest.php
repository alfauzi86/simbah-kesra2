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
            $this->proposal('2024-07-01', 'Berkas Masuk'),
            $this->proposal('2026-08-11', 'Verifikasi Berkas'),
            $this->proposal('2026-07-01', 'Survey Lokasi'),
            $this->proposal('2026-05-12', 'Diusulkan'),
            $this->proposal('2026-04-07', 'NPHD'),
            $this->proposal('2025-09-12', 'Realisasi'),
            $this->proposal('2021-03-01', 'Realisasi'),
            $this->proposal('2020-12-01', 'Realisasi'),
            $this->proposal('2027-02-17', 'Berkas Masuk'),
            $this->proposal('2028-02-16', 'Verifikasi Berkas'),
            $this->proposal('2029-01-10', 'Berkas Masuk'),
        ]));

        $this->assertCount(4, $hasil['masuk']);
        $this->assertSame(
            ['2026-11-20', '2024-07-01', '2026-08-11', '2026-07-01'],
            $hasil['masuk']->map(fn (Proposal $proposal): string => $proposal->tanggal_proposal->toDateString())->all(),
        );

        $this->assertCount(2, $hasil['progres']);
        $this->assertSame(
            ['2026-05-12', '2026-04-07'],
            $hasil['progres']->map(fn (Proposal $proposal): string => $proposal->tanggal_proposal->toDateString())->all(),
        );

        $this->assertCount(2, $hasil['mendatang']);
        $this->assertSame(
            ['2027-02-17', '2028-02-16'],
            $hasil['mendatang']->map(fn (Proposal $proposal): string => $proposal->tanggal_proposal->toDateString())->all(),
        );

        $this->assertCount(2, $hasil['realisasi']);
        $this->assertSame(
            ['2025-09-12', '2021-03-01'],
            $hasil['realisasi']->map(fn (Proposal $proposal): string => $proposal->tanggal_proposal->toDateString())->all(),
        );
    }

    public function test_progress_rolls_over_to_current_year_and_past_year_moves_to_realization(): void
    {
        $diusulkan2027 = $this->proposal('2026-11-20', 'Diusulkan');
        $diusulkan2027->tahun_diusulkan = 2027;
        $progres2026 = $this->proposal('2026-08-11', 'NPHD');
        $belumDiusulkan2026 = $this->proposal('2026-07-01', 'Survey Lokasi');
        $diusulkan2028 = $this->proposal('2026-06-01', 'Diusulkan');
        $diusulkan2028->tahun_diusulkan = 2028;

        $daftar = collect([
            $diusulkan2027,
            $progres2026,
            $belumDiusulkan2026,
            $diusulkan2028,
        ]);

        $hasil2026 = (new ProposalKelompok(2026))->bagi($daftar);
        $this->assertSame(
            ['2026-07-01'],
            $hasil2026['masuk']->map(fn (Proposal $proposal): string => $proposal->tanggal_proposal->toDateString())->all(),
        );
        $this->assertSame(
            ['2026-08-11'],
            $hasil2026['progres']->map(fn (Proposal $proposal): string => $proposal->tanggal_proposal->toDateString())->all(),
        );
        $this->assertSame(
            ['2026-11-20', '2026-06-01'],
            $hasil2026['mendatang']->map(fn (Proposal $proposal): string => $proposal->tanggal_proposal->toDateString())->all(),
        );

        $kelompok2027 = new ProposalKelompok(2027);
        $hasil2027 = $kelompok2027->bagi($daftar);
        $this->assertSame(
            ['2026-07-01'],
            $hasil2027['masuk']->map(fn (Proposal $proposal): string => $proposal->tanggal_proposal->toDateString())->all(),
        );
        $this->assertSame(
            ['2026-11-20'],
            $hasil2027['progres']->map(fn (Proposal $proposal): string => $proposal->tanggal_proposal->toDateString())->all(),
        );
        $this->assertSame(
            ['2026-06-01'],
            $hasil2027['mendatang']->map(fn (Proposal $proposal): string => $proposal->tanggal_proposal->toDateString())->all(),
        );
        $this->assertSame(
            ['2026-08-11'],
            $hasil2027['realisasi']->map(fn (Proposal $proposal): string => $proposal->tanggal_proposal->toDateString())->all(),
        );
        $this->assertSame('Realisasi 2021–2026', $kelompok2027->judul('realisasi'));
    }

    public function test_past_year_progress_moves_to_realization_on_year_rollover(): void
    {
        $daftar = collect([
            $this->proposal('2026-08-11', 'NPHD'),
            $this->proposal('2025-09-12', 'Realisasi'),
        ]);

        $hasil = (new ProposalKelompok(2027))->bagi($daftar);

        $this->assertCount(0, $hasil['masuk']);
        $this->assertCount(0, $hasil['progres']);
        $this->assertSame(
            ['2026-08-11', '2025-09-12'],
            $hasil['realisasi']
                ->sortByDesc(fn (Proposal $proposal): string => $proposal->tanggal_proposal->toDateString())
                ->map(fn (Proposal $proposal): string => $proposal->tanggal_proposal->toDateString())
                ->values()
                ->all(),
        );
    }

    public function test_realization_year_range_ends_before_the_current_year(): void
    {
        $kelompok = new ProposalKelompok(2026);

        $this->assertSame(2021, $kelompok->tahunAwal());
        $this->assertSame(2025, $kelompok->tahunAkhirRealisasi());
        $this->assertSame([2027, 2028], $kelompok->tahunMendatang());
    }

    public function test_proposals_can_be_grouped_by_year_in_both_directions(): void
    {
        $kelompok = new ProposalKelompok(2026);

        $daftar = collect([
            $this->proposal('2024-05-10', 'Realisasi'),
            $this->proposal('2026-02-10', 'Realisasi'),
            $this->proposal('2025-03-10', 'Realisasi'),
        ]);

        $this->assertSame([2026, 2025, 2024], $kelompok->perTahun($daftar)->keys()->all());
        $this->assertSame([2024, 2025, 2026], $kelompok->perTahun($daftar, false)->keys()->all());
    }

    public function test_proposals_without_tanggal_proposal_use_tanggal_masuk_or_created_at_year(): void
    {
        $kelompok = new ProposalKelompok(2026);

        $pakaiTanggalMasuk = new Proposal;
        $pakaiTanggalMasuk->tanggal_masuk = '2026-03-10';
        $pakaiTanggalMasuk->progres = 'Berkas Masuk';

        $pakaiCreatedAt = new Proposal;
        $pakaiCreatedAt->created_at = '2026-04-01 08:00:00';
        $pakaiCreatedAt->progres = 'Berkas Masuk';

        $daftar = collect([$pakaiTanggalMasuk, $pakaiCreatedAt]);
        $hasil = $kelompok->bagi($daftar);

        $this->assertCount(2, $hasil['masuk']);
        $this->assertSame(2026, $pakaiTanggalMasuk->tahunProposal());
        $this->assertSame(2026, $pakaiCreatedAt->tahunProposal());
        $this->assertSame([2026], $kelompok->perTahun($daftar)->keys()->all());
    }

    public function test_tahun_diusulkan_overrides_proposal_year_for_grouping(): void
    {
        $kelompok = new ProposalKelompok(2026);
        $proposal = $this->proposal('2026-11-20', 'Diusulkan');
        $proposal->tahun_diusulkan = 2028;

        $hasil = $kelompok->bagi(collect([$proposal]));

        $this->assertSame(2028, $proposal->tahunProposal());
        $this->assertCount(0, $hasil['masuk']);
        $this->assertCount(0, $hasil['progres']);
        $this->assertCount(1, $hasil['mendatang']);
        $this->assertSame([2028], $kelompok->perTahun(collect([$proposal]))->keys()->all());
    }

    public function test_realization_percentage_is_weighted_by_approved_budget(): void
    {
        $kelompok = new ProposalKelompok(2026);

        $daftar = collect([
            $this->proposal('2026-01-10', 'Verifikasi Berkas', 100_000_000),
            $this->proposal('2026-02-10', 'Realisasi', 300_000_000),
        ]);

        $this->assertSame(81, $kelompok->persentaseRealisasi($daftar));
        $this->assertSame(0, $kelompok->persentaseRealisasi(collect()));
        $this->assertSame(0, $kelompok->persentaseRealisasi(collect([
            $this->proposal('2026-03-10', 'Realisasi', 0),
        ])));
    }

    public function test_realization_percentage_uses_realization_value_when_different_from_rab(): void
    {
        $kelompok = new ProposalKelompok(2026);

        $daftar = collect([
            $this->proposal('2026-01-10', 'Verifikasi Berkas', 100_000_000, 80_000_000),
            $this->proposal('2026-02-10', 'Realisasi', 300_000_000, 300_000_000),
        ]);

        $this->assertSame(84, $kelompok->persentaseRealisasi($daftar));
    }

    private function proposal(
        string $tanggalProposal,
        string $progres,
        int $nilaiRab = 0,
        ?int $nilaiRealisasi = null,
    ): Proposal {
        $proposal = new Proposal;
        $proposal->tanggal_proposal = $tanggalProposal;
        $proposal->progres = $progres;
        $proposal->nilai_rab = $nilaiRab;
        $proposal->nilai_realisasi = $nilaiRealisasi;

        return $proposal;
    }
}
