<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

#[Fillable([
    'nomor_skt_ijop',
    'slug',
    'nomor_proposal',
    'tanggal_proposal',
    'tanggal_masuk',
    'rekomendasi',
    'nama_lembaga',
    'ketua',
    'nomor_hp',
    'alamat',
    'kecamatan',
    'desa',
    'nilai_rab',
    'peruntukan',
    'pengirim',
    'penerima',
    'nomor_rekening_bank_jatim',
    'jenis',
    'progres',
])]
class Proposal extends Model
{
    /**
     * Tahapan progres beserta persentasenya.
     *
     * @var array<string, int>
     */
    public const PROGRES = [
        'Berkas Masuk' => 10,
        'Verifikasi Berkas' => 25,
        'Survey Lokasi' => 40,
        'Diusulkan' => 55,
        'NPHD' => 70,
        'SPP' => 85,
        'Realisasi' => 100,
    ];

    /**
     * Pilihan jenis lembaga pemohon hibah.
     *
     * @var array<int, string>
     */
    public const JENIS_LEMBAGA = [
        'Badan/Lembaga',
        'Masjid',
        'Musholla',
        'Gereja',
        'Pura',
        'Ponpes',
        'LPQ',
        'Vihara',
    ];

    /**
     * Nomor SKT/IJOP dipakai sebagai primary key bertipe string.
     *
     * @var string
     */
    protected $primaryKey = 'nomor_skt_ijop';

    /**
     * Primary key bukan angka yang bertambah otomatis.
     *
     * @var bool
     */
    public $incrementing = false;

    /**
     * Tipe primary key.
     *
     * @var string
     */
    protected $keyType = 'string';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'nilai_rab' => 'integer',
            'tanggal_proposal' => 'date',
            'tanggal_masuk' => 'date',
        ];
    }

    /**
     * Rapikan nomor dan buat slug setiap kali data disimpan.
     */
    protected static function booted(): void
    {
        static::saving(function (Proposal $proposal): void {
            $proposal->nomor_skt_ijop = static::normalisasiNomor($proposal->nomor_skt_ijop);

            if (blank($proposal->slug) || $proposal->isDirty('nomor_skt_ijop')) {
                $proposal->slug = static::buatSlug($proposal->nomor_skt_ijop);
            }
        });
    }

    /**
     * Normalisasi nomor SKT/IJOP agar pengecekan duplikat konsisten.
     */
    public static function normalisasiNomor(string $nomor): string
    {
        return mb_strtoupper(preg_replace('/\s+/u', ' ', trim($nomor)) ?? '');
    }

    /**
     * Slug URL yang aman dan tetap unik untuk setiap nomor SKT/IJOP.
     */
    public static function buatSlug(string $nomor): string
    {
        $dasar = Str::slug($nomor);

        if ($dasar === '') {
            $dasar = 'proposal';
        }

        return $dasar.'-'.substr(sha1($nomor), 0, 6);
    }

    /**
     * Gunakan slug pada URL detail proposal.
     */
    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    /**
     * Pencarian proposal berdasarkan beberapa kata kunci (logika AND).
     */
    public function scopeCari(Builder $query, string $kataKunci): void
    {
        $istilah = preg_split('/\s+/u', mb_strtolower(trim($kataKunci)), -1, PREG_SPLIT_NO_EMPTY) ?: [];

        if ($istilah === []) {
            return;
        }

        $kolomTeks = [
            'nama_lembaga',
            'jenis',
            'nomor_proposal',
            'nomor_skt_ijop',
            'alamat',
            'desa',
            'kecamatan',
            'ketua',
            'peruntukan',
            'progres',
        ];

        $query->where(function (Builder $query) use ($istilah, $kolomTeks): void {
            foreach ($istilah as $kata) {
                $pola = '%'.$kata.'%';

                $query->where(function (Builder $query) use ($pola, $kolomTeks): void {
                    foreach ($kolomTeks as $kolom) {
                        $query->orWhere($kolom, 'like', $pola);
                    }
                });
            }
        });
    }

    /**
     * Persentase progres untuk progress bar.
     */
    public function getPersenAttribute(): int
    {
        return self::PROGRES[$this->progres] ?? 0;
    }

    /**
     * Kelas warna badge untuk status progres proposal.
     */
    public static function kelasProgres(string $status): string
    {
        return match ($status) {
            'Realisasi' => 'is-success',
            'Survey Lokasi', 'SPP' => 'is-warning',
            'Verifikasi Berkas', 'Diusulkan', 'NPHD' => 'is-info',
            default => 'is-neutral',
        };
    }
}
