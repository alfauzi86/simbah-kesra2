<?php

namespace App\Support;

use App\Models\Proposal;
use Illuminate\Support\Collection;

/**
 * Mengelompokkan proposal untuk halaman data proposal.
 *
 * Aturan kelompok:
 * - Masuk: proposal sampai tahun berjalan yang belum mencapai tahap Diusulkan.
 * - Progres: proposal tahun berjalan yang sudah mencapai tahap Diusulkan.
 * - Mendatang: proposal untuk dua tahun setelah tahun berjalan.
 * - Realisasi: proposal 2021 sampai sebelum tahun berjalan yang sudah mencapai tahap Diusulkan.
 */
class ProposalKelompok
{
    public const TAHUN_AWAL = 2021;

    /**
     * Label dan deskripsi setiap kelompok.
     *
     * @var array<string, array{judul: string, deskripsi: string}>
     */
    public const KELOMPOK = [
        'masuk' => [
            'judul' => 'Proposal Masuk',
            'deskripsi' => 'Proposal yang baru diterima dan belum mendapatkan tindak lanjut.',
        ],
        'progres' => [
            'judul' => 'Progres Tahun Ini',
            'deskripsi' => 'Proposal tahun berjalan yang sedang diproses hingga tahap realisasi.',
        ],
        'mendatang' => [
            'judul' => 'Rencana 2 Tahun Mendatang',
            'deskripsi' => 'Usulan proposal untuk dua tahun mendatang.',
        ],
        'realisasi' => [
            'judul' => 'Realisasi',
            'deskripsi' => 'Proposal yang sudah direalisasikan pada rentang tahun tersebut.',
        ],
    ];

    public function __construct(private readonly ?int $tahunBerjalan = null)
    {
        //
    }

    public function tahunBerjalan(): int
    {
        return $this->tahunBerjalan ?? (int) now()->year;
    }

    public function tahunAwal(): int
    {
        return self::TAHUN_AWAL;
    }

    public function tahunAkhirRealisasi(): int
    {
        return $this->tahunBerjalan() - 1;
    }

    /**
     * @return array<int, int>
     */
    public function tahunMendatang(): array
    {
        return [$this->tahunBerjalan() + 1, $this->tahunBerjalan() + 2];
    }

    /**
     * Judul kelompok yang mengikuti tahun berjalan.
     */
    public function judul(string $kategori): string
    {
        if ($kategori === 'realisasi') {
            return 'Realisasi '.$this->tahunAwal().'–'.$this->tahunAkhirRealisasi();
        }

        return self::KELOMPOK[$kategori]['judul'] ?? '';
    }

    /**
     * @param  Collection<int, Proposal>  $proposals
     * @return array{masuk: Collection<int, Proposal>, progres: Collection<int, Proposal>, mendatang: Collection<int, Proposal>, realisasi: Collection<int, Proposal>}
     */
    public function bagi(Collection $proposals): array
    {
        return [
            'masuk' => $this->masuk($proposals),
            'progres' => $this->progres($proposals),
            'mendatang' => $this->mendatang($proposals),
            'realisasi' => $this->realisasi($proposals),
        ];
    }

    /**
     * @param  Collection<int, Proposal>  $proposals
     * @return Collection<int, Proposal>
     */
    public function masuk(Collection $proposals): Collection
    {
        return $proposals
            ->filter(fn (Proposal $proposal): bool => $proposal->tahunProposal() <= $this->tahunBerjalan()
                && ! $proposal->sudahDiusulkan())
            ->values();
    }

    /**
     * @param  Collection<int, Proposal>  $proposals
     * @return Collection<int, Proposal>
     */
    public function progres(Collection $proposals): Collection
    {
        return $proposals
            ->filter(fn (Proposal $proposal): bool => $proposal->tahunProposal() === $this->tahunBerjalan()
                && $proposal->sudahDiusulkan())
            ->values();
    }

    /**
     * @param  Collection<int, Proposal>  $proposals
     * @return Collection<int, Proposal>
     */
    public function mendatang(Collection $proposals): Collection
    {
        return $proposals
            ->filter(fn (Proposal $proposal): bool => in_array(
                $proposal->tahunProposal(),
                $this->tahunMendatang(),
                true,
            ))
            ->values();
    }

    /**
     * @param  Collection<int, Proposal>  $proposals
     * @return Collection<int, Proposal>
     */
    public function realisasi(Collection $proposals): Collection
    {
        return $proposals
            ->filter(fn (Proposal $proposal): bool => $proposal->tahunProposal() >= self::TAHUN_AWAL
                && $proposal->tahunProposal() < $this->tahunBerjalan()
                && $proposal->sudahDiusulkan())
            ->values();
    }

    /**
     * Kelompokkan proposal berdasarkan tahun proposal.
     *
     * @param  Collection<int, Proposal>  $proposals
     * @return Collection<int, Collection<int, Proposal>>
     */
    public function perTahun(Collection $proposals, bool $menurun = true): Collection
    {
        $perTahun = $proposals->groupBy(
            fn (Proposal $proposal): int => $proposal->tahunProposal(),
        );

        return $menurun ? $perTahun->sortKeysDesc() : $perTahun->sortKeys();
    }

    /**
     * Persentase realisasi berbobot nilai hibah dari sekumpulan proposal.
     *
     * Nilai realisasi efektif (nilai hibah, atau RAB bila belum diisi) dikali
     * persentase progres tiap proposal, lalu dibagi total nilai hibah (pagu).
     *
     * @param  Collection<int, Proposal>  $proposals
     */
    public function persentaseRealisasi(Collection $proposals): int
    {
        $pagu = (int) $proposals->sum(
            fn (Proposal $proposal): int => $proposal->nilaiRealisasiEfektif(),
        );

        if ($pagu <= 0) {
            return 0;
        }

        $realisasi = (float) $proposals->sum(
            fn (Proposal $proposal): float => $proposal->nilaiRealisasiEfektif() * $proposal->persen / 100,
        );

        return (int) max(0, min(100, (int) round($realisasi / $pagu * 100)));
    }
}
