<?php

namespace App\Support;

use Illuminate\Support\Collection;

/**
 * Data ilustrasi proposal hibah yang masuk.
 *
 * Struktur baris dibuat menyerupai entitas final agar nantinya mudah
 * diganti dengan query Eloquent tanpa mengubah tampilan halaman.
 */
class ProposalPlaceholder
{
    /**
     * Tahapan progres beserta persentasenya.
     *
     * @var array<string, int>
     */
    public const PROGRES = [
        'Berkas Masuk' => 25,
        'Verifikasi' => 50,
        'Survey Lokasi' => 75,
        'Disetujui' => 100,
    ];

    /**
     * @var array<int, array{id: int, nama_lembaga: string, jenis: string, nomor_skt_ijop: string, alamat: string, ketua: string, nilai_rab: int, peruntukan: string, progres: string}>
     */
    private const PROPOSAL = [
        [
            'id' => 1,
            'nama_lembaga' => 'Masjid Al-Hikmah',
            'jenis' => 'Masjid',
            'nomor_skt_ijop' => 'SKT-014/KESRA/2026',
            'alamat' => 'Jl. Ahmad Yani No. 12, Mojoroto, Kec. Mojoroto',
            'ketua' => 'H. Abdul Rohman',
            'nilai_rab' => 95000000,
            'peruntukan' => 'Renovasi ruang utama dan tempat wudu',
            'progres' => 'Verifikasi',
        ],
        [
            'id' => 2,
            'nama_lembaga' => 'Musholla Nurul Huda',
            'jenis' => 'Musholla',
            'nomor_skt_ijop' => 'SKT-021/KESRA/2026',
            'alamat' => 'Jl. KH. Wahid Hasyim No. 8, Ngasem, Kec. Ngasem',
            'ketua' => 'Hj. Siti Aminah',
            'nilai_rab' => 45000000,
            'peruntukan' => 'Pembangunan menara dan sound system',
            'progres' => 'Berkas Masuk',
        ],
        [
            'id' => 3,
            'nama_lembaga' => 'Gereja GKJW Kediri',
            'jenis' => 'Gereja',
            'nomor_skt_ijop' => 'SKT-007/KESRA/2025',
            'alamat' => 'Jl. Diponegoro No. 5, Kota, Kec. Kota',
            'ketua' => 'Pdt. Daniel Santoso',
            'nilai_rab' => 70000000,
            'peruntukan' => 'Perbaikan atap dan pengecatan',
            'progres' => 'Survey Lokasi',
        ],
        [
            'id' => 4,
            'nama_lembaga' => 'Pura Wirabhuana',
            'jenis' => 'Pura',
            'nomor_skt_ijop' => 'SKT-003/KESRA/2025',
            'alamat' => 'Jl. Bromo No. 17, Wates, Kec. Wates',
            'ketua' => 'I Wayan Sutrisna',
            'nilai_rab' => 70000000,
            'peruntukan' => 'Renovasi aula serbaguna',
            'progres' => 'Disetujui',
        ],
        [
            'id' => 5,
            'nama_lembaga' => 'Vihara Dharma Bhakti',
            'jenis' => 'Vihara',
            'nomor_skt_ijop' => 'SKT-002/KESRA/2024',
            'alamat' => 'Jl. Supriyadi No. 4, Kota, Kec. Kota',
            'ketua' => 'Hartono Wijaya',
            'nilai_rab' => 65000000,
            'peruntukan' => 'Renovasi ruang ibadah',
            'progres' => 'Verifikasi',
        ],
        [
            'id' => 6,
            'nama_lembaga' => 'BAZNAS Kab. Kediri',
            'jenis' => 'Lembaga',
            'nomor_skt_ijop' => 'IJOP-001/2023',
            'alamat' => 'Jl. PK Bangsa No. 10, Kota, Kec. Kota',
            'ketua' => 'KH. M. Ridwan',
            'nilai_rab' => 300000000,
            'peruntukan' => 'Pengadaan kendaraan operasional',
            'progres' => 'Disetujui',
        ],
        [
            'id' => 7,
            'nama_lembaga' => 'PMI Kab. Kediri',
            'jenis' => 'Lembaga',
            'nomor_skt_ijop' => 'IJOP-004/2022',
            'alamat' => 'Jl. Raya Pare No. 45, Pare, Kec. Pare',
            'ketua' => 'dr. Endang Prasetyo',
            'nilai_rab' => 150000000,
            'peruntukan' => 'Pengadaan peralatan kesehatan',
            'progres' => 'Survey Lokasi',
        ],
        [
            'id' => 8,
            'nama_lembaga' => 'Kwarcab Kab. Kediri',
            'jenis' => 'Organisasi',
            'nomor_skt_ijop' => 'IJOP-006/2022',
            'alamat' => 'Jl. Raya Ngadiluwih No. 9, Ngadiluwih, Kec. Ngadiluwih',
            'ketua' => 'H. Agus Salim',
            'nilai_rab' => 100000000,
            'peruntukan' => 'Pembinaan kegiatan kepramukaan',
            'progres' => 'Disetujui',
        ],
        [
            'id' => 9,
            'nama_lembaga' => 'KONI Kab. Kediri',
            'jenis' => 'Organisasi',
            'nomor_skt_ijop' => 'IJOP-002/2021',
            'alamat' => 'Jl. Raya Kandat No. 7, Kandat, Kec. Kandat',
            'ketua' => 'Drs. Bambang Suryanto',
            'nilai_rab' => 225000000,
            'peruntukan' => 'Pengadaan alat olahraga prestasi',
            'progres' => 'Verifikasi',
        ],
        [
            'id' => 10,
            'nama_lembaga' => 'NPCI Kab. Kediri',
            'jenis' => 'Organisasi',
            'nomor_skt_ijop' => 'IJOP-008/2023',
            'alamat' => 'Jl. Raya Badas No. 2, Badas, Kec. Badas',
            'ketua' => 'Hj. Nurul Hidayah',
            'nilai_rab' => 95000000,
            'peruntukan' => 'Pembinaan atlet difabel',
            'progres' => 'Survey Lokasi',
        ],
        [
            'id' => 11,
            'nama_lembaga' => 'Yayasan Al-Falah',
            'jenis' => 'Yayasan',
            'nomor_skt_ijop' => 'IJOP-012/2024',
            'alamat' => 'Jl. Raya Kras No. 21, Kras, Kec. Kras',
            'ketua' => 'Edi Susanto',
            'nilai_rab' => 55000000,
            'peruntukan' => 'Renovasi asrama dan dapur',
            'progres' => 'Berkas Masuk',
        ],
        [
            'id' => 12,
            'nama_lembaga' => 'Panti Asuhan Muhammadiyah',
            'jenis' => 'Panti Asuhan',
            'nomor_skt_ijop' => 'IJOP-015/2023',
            'alamat' => 'Jl. Raya Wates No. 33, Wates, Kec. Wates',
            'ketua' => 'Sri Wahyuni',
            'nilai_rab' => 50000000,
            'peruntukan' => 'Pengadaan tempat tidur dan perlengkapan',
            'progres' => 'Disetujui',
        ],
    ];

