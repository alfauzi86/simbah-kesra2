<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

#[Fillable([
    'nomor_skt_ijop',
    'slug',
    'nomor_proposal',
    'tanggal_proposal',
    'tanggal_masuk',
    'rekomendasi',
    'nilai_rab',
    'peruntukan',
    'pengirim',
    'penerima',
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
        'SP2D' => 90,
        'Realisasi' => 100,
    ];

    /**
     * Selalu sertakan data lembaga pemilik proposal.
     *
     * @var array<int, string>
     */
    protected $with = ['lembaga'];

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
     * Rapikan nomor dan buat slug setiap kali data proposal disimpan.
     */
    protected static function booted(): void
    {
        static::saving(function (Proposal $proposal): void {
            $proposal->nomor_skt_ijop = Lembaga::normalisasiNomor((string) $proposal->nomor_skt_ijop);

            if (blank($proposal->slug) || $proposal->isDirty('nomor_proposal')) {
                $proposal->slug = static::buatSlug($proposal->nomor_proposal);
            }
        });
    }

    /**
     * Normalisasi nomor SKT/IJOP (dipertahankan untuk kompatibilitas).
     */
    public static function normalisasiNomor(string $nomor): string
    {
        return Lembaga::normalisasiNomor($nomor);
    }

    /**
     * Slug URL yang aman dan tetap unik untuk setiap nomor proposal.
     */
    public static function buatSlug(?string $nomor): string
    {
        $nomor = trim((string) $nomor);

        if ($nomor === '') {
            return 'proposal-'.substr(sha1(Str::uuid()->toString()), 0, 8);
        }

        $dasar = Str::slug($nomor);

        if ($dasar === '') {
            $dasar = 'proposal';
        }

        return $dasar.'-'.substr(sha1($nomor), 0, 6);
    }

    /**
     * Tahun proposal untuk pengelompokan, dengan fallback ke tanggal masuk
     * atau waktu data dibuat bila tanggal proposal kosong.
     */
    public function tahunProposal(): int
    {
        $tanggal = $this->tanggal_proposal
            ?? $this->tanggal_masuk
            ?? $this->created_at
            ?? now();

        return (int) $tanggal->year;
    }

    /**
     * Gunakan slug pada URL detail proposal.
     */
    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    /**
     * Lembaga pemilik proposal berdasarkan nomor SKT/IJOP.
     *
     * @return BelongsTo<Lembaga, $this>
     */
    public function lembaga(): BelongsTo
    {
        return $this->belongsTo(Lembaga::class, 'nomor_skt_ijop', 'nomor_skt_ijop');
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

        $kolomProposal = [
            'nomor_proposal',
            'nomor_skt_ijop',
            'rekomendasi',
            'peruntukan',
            'pengirim',
            'penerima',
            'progres',
        ];

        $kolomLembaga = [
            'nama_lembaga',
            'jenis',
            'alamat',
            'desa',
            'kecamatan',
            'ketua',
            'nomor_hp',
        ];

        $query->where(function (Builder $query) use ($istilah, $kolomProposal, $kolomLembaga): void {
            foreach ($istilah as $kata) {
                $pola = '%'.$kata.'%';

                $query->where(function (Builder $query) use ($pola, $kolomProposal, $kolomLembaga): void {
                    foreach ($kolomProposal as $kolom) {
                        $query->orWhere($kolom, 'like', $pola);
                    }

                    $query->orWhereHas('lembaga', function (Builder $query) use ($pola, $kolomLembaga): void {
                        $query->where(function (Builder $query) use ($pola, $kolomLembaga): void {
                            foreach ($kolomLembaga as $kolom) {
                                $query->orWhere($kolom, 'like', $pola);
                            }
                        });
                    });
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
            'Survey Lokasi', 'SPP', 'SP2D' => 'is-warning',
            'Verifikasi Berkas', 'Diusulkan', 'NPHD' => 'is-info',
            default => 'is-neutral',
        };
    }

    /**
     * Field lembaga diteruskan sebagai atribut baca agar tampilan dan
     * ringkasan yang sudah ada tetap dapat membaca data lembaga.
     *
     * @return array<int, string>
     */
    public function getLembagaAttributes(): array
    {
        return [
            'nama_lembaga',
            'jenis',
            'ketua',
            'nomor_hp',
            'alamat',
            'kecamatan',
            'desa',
            'nomor_rekening_bank_jatim',
        ];
    }

    /**
     * Akses atribut lembaga seperti $proposal->nama_lembaga.
     */
    public function getAttribute($key)
    {
        if (in_array($key, $this->getLembagaAttributes(), true) && ! array_key_exists($key, $this->attributes)) {
            return $this->lembaga?->getAttribute($key);
        }

        return parent::getAttribute($key);
    }
}
