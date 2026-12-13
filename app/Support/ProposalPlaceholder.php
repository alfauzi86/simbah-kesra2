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
     * @var array<int, array{id: int, nama_lembaga: string, jenis: string, nomor_proposal: string, nomor_skt_ijop: string, tanggal_proposal: string, tanggal_masuk: string, alamat: string, desa: string, kecamatan: string, ketua: string, nomor_hp: string, rekom: string, nama_pengirim: string, nama_penerima: string, nomor_rekening: string, nilai_rab: int, peruntukan: string, progres: string}>
     */
    private const PROPOSAL = [
        [
            'id' => 1,
            'nama_lembaga' => 'Masjid Al-Hikmah',
            'jenis' => 'Masjid',
            'nomor_proposal' => 'PRP-001/KESRA/2026',
            'nomor_skt_ijop' => 'SKT-014/KESRA/2026',
            'tanggal_proposal' => '2026-11-18',
            'tanggal_masuk' => '2026-11-20',
            'alamat' => 'Jl. Ahmad Yani No. 12',
            'desa' => 'Ngasem',
            'kecamatan' => 'Ngasem',
            'ketua' => 'H. Abdul Rohman',
            'nomor_hp' => '0812-3456-7801',
            'rekom' => 'Drs. H. Mulyono, M.M.',
            'nama_pengirim' => 'Ahmad Fauzi',
            'nama_penerima' => 'Rina Kusumawardani',
            'nomor_rekening' => 'Bank Jatim 0012 3456 7801',
            'nilai_rab' => 95000000,
            'peruntukan' => 'Renovasi ruang utama dan tempat wudu',
            'progres' => 'Verifikasi',
        ],
        [
            'id' => 2,
            'nama_lembaga' => 'Musholla Nurul Huda',
            'jenis' => 'Musholla',
            'nomor_proposal' => 'PRP-002/KESRA/2026',
            'nomor_skt_ijop' => 'SKT-021/KESRA/2026',
            'tanggal_proposal' => '2026-11-25',
            'tanggal_masuk' => '2026-11-27',
            'alamat' => 'Jl. KH. Wahid Hasyim No. 8',
            'desa' => 'Ngasem',
            'kecamatan' => 'Ngasem',
            'ketua' => 'Hj. Siti Aminah',
            'nomor_hp' => '0813-5678-9023',
            'rekom' => 'Hj. Nur Aisyah, S.Pd.',
            'nama_pengirim' => 'Muhammad Yusuf',
            'nama_penerima' => 'Rina Kusumawardani',
            'nomor_rekening' => 'Bank Jatim 0012 3456 7802',
            'nilai_rab' => 45000000,
            'peruntukan' => 'Pembangunan menara dan sound system',
            'progres' => 'Berkas Masuk',
        ],
        [
            'id' => 3,
            'nama_lembaga' => 'Gereja GKJW Kediri',
            'jenis' => 'Gereja',
            'nomor_proposal' => 'PRP-003/KESRA/2026',
            'nomor_skt_ijop' => 'SKT-007/KESRA/2025',
            'tanggal_proposal' => '2026-10-06',
            'tanggal_masuk' => '2026-10-08',
            'alamat' => 'Jl. Diponegoro No. 5',
            'desa' => 'Dawung',
            'kecamatan' => 'Kota',
            'ketua' => 'Pdt. Daniel Santoso',
            'nomor_hp' => '0815-2345-6789',
            'rekom' => 'Pdt. Yohanes Widodo',
            'nama_pengirim' => 'Yohanes Prasetyo',
            'nama_penerima' => 'Bagus Setiawan',
            'nomor_rekening' => 'Bank Jatim 0012 3456 7803',
            'nilai_rab' => 70000000,
            'peruntukan' => 'Perbaikan atap dan pengecatan',
            'progres' => 'Survey Lokasi',
        ],
        [
            'id' => 4,
            'nama_lembaga' => 'Pura Wirabhuana',
            'jenis' => 'Pura',
            'nomor_proposal' => 'PRP-004/KESRA/2026',
            'nomor_skt_ijop' => 'SKT-003/KESRA/2025',
            'tanggal_proposal' => '2026-08-11',
            'tanggal_masuk' => '2026-08-13',
            'alamat' => 'Jl. Bromo No. 17',
            'desa' => 'Wates',
            'kecamatan' => 'Wates',
            'ketua' => 'I Wayan Sutrisna',
            'nomor_hp' => '0818-3456-7012',
            'rekom' => 'I Nyoman Ariawan',
            'nama_pengirim' => 'Made Surya',
            'nama_penerima' => 'Bagus Setiawan',
            'nomor_rekening' => 'Bank Jatim 0012 3456 7804',
            'nilai_rab' => 70000000,
            'peruntukan' => 'Renovasi aula serbaguna',
            'progres' => 'Disetujui',
        ],
        [
            'id' => 5,
            'nama_lembaga' => 'Vihara Dharma Bhakti',
            'jenis' => 'Vihara',
            'nomor_proposal' => 'PRP-005/KESRA/2026',
            'nomor_skt_ijop' => 'SKT-002/KESRA/2024',
            'tanggal_proposal' => '2026-09-15',
            'tanggal_masuk' => '2026-09-17',
            'alamat' => 'Jl. Supriyadi No. 4',
            'desa' => 'Dawung',
            'kecamatan' => 'Kota',
            'ketua' => 'Hartono Wijaya',
            'nomor_hp' => '0812-9876-5432',
            'rekom' => 'Ir. Budi Santoso',
            'nama_pengirim' => 'Liem Susanto',
            'nama_penerima' => 'Rina Kusumawardani',
            'nomor_rekening' => 'Bank Jatim 0012 3456 7805',
            'nilai_rab' => 65000000,
            'peruntukan' => 'Renovasi ruang ibadah',
            'progres' => 'Verifikasi',
        ],
        [
            'id' => 6,
            'nama_lembaga' => 'BAZNAS Kab. Kediri',
            'jenis' => 'Lembaga',
            'nomor_proposal' => 'PRP-006/KESRA/2026',
            'nomor_skt_ijop' => 'IJOP-001/2023',
            'tanggal_proposal' => '2026-07-02',
            'tanggal_masuk' => '2026-07-04',
            'alamat' => 'Jl. PK Bangsa No. 10',
            'desa' => 'Dawung',
            'kecamatan' => 'Kota',
            'ketua' => 'KH. M. Ridwan',
            'nomor_hp' => '0811-2233-4455',
            'rekom' => 'KH. Ahmad Syarifuddin',
            'nama_pengirim' => 'Imam Nawawi',
            'nama_penerima' => 'Bagus Setiawan',
            'nomor_rekening' => 'Bank Jatim 0012 3456 7806',
            'nilai_rab' => 300000000,
            'peruntukan' => 'Pengadaan kendaraan operasional',
            'progres' => 'Disetujui',
        ],
        [
            'id' => 7,
            'nama_lembaga' => 'PMI Kab. Kediri',
            'jenis' => 'Lembaga',
            'nomor_proposal' => 'PRP-007/KESRA/2026',
            'nomor_skt_ijop' => 'IJOP-004/2022',
            'tanggal_proposal' => '2026-06-09',
            'tanggal_masuk' => '2026-06-11',
            'alamat' => 'Jl. Raya Pare No. 45',
            'desa' => 'Pare',
            'kecamatan' => 'Pare',
            'ketua' => 'dr. Endang Prasetyo',
            'nomor_hp' => '0813-2233-4411',
            'rekom' => 'dr. Sri Handayani',
            'nama_pengirim' => 'Siti Rahmawati',
            'nama_penerima' => 'Rina Kusumawardani',
            'nomor_rekening' => 'Bank Jatim 0012 3456 7807',
            'nilai_rab' => 150000000,
            'peruntukan' => 'Pengadaan peralatan kesehatan',
            'progres' => 'Survey Lokasi',
        ],
        [
            'id' => 8,
            'nama_lembaga' => 'Kwarcab Kab. Kediri',
            'jenis' => 'Organisasi',
            'nomor_proposal' => 'PRP-008/KESRA/2026',
            'nomor_skt_ijop' => 'IJOP-006/2022',
            'tanggal_proposal' => '2026-05-12',
            'tanggal_masuk' => '2026-05-14',
            'alamat' => 'Jl. Raya Ngadiluwih No. 9',
            'desa' => 'Ngadiluwih',
            'kecamatan' => 'Ngadiluwih',
            'ketua' => 'H. Agus Salim',
            'nomor_hp' => '0812-3344-5566',
            'rekom' => 'H. Suryo Baskoro',
            'nama_pengirim' => 'Dedi Kurniawan',
            'nama_penerima' => 'Bagus Setiawan',
            'nomor_rekening' => 'Bank Jatim 0012 3456 7808',
            'nilai_rab' => 100000000,
            'peruntukan' => 'Pembinaan kegiatan kepramukaan',
            'progres' => 'Disetujui',
        ],
        [
            'id' => 9,
            'nama_lembaga' => 'KONI Kab. Kediri',
            'jenis' => 'Organisasi',
            'nomor_proposal' => 'PRP-009/KESRA/2026',
            'nomor_skt_ijop' => 'IJOP-002/2021',
            'tanggal_proposal' => '2026-04-07',
            'tanggal_masuk' => '2026-04-09',
            'alamat' => 'Jl. Raya Kandat No. 7',
            'desa' => 'Kandat',
            'kecamatan' => 'Kandat',
            'ketua' => 'Drs. Bambang Suryanto',
            'nomor_hp' => '0811-9988-7766',
            'rekom' => 'Drs. H. Sugeng Riyadi',
            'nama_pengirim' => 'Arif Hidayat',
            'nama_penerima' => 'Rina Kusumawardani',
            'nomor_rekening' => 'Bank Jatim 0012 3456 7809',
            'nilai_rab' => 225000000,
            'peruntukan' => 'Pengadaan alat olahraga prestasi',
            'progres' => 'Verifikasi',
        ],
        [
            'id' => 10,
            'nama_lembaga' => 'NPCI Kab. Kediri',
            'jenis' => 'Organisasi',
            'nomor_proposal' => 'PRP-010/KESRA/2026',
            'nomor_skt_ijop' => 'IJOP-008/2023',
            'tanggal_proposal' => '2026-03-10',
            'tanggal_masuk' => '2026-03-12',
            'alamat' => 'Jl. Raya Badas No. 2',
            'desa' => 'Badas',
            'kecamatan' => 'Badas',
            'ketua' => 'Hj. Nurul Hidayah',
            'nomor_hp' => '0813-7788-9900',
            'rekom' => 'H. Slamet Riyadi',
            'nama_pengirim' => 'Fajar Ramadhan',
            'nama_penerima' => 'Bagus Setiawan',
            'nomor_rekening' => 'Bank Jatim 0012 3456 7810',
            'nilai_rab' => 95000000,
            'peruntukan' => 'Pembinaan atlet difabel',
            'progres' => 'Survey Lokasi',
        ],
        [
            'id' => 11,
            'nama_lembaga' => 'Yayasan Al-Falah',
            'jenis' => 'Yayasan',
            'nomor_proposal' => 'PRP-011/KESRA/2026',
            'nomor_skt_ijop' => 'IJOP-012/2024',
            'tanggal_proposal' => '2026-02-17',
            'tanggal_masuk' => '2026-02-19',
            'alamat' => 'Jl. Raya Kras No. 21',
            'desa' => 'Kras',
            'kecamatan' => 'Kras',
            'ketua' => 'Edi Susanto',
            'nomor_hp' => '0812-4455-6677',
            'rekom' => 'KH. Abdul Ghofur',
            'nama_pengirim' => 'Rizal Maulana',
            'nama_penerima' => 'Rina Kusumawardani',
            'nomor_rekening' => 'Bank Jatim 0012 3456 7811',
            'nilai_rab' => 55000000,
            'peruntukan' => 'Renovasi asrama dan dapur',
            'progres' => 'Berkas Masuk',
        ],
        [
            'id' => 12,
            'nama_lembaga' => 'Panti Asuhan Muhammadiyah',
            'jenis' => 'Panti Asuhan',
            'nomor_proposal' => 'PRP-012/KESRA/2026',
            'nomor_skt_ijop' => 'IJOP-015/2023',
            'tanggal_proposal' => '2026-01-13',
            'tanggal_masuk' => '2026-01-15',
            'alamat' => 'Jl. Raya Wates No. 33',
            'desa' => 'Wates',
            'kecamatan' => 'Wates',
            'ketua' => 'Sri Wahyuni',
            'nomor_hp' => '0815-6677-8899',
            'rekom' => "Drs. H. Imam Syafi'i",
            'nama_pengirim' => 'Nur Kholis',
            'nama_penerima' => 'Bagus Setiawan',
            'nomor_rekening' => 'Bank Jatim 0012 3456 7812',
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
     * Ambil satu proposal berdasarkan ID.
     */
    public function temukan(int $id): ?array
    {
        return $this->semua()->firstWhere('id', $id);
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
                    $proposal['nomor_proposal'],
                    $proposal['nomor_skt_ijop'],
                    $proposal['alamat'],
                    $proposal['desa'],
                    $proposal['kecamatan'],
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
