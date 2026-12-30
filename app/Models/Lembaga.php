<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

#[Fillable([
    'nomor_skt_ijop',
    'slug',
    'nama_lembaga',
    'jenis',
    'ketua',
    'nik_ketua',
    'nomor_hp',
    'alamat',
    'kecamatan',
    'desa',
    'nomor_rekening_bank_jatim',
])]
class Lembaga extends Model
{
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
     * Jenis lembaga yang boleh menerima hibah setiap tahun tanpa jeda.
     *
     * @var array<int, string>
     */
    public const JENIS_BEBAS_BERURUTAN = [
        'Badan/Lembaga',
    ];

    /**
     * Nama tabel lembaga.
     *
     * @var string
     */
    protected $table = 'lembaga';

    /**
     * Nomor SKT/IJOP menjadi identitas lembaga.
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
     * Rapikan nomor SKT/IJOP dan buat slug setiap kali data lembaga disimpan.
     */
    protected static function booted(): void
    {
        static::saving(function (Lembaga $lembaga): void {
            $lembaga->nomor_skt_ijop = static::normalisasiNomor((string) $lembaga->nomor_skt_ijop);

            if (blank($lembaga->slug) || $lembaga->isDirty('nomor_skt_ijop')) {
                $lembaga->slug = static::buatSlug((string) $lembaga->nomor_skt_ijop);
            }
        });
    }

    /**
     * Normalisasi nomor SKT/IJOP agar pengecekan data konsisten.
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
            $dasar = 'lembaga';
        }

        return $dasar.'-'.substr(sha1($nomor), 0, 6);
    }

    /**
     * Apakah lembaga dikecualikan dari aturan hibah tidak berurutan.
     */
    public function bebasAturanBerurutan(): bool
    {
        return in_array($this->jenis, self::JENIS_BEBAS_BERURUTAN, true);
    }

    /**
     * Gunakan slug pada URL detail lembaga.
     */
    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    /**
     * Cari lembaga berdasarkan beberapa kata kunci pada field teksnya.
     */
    public function scopeCari(Builder $query, string $kataKunci): void
    {
        $istilah = preg_split('/\s+/u', mb_strtolower(trim($kataKunci)), -1, PREG_SPLIT_NO_EMPTY) ?: [];

        if ($istilah === []) {
            return;
        }

        $kolomTeks = [
            'nomor_skt_ijop',
            'nama_lembaga',
            'jenis',
            'ketua',
            'nomor_hp',
            'alamat',
            'desa',
            'kecamatan',
            'nomor_rekening_bank_jatim',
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
     * @return HasMany<Proposal, $this>
     */
    public function proposals(): HasMany
    {
        return $this->hasMany(Proposal::class, 'nomor_skt_ijop', 'nomor_skt_ijop');
    }
}