    public function semua(): Collection
    {
        return collect(self::PROPOSAL)->map(fn (array $proposal): array => [
            ...$proposal,
            'persen' => self::PROGRES[$proposal['progres']] ?? 0,
        ]);
    }

    /**
     * Cari proposal berdasarkan kata kunci.
     *
     * Pencarian tidak peka huruf besar/kecil. Beberapa kata dipisahkan spasi
     * dan semuanya harus ditemukan (logika AND) pada gabungan field teks.
     */
    public function cari(string $kataKunci): Collection
    {
        $istilah = preg_split('/\s+/u', mb_strtolower(trim($kataKunci)), -1, PREG_SPLIT_NO_EMPTY) ?: [];

        if ($istilah === []) {
            return $this->semua();
        }

        return $this->semua()
            ->filter(function (array $proposal) use ($istilah): bool {
                $teks = mb_strtolower(implode(' ', [
                    $proposal['nama_lembaga'],
                    $proposal['jenis'],
                    $proposal['nomor_skt_ijop'],
                    $proposal['alamat'],
                    $proposal['ketua'],
                    $proposal['peruntukan'],
                    $proposal['progres'],
                ]));

                foreach ($istilah as $kata) {
                    if (! str_contains($teks, $kata)) {
                        return false;
                    }
                }

                return true;
            })
            ->values();
    }

    public function total(): int
    {
        return count(self::PROPOSAL);
    }

    public function totalRab(): int
    {
        return (int) collect(self::PROPOSAL)->sum('nilai_rab');
    }
}
