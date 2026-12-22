<?php

namespace App\Support;

use App\Models\Proposal;
use Illuminate\Support\Collection;

/**
 * Ringkasan data proposal untuk dasbor hibah.
 *
 * Menghitung metrik dasbor langsung dari data proposal:
 * - penyaluran: proposal tahun 2021 sampai tahun berjalan;
 * - calon: proposal untuk dua tahun mendatang.
 */
class RingkasanProposal
{
    public const TAHUN_AWAL = ProposalKelompok::TAHUN_AWAL;

    /**
     * @param  Collection<int, Proposal>  $proposals
     */
    public function __construct(private readonly Collection $proposals)
    {
        //
    }

    public function tahunBerjalan(): int
    {
        return (int) now()->year;
    }

    /**
     * @return array<int, int>
     */
    public function tahunTersedia(): array
    {
        return range(self::TAHUN_AWAL, $this->tahunBerjalan());
    }

    /**
     * Dua tahun anggaran yang sedang direncanakan.
     *
     * @return array<int, int>
     */
    public function tahunRencana(): array
    {
        return [$this->tahunBerjalan() + 1, $this->tahunBerjalan() + 2];
    }

    /**
     * Proposal yang sudah masuk rentang penyaluran (2021 s.d. tahun berjalan).
     *
     * @return Collection<int, Proposal>
     */
    public function penyaluran(?int $tahun = null): Collection
    {
        $data = $this->proposals
            ->filter(function (Proposal $proposal): bool {
                $tahunProposal = $proposal->tahunProposal();

                return $tahunProposal >= self::TAHUN_AWAL
                    && $tahunProposal <= $this->tahunBerjalan();
            })
            ->values();

        if ($tahun === null) {
            return $data;
        }

        return $data
            ->filter(fn (Proposal $proposal): bool => $proposal->tahunProposal() === $tahun)
            ->values();
    }

    /**
     * Proposal untuk dua tahun mendatang.
     *
     * @return Collection<int, Proposal>
     */
    public function calon(?int $tahun = null): Collection
    {
        $tahunRencana = $this->tahunRencana();

        $data = $this->proposals
            ->filter(fn (Proposal $proposal): bool => in_array(
                $proposal->tahunProposal(),
                $tahunRencana,
                true,
            ))
            ->values();

        if ($tahun === null) {
            return $data;
        }

        return $data
            ->filter(fn (Proposal $proposal): bool => $proposal->tahunProposal() === $tahun)
            ->values();
    }

    public function totalPenerima(): int
    {
        return $this->penyaluran()->unique('nomor_skt_ijop')->count();
    }

    public function totalPenyaluran(): int
    {
        return $this->penyaluran()->count();
    }

    public function totalDana(?int $tahun = null): int
    {
        return (int) $this->penyaluran($tahun)->sum(
            fn (Proposal $proposal): int => $proposal->nilaiRealisasiEfektif(),
        );
    }

    /**
     * Total nilai realisasi proposal per tahun anggaran.
     *
     * @return array<int, int>
     */
    public function danaPerTahun(): array
    {
        $perTahun = $this->penyaluran()
            ->groupBy(fn (Proposal $proposal): int => $proposal->tahunProposal())
            ->map(fn (Collection $items): int => (int) $items->sum(
                fn (Proposal $proposal): int => $proposal->nilaiRealisasiEfektif(),
            ));

        return collect($this->tahunTersedia())
            ->mapWithKeys(fn (int $tahun): array => [
                $tahun => (int) ($perTahun->get($tahun) ?? 0),
            ])
            ->all();
    }

    /**
     * Jumlah proposal dan total RAB per tahun rencana.
     *
     * @return array<int, array{proposal: int, rab: int}>
     */
    public function rencanaDuaTahun(): array
    {
        $calon = $this->calon();

        return collect($this->tahunRencana())
            ->mapWithKeys(function (int $tahun) use ($calon): array {
                $items = $calon
                    ->filter(fn (Proposal $proposal): bool => $proposal->tahunProposal() === $tahun)
                    ->values();

                return [
                    $tahun => [
                        'proposal' => $items->count(),
                        'rab' => (int) $items->sum('nilai_rab'),
                    ],
                ];
            })
            ->all();
    }

    public function totalCalon(): int
    {
        return $this->calon()->count();
    }

    /**
     * Ringkasan progres proposal pada satu tahun anggaran.
     *
     * Proposal berstatus Realisasi dianggap tersalurkan, sedangkan status
     * lainnya masih dalam proses pencairan.
     *
     * @return array{totalDana: int, totalKegiatan: int, tersalurkan: array{kegiatan: int, lembaga: int, dana: int, persen: int}, proses: array{kegiatan: int, lembaga: int, dana: int, persen: int}}
     */
    public function progresPenyaluran(int $tahun): array
    {
        $data = $this->penyaluran($tahun);
        $totalDana = (int) $data->sum(
            fn (Proposal $proposal): int => $proposal->nilaiRealisasiEfektif(),
        );

        $ringkas = function (bool $disetujui) use ($data, $totalDana): array {
            $items = $data->filter(
                fn (Proposal $proposal): bool => ($proposal->progres === 'Realisasi') === $disetujui,
            );
            $dana = (int) $items->sum(
                fn (Proposal $proposal): int => $proposal->nilaiRealisasiEfektif(),
            );

            return [
                'kegiatan' => $items->count(),
                'lembaga' => $items->unique('nomor_skt_ijop')->count(),
                'dana' => $dana,
                'persen' => $totalDana > 0 ? (int) round($dana / $totalDana * 100) : 0,
            ];
        };

        return [
            'totalDana' => $totalDana,
            'totalKegiatan' => $data->count(),
            'tersalurkan' => $ringkas(true),
            'proses' => $ringkas(false),
        ];
    }

    /**
     * Jumlah proposal dan nominal per jenis lembaga pada tahun tertentu.
     *
     * @return array<string, array{jumlah: int, dana: int}>
     */
    public function komposisiJenis(int $tahun): array
    {
        return $this->penyaluran($tahun)
            ->groupBy(fn (Proposal $proposal): string => (string) $proposal->jenis)
            ->map(fn (Collection $items): array => [
                'jumlah' => $items->count(),
                'dana' => (int) $items->sum(
                    fn (Proposal $proposal): int => $proposal->nilaiRealisasiEfektif(),
                ),
            ])
            ->sortByDesc('dana')
            ->all();
    }

    /**
     * Jumlah proposal dan nominal per kecamatan pada tahun tertentu.
     *
     * @return array<string, array{jumlah: int, dana: int}>
     */
    public function sebaranKecamatan(int $tahun): array
    {
        return $this->penyaluran($tahun)
            ->groupBy(fn (Proposal $proposal): string => (string) $proposal->kecamatan)
            ->map(fn (Collection $items): array => [
                'jumlah' => $items->count(),
                'dana' => (int) $items->sum(
                    fn (Proposal $proposal): int => $proposal->nilaiRealisasiEfektif(),
                ),
            ])
            ->sortByDesc('dana')
            ->all();
    }
}
