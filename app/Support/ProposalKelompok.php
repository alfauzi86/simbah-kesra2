<?php

namespace App\Support;

use App\Models\Proposal;
use Illuminate\Support\Collection;

/**
 * Mengelompokkan proposal untuk halaman data proposal.
 *
 * Aturan kelompok:
 * - Baru: proposal tahun berjalan atau sebelumnya yang belum ditindaklanjuti.
 * - Realisasi: proposal 2021 sampai tahun berjalan yang sudah ditindaklanjuti.
 * - Mendatang: proposal untuk dua tahun setelah tahun berjalan.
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
        'baru' => [
            'judul' => 'Proposal Baru',
            'deskripsi' => 'Proposal yang baru diinput dan belum mendapatkan tindak lanjut.',
        ],
        'realisasi' => [
            'judul' => 'Realisasi 2021–Sekarang',
            'deskripsi' => 'Proposal yang sudah direalisasikan; tahun berjalan menampilkan proposal yang sudah ditindaklanjuti.',
        ],
        'mendatang' => [
            'judul' => 'Rencana 2 Tahun Mendatang',
            'deskripsi' => 'Usulan proposal untuk dua tahun mendatang.',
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

    /**
     * @return array<int, int>
     */
    public function tahunMendatang(): array
    {
        return [$this->tahunBerjalan() + 1, $this->tahunBerjalan() + 2];
    }

    /**
     * @param  Collection<int, Proposal>  $proposals
     * @return array{baru: Collection<int, Proposal>, realisasi: Collection<int, Proposal>, mendatang: Collection<int, Proposal>}
     */
    public function bagi(Collection $proposals): array
    {
        return [
            'baru' => $this->baru($proposals),
            'realisasi' => $this->realisasi($proposals),
            'mendatang' => $this->mendatang($proposals),
        ];
    }

    /**
     * @param  Collection<int, Proposal>  $proposals
     * @return Collection<int, Proposal>
     */
    public function baru(Collection $proposals): Collection
    {
        return $proposals
            ->filter(fn (Proposal $proposal): bool => $proposal->tanggal_proposal->year <= $this->tahunBerjalan()
                && $proposal->progres === 'Berkas Masuk')
            ->values();
    }

    /**
     * @param  Collection<int, Proposal>  $proposals
     * @return Collection<int, Proposal>
     */
    public function realisasi(Collection $proposals): Collection
    {
        return $proposals
            ->filter(fn (Proposal $proposal): bool => $proposal->tanggal_proposal->year >= self::TAHUN_AWAL
                && $proposal->tanggal_proposal->year <= $this->tahunBerjalan()
                && $proposal->progres !== 'Berkas Masuk')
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
                $proposal->tanggal_proposal->year,
                $this->tahunMendatang(),
                true,
            ))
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
            fn (Proposal $proposal): int => $proposal->tanggal_proposal->year,
        );

        return $menurun ? $perTahun->sortKeysDesc() : $perTahun->sortKeys();
    }
}
