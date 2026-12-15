<?php

namespace App\Support;

use Illuminate\Support\Collection;

/**
 * Data ilustrasi penerima hibah.
 *
 * Sumber data masih berupa placeholder. Struktur baris dibuat menyerupai
 * entitas final agar nantinya mudah diganti dengan query Eloquent tanpa
 * mengubah tampilan dasbor.
 */
class HibahPlaceholder
{
    public const TAHUN_AWAL = 2021;

    /**
     * Lembaga penerima hibah rutin beserta nominal dasar (tahun 2021).
     *
     * @var array<int, array{nama: string, jenis: string, kategori: string, kecamatan: string, dana: int}>
     */
    private const LEMBAGA = [
        ['nama' => 'Masjid Al-Hikmah', 'jenis' => 'Masjid', 'kategori' => 'Tempat Ibadah', 'kecamatan' => 'Kota Kediri', 'dana' => 75000000],
        ['nama' => 'Masjid Baitul Muttaqin', 'jenis' => 'Masjid', 'kategori' => 'Tempat Ibadah', 'kecamatan' => 'Pare', 'dana' => 80000000],
        ['nama' => 'Musholla Nurul Huda', 'jenis' => 'Musholla', 'kategori' => 'Tempat Ibadah', 'kecamatan' => 'Ngasem', 'dana' => 35000000],
        ['nama' => 'Musholla Al-Ikhlas', 'jenis' => 'Musholla', 'kategori' => 'Tempat Ibadah', 'kecamatan' => 'Kras', 'dana' => 30000000],
        ['nama' => 'Gereja GKJW Kediri', 'jenis' => 'Gereja', 'kategori' => 'Tempat Ibadah', 'kecamatan' => 'Kota Kediri', 'dana' => 60000000],
        ['nama' => 'Pura Wirabhuana', 'jenis' => 'Pura', 'kategori' => 'Tempat Ibadah', 'kecamatan' => 'Kota Kediri', 'dana' => 60000000],
        ['nama' => 'Vihara Dharma Bhakti', 'jenis' => 'Vihara', 'kategori' => 'Tempat Ibadah', 'kecamatan' => 'Kota Kediri', 'dana' => 55000000],
        ['nama' => 'BAZNAS Kab. Kediri', 'jenis' => 'Lembaga', 'kategori' => 'Keagamaan & Sosial', 'kecamatan' => 'Kota Kediri', 'dana' => 250000000],
        ['nama' => 'PMI Kab. Kediri', 'jenis' => 'Lembaga', 'kategori' => 'Sosial Kemanusiaan', 'kecamatan' => 'Kota Kediri', 'dana' => 125000000],
        ['nama' => 'Kwarcab Kab. Kediri', 'jenis' => 'Organisasi', 'kategori' => 'Kepemudaan', 'kecamatan' => 'Kota Kediri', 'dana' => 90000000],
        ['nama' => 'KONI Kab. Kediri', 'jenis' => 'Organisasi', 'kategori' => 'Keolahragaan', 'kecamatan' => 'Kota Kediri', 'dana' => 200000000],
        ['nama' => 'NPCI Kab. Kediri', 'jenis' => 'Organisasi', 'kategori' => 'Keolahragaan', 'kecamatan' => 'Kota Kediri', 'dana' => 85000000],
        ['nama' => 'Yayasan Al-Falah', 'jenis' => 'Yayasan', 'kategori' => 'Keagamaan & Sosial', 'kecamatan' => 'Ngadiluwih', 'dana' => 50000000],
        ['nama' => 'Panti Asuhan Muhammadiyah', 'jenis' => 'Panti Asuhan', 'kategori' => 'Sosial Kemanusiaan', 'kecamatan' => 'Wates', 'dana' => 45000000],
    ];

    /**
     * Usulan calon penerima (placeholder modul proposal).
     *
     * @var array<int, array{nama: string, jenis: string, kategori: string, kecamatan: string, dana: int}>
     */
    private const CALON = [
        ['nama' => 'Masjid Al-Hikmah', 'jenis' => 'Masjid', 'kategori' => 'Tempat Ibadah', 'kecamatan' => 'Kota Kediri', 'dana' => 90000000],
        ['nama' => 'Musholla Nurul Huda', 'jenis' => 'Musholla', 'kategori' => 'Tempat Ibadah', 'kecamatan' => 'Ngasem', 'dana' => 40000000],
        ['nama' => 'Gereja GKJW Kediri', 'jenis' => 'Gereja', 'kategori' => 'Tempat Ibadah', 'kecamatan' => 'Kota Kediri', 'dana' => 70000000],
        ['nama' => 'Pura Wirabhuana', 'jenis' => 'Pura', 'kategori' => 'Tempat Ibadah', 'kecamatan' => 'Kota Kediri', 'dana' => 70000000],
        ['nama' => 'BAZNAS Kab. Kediri', 'jenis' => 'Lembaga', 'kategori' => 'Keagamaan & Sosial', 'kecamatan' => 'Kota Kediri', 'dana' => 275000000],
        ['nama' => 'PMI Kab. Kediri', 'jenis' => 'Lembaga', 'kategori' => 'Sosial Kemanusiaan', 'kecamatan' => 'Kota Kediri', 'dana' => 150000000],
        ['nama' => 'Kwarcab Kab. Kediri', 'jenis' => 'Organisasi', 'kategori' => 'Kepemudaan', 'kecamatan' => 'Kota Kediri', 'dana' => 100000000],
        ['nama' => 'KONI Kab. Kediri', 'jenis' => 'Organisasi', 'kategori' => 'Keolahragaan', 'kecamatan' => 'Kota Kediri', 'dana' => 225000000],
        ['nama' => 'NPCI Kab. Kediri', 'jenis' => 'Organisasi', 'kategori' => 'Keolahragaan', 'kecamatan' => 'Kota Kediri', 'dana' => 95000000],
    ];

