<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

#[Fillable([
    'nomor_skt_ijop',
    'slug',
    'nomor_proposal',
    'tanggal_proposal',
    'tanggal_masuk',
    'rekomendasi',
    'nilai_rab',
    'nilai_realisasi',
    'peruntukan',
    'pengirim',
    'penerima',
    'progres',
    'tanggal_berkas_masuk',
    'tanggal_verifikasi_berkas',
    'tanggal_survey_lokasi',
    'tindak_lanjut_survey',
    'alasan_survey_ditolak',
    'tanggal_diusulkan',
    'tahun_diusulkan',
    'tanggal_nphd',
    'tanggal_spp',
    'tanggal_sp2d',
    'tanggal_realisasi',
    'nomor_nphd',
    'nomor_spp',
    'nomor_sp2d',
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
     * Pilihan tindak lanjut setelah survey lokasi.
     *
     * @var array<string, string>
     */
    public const TINDAK_LANJUT_SURVEY = [
        'lanjut' => 'Lanjut',
        'ditolak' => 'Ditolak',
    ];

    /**
     * Kolom tanggal untuk setiap tahap progres.
     *
     * @var array<string, string>
     */
    public const PROGRES_TANGGAL = [
        'Berkas Masuk' => 'tanggal_berkas_masuk',
        'Verifikasi Berkas' => 'tanggal_verifikasi_berkas',
        'Survey Lokasi' => 'tanggal_survey_lokasi',
        'Diusulkan' => 'tanggal_diusulkan',
        'NPHD' => 'tanggal_nphd',
        'SPP' => 'tanggal_spp',
        'SP2D' => 'tanggal_sp2d',
        'Realisasi' => 'tanggal_realisasi',
    ];

    /**
     * Kolom nomor dokumen untuk tahap yang memilikinya.
     *
     * @var array<string, string>
     */
    public const PROGRES_NOMOR = [
        'NPHD' => 'nomor_nphd',
        'SPP' => 'nomor_spp',
        'SP2D' => 'nomor_sp2d',
    ];

    /**
     * Tahap progres yang memerlukan nilai hibah/realisasi.
     *
     * @var array<int, string>
     */
    public const PROGRES_NILAI = [
        'Diusulkan',
        'NPHD',
        'SPP',
        'SP2D',
        'Realisasi',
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
            'nilai_realisasi' => 'integer',
            'tanggal_proposal' => 'date',
            'tanggal_masuk' => 'date',
            'tanggal_berkas_masuk' => 'date',
            'tanggal_verifikasi_berkas' => 'date',
            'tanggal_survey_lokasi' => 'date',
            'tanggal_diusulkan' => 'date',
            'tahun_diusulkan' => 'integer',
            'tanggal_nphd' => 'date',
            'tanggal_spp' => 'date',
            'tanggal_sp2d' => 'date',
            'tanggal_realisasi' => 'date',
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
     * Cari tahun hibah berurutan milik lembaga yang sudah mencapai Diusulkan.
     */
    public static function tahunBerurutanBentrok(
        string $nomorSktIjop,
        int $tahun,
        ?int $kecualiId = null,
    ): ?int {
        return self::query()
            ->where('nomor_skt_ijop', Lembaga::normalisasiNomor($nomorSktIjop))
            ->when($kecualiId !== null, fn (Builder $query) => $query->whereKeyNot($kecualiId))
            ->get()
            ->filter(fn (Proposal $proposal): bool => $proposal->sudahDiusulkan()
                && abs($proposal->tahunProposal() - $tahun) === 1)
            ->map(fn (Proposal $proposal): int => $proposal->tahunProposal())
            ->sort()
            ->first();
    }

    /**
     * Tahun proposal untuk pengelompokan. Tahun penempatan saat Diusulkan
     * dipakai lebih dulu, lalu fallback ke tanggal proposal, tanggal masuk,
     * atau waktu data dibuat.
     */
    public function tahunProposal(): int
    {
        if ($this->tahun_diusulkan !== null) {
            return (int) $this->tahun_diusulkan;
        }

        $tanggal = $this->tanggal_proposal
            ?? $this->tanggal_masuk
            ?? $this->created_at
            ?? now();

        return (int) $tanggal->year;
    }

    /**
     * Apakah progres proposal sudah mencapai tahap Diusulkan atau sesudahnya.
     */
    public function sudahDiusulkan(): bool
    {
        $urutanTahap = array_keys(self::PROGRES);
        $indeksTahap = array_search($this->progres, $urutanTahap, true);
        $indeksDiusulkan = array_search('Diusulkan', $urutanTahap, true);

        return $indeksTahap !== false
            && $indeksDiusulkan !== false
            && $indeksTahap >= $indeksDiusulkan;
    }

    /**
     * Pilihan tahun penempatan saat memilih tahap Diusulkan.
     *
     * @return array<int, int>
     */
    public static function pilihanTahunDiusulkan(): array
    {
        $tahunIni = (int) now()->year;

        return [$tahunIni + 1, $tahunIni + 2];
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
     * Riwayat perubahan progres proposal, terbaru lebih dulu.
     *
     * @return HasMany<RiwayatProgres, $this>
     */
    public function riwayatProgres(): HasMany
    {
        return $this->hasMany(RiwayatProgres::class)->latest('created_at')->latest('id');
    }

    /**
     * Catat satu kejadian progres beserta pengguna yang melakukannya.
     */
    public function catatRiwayatProgres(
        string $tahap,
        Carbon|string|null $tanggal = null,
        ?string $tahapSebelumnya = null,
        ?User $pengguna = null,
    ): RiwayatProgres {
        $pengguna ??= auth()->user();

        return $this->riwayatProgres()->create([
            'user_id' => $pengguna?->getKey(),
            'nama_pengguna' => $pengguna?->name ?? 'Sistem',
            'tahap' => $tahap,
            'tahap_sebelumnya' => $tahapSebelumnya,
            'tanggal' => $tanggal === null
                ? now()->toDateString()
                : Carbon::parse($tanggal)->toDateString(),
        ]);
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
     * Tanggal yang tercatat untuk tahap progres tertentu.
     */
    public function tanggalProgres(string $tahap): ?Carbon
    {
        $kolom = self::PROGRES_TANGGAL[$tahap] ?? null;

        return $kolom ? $this->getAttribute($kolom) : null;
    }

    /**
     * Nomor dokumen untuk tahap progres tertentu (NPHD, SPP, atau SP2D).
     */
    public function nomorProgres(string $tahap): ?string
    {
        $kolom = self::PROGRES_NOMOR[$tahap] ?? null;

        return $kolom ? $this->getAttribute($kolom) : null;
    }

    /**
     * Nilai hibah yang akan direalisasikan. Bila belum ditetapkan, memakai
     * nilai RAB agar data lama tetap terbaca.
     */
    public function nilaiRealisasiEfektif(): int
    {
        return (int) ($this->nilai_realisasi ?? $this->nilai_rab);
    }

    /**
     * Apakah tahap Survey Lokasi sudah ditolak sehingga progres terkunci.
     */
    public function surveyLokasiDitolak(): bool
    {
        return $this->progres === 'Survey Lokasi'
            && $this->tindak_lanjut_survey === 'ditolak';
    }

    /**
     * Label tindak lanjut survey lokasi yang tersimpan.
     */
    public function labelTindakLanjutSurvey(): ?string
    {
        return self::TINDAK_LANJUT_SURVEY[$this->tindak_lanjut_survey] ?? null;
    }

    /**
     * Apakah tahap progres sudah memerlukan nilai hibah/realisasi.
     */
    public static function memerlukanNilaiRealisasi(string $tahap): bool
    {
        return in_array($tahap, self::PROGRES_NILAI, true);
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
            'nik_ketua',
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
