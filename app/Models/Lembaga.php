<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'nomor_skt_ijop',
    'nama_lembaga',
    'jenis',
    'ketua',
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
     * Rapikan nomor SKT/IJOP setiap kali data lembaga disimpan.
     */
    protected static function booted(): void
    {
        static::saving(function (Lembaga $lembaga): void {
            $lembaga->nomor_skt_ijop = static::normalisasiNomor((string) $lembaga->nomor_skt_ijop);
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
     * @return HasMany<Proposal, $this>
     */
    public function proposals(): HasMany
    {
        return $this->hasMany(Proposal::class, 'nomor_skt_ijop', 'nomor_skt_ijop');
    }
}