    private ?Collection $penyaluran = null;

    private ?Collection $calon = null;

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

    public function penyaluran(?int $tahun = null): Collection
    {
        $data = $this->penyaluran ??= $this->buildPenyaluran();

        return $tahun === null
            ? $data
            : $data->where('tahun', $tahun)->values();
    }

    public function calon(?int $tahun = null): Collection
    {
        $data = $this->calon ??= $this->buildCalon();

        return $tahun === null
            ? $data
            : $data->where('tahun', $tahun)->values();
    }

    public function totalPenerima(): int
    {
        return $this->penyaluran()->unique('nama')->count();
    }

    public function totalPenyaluran(): int
    {
        return $this->penyaluran()->count();
    }

    public function totalDana(?int $tahun = null): int
    {
        return (int) $this->penyaluran($tahun)->sum('dana');
    }

    /**
     * @return array<int, int>
     */
    public function danaPerTahun(): array
    {
        return $this->penyaluran()
            ->groupBy('tahun')
            ->sortKeys()
            ->map(fn (Collection $items) => (int) $items->sum('dana'))
            ->all();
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
     * Jumlah proposal dan total RAB per tahun rencana.
     *
     * @return array<int, array{proposal: int, rab: int}>
     */
    public function rencanaDuaTahun(): array
    {
        return $this->calon()
            ->groupBy('tahun')
            ->sortKeys()
            ->map(fn (Collection $items) => [
                'proposal' => $items->count(),
                'rab' => (int) $items->sum('dana'),
            ])
            ->all();
    }

    public function totalCalon(): int
    {
        return $this->calon()->count();
    }

    /**
     * Ringkasan realisasi pencairan pada satu tahun anggaran.
     *
     * @return array{totalDana: int, totalKegiatan: int, tersalurkan: array{kegiatan: int, lembaga: int, dana: int, persen: int}, proses: array{kegiatan: int, lembaga: int, dana: int, persen: int}}
     */
    public function progresPenyaluran(int $tahun): array
    {
        $data = $this->penyaluran($tahun);
        $totalDana = (int) $data->sum('dana');

        $ringkas = function (string $status) use ($data, $totalDana): array {
            $items = $data->where('status', $status);
            $dana = (int) $items->sum('dana');

            return [
                'kegiatan' => $items->count(),
                'lembaga' => $items->unique('nama')->count(),
                'dana' => $dana,
                'persen' => $totalDana > 0 ? (int) round($dana / $totalDana * 100) : 0,
            ];
        };

        return [
            'totalDana' => $totalDana,
            'totalKegiatan' => $data->count(),
            'tersalurkan' => $ringkas('Tersalurkan'),
            'proses' => $ringkas('Proses Pencairan'),
        ];
    }

    /**
     * Jumlah lembaga dan nominal per jenis lembaga.
     *
     * @return array<string, array{jumlah: int, dana: int}>
     */
    public function komposisiJenis(int $tahun): array
    {
        return $this->penyaluran($tahun)
            ->groupBy('jenis')
            ->map(fn (Collection $items) => [
                'jumlah' => $items->count(),
                'dana' => (int) $items->sum('dana'),
            ])
            ->sortByDesc('dana')
            ->all();
    }

    /**
     * Jumlah lembaga dan nominal per kecamatan.
     *
     * @return array<string, array{jumlah: int, dana: int}>
     */
    public function sebaranKecamatan(int $tahun): array
    {
        return $this->penyaluran($tahun)
            ->groupBy('kecamatan')
            ->map(fn (Collection $items) => [
                'jumlah' => $items->count(),
                'dana' => (int) $items->sum('dana'),
            ])
            ->sortByDesc('dana')
            ->all();
    }

    private function buildPenyaluran(): Collection
    {
        $rows = collect();
        $tahunBerjalan = $this->tahunBerjalan();

        foreach ($this->tahunTersedia() as $tahun) {
            $faktor = 1 + (($tahun - self::TAHUN_AWAL) * 0.05);

            foreach (self::LEMBAGA as $index => $lembaga) {
                $selisih = $tahun - $tahunBerjalan;

                $rows->push([
                    ...$lembaga,
                    'tahun' => $tahun,
                    'dana' => $this->bulatkanNominal($lembaga['dana'] * $faktor),
                    'status' => $selisih < 0 || $index % 6 !== 3 ? 'Tersalurkan' : 'Proses Pencairan',
                ]);
            }
        }

        return $rows
            ->sortBy([['tahun', 'asc'], ['nama', 'asc']])
            ->values();
    }

    private function buildCalon(): Collection
    {
        $rows = collect();
        $tahunRencana = $this->tahunRencana();

        foreach ($tahunRencana as $urutan => $tahun) {
            $faktor = 1 + ($urutan * 0.08);

            foreach (self::CALON as $index => $lembaga) {
                $rows->push([
                    ...$lembaga,
                    'tahun' => $tahun,
                    'dana' => $this->bulatkanNominal($lembaga['dana'] * $faktor),
                    'status' => ['Diusulkan', 'Verifikasi', 'Disetujui'][($index + $urutan) % 3],
                ]);
            }
        }

        return $rows
            ->sortBy([['tahun', 'asc'], ['nama', 'asc']])
            ->values();
    }

    private function bulatkanNominal(float $nominal): int
    {
        return (int) (round($nominal / 5_000_000) * 5_000_000);
    }
}
