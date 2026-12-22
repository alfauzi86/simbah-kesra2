<?php

namespace App\Support;

use App\Models\Lembaga;
use App\Services\WilayahKediriService;
use Illuminate\Validation\Rule;

/**
 * Aturan validasi dan normalisasi data lembaga dan proposal yang dipakai
 * bersama oleh formulir input tunggal dan fitur input massal.
 */
class AturanProposal
{
    /**
     * Label kolom untuk berkas impor dan tampilan pesan kesalahan.
     *
     * @var array<string, string>
     */
    public const LABEL_KOLOM = [
        'nomor_skt_ijop' => 'Nomor SKT/IJOP',
        'nomor_proposal' => 'Nomor Proposal',
        'tanggal_proposal' => 'Tanggal Proposal',
        'tanggal_masuk' => 'Tanggal Masuk',
        'rekomendasi' => 'Rekomendasi',
        'nama_lembaga' => 'Nama Lembaga',
        'jenis' => 'Jenis Lembaga',
        'ketua' => 'Ketua Lembaga',
        'nomor_hp' => 'Nomor HP',
        'alamat' => 'Alamat',
        'kecamatan' => 'Kecamatan',
        'desa' => 'Desa',
        'nilai_rab' => 'Nilai RAB',
        'nilai_realisasi' => 'Nilai Realisasi',
        'peruntukan' => 'Peruntukan',
        'pengirim' => 'Pengirim',
        'penerima' => 'Penerima',
        'nomor_rekening_bank_jatim' => 'Nomor Rekening Bank Jatim',
        'tanggal_nphd' => 'Tanggal NPHD',
        'nomor_nphd' => 'Nomor NPHD',
        'tanggal_spp' => 'Tanggal SPP',
        'nomor_spp' => 'Nomor SPP',
        'tanggal_sp2d' => 'Tanggal SP2D',
        'nomor_sp2d' => 'Nomor SP2D',
    ];

    /**
     * Field identitas lembaga selain nomor SKT/IJOP.
     *
     * @var array<int, string>
     */
    public const FIELD_LEMBAGA = [
        'nama_lembaga',
        'jenis',
        'ketua',
        'nomor_hp',
        'alamat',
        'kecamatan',
        'desa',
        'nomor_rekening_bank_jatim',
    ];

    /**
     * Field proposal.
     *
     * @var array<int, string>
     */
    public const FIELD_PROPOSAL = [
        'nomor_proposal',
        'tanggal_proposal',
        'tanggal_masuk',
        'rekomendasi',
        'nilai_rab',
        'nilai_realisasi',
        'peruntukan',
        'pengirim',
        'penerima',
        'tanggal_nphd',
        'nomor_nphd',
        'tanggal_spp',
        'nomor_spp',
        'tanggal_sp2d',
        'nomor_sp2d',
    ];

    /**
     * Kolom teks yang perlu dirapikan sebelum divalidasi.
     *
     * @var array<int, string>
     */
    private const FIELD_TEKS = [
        'nomor_proposal',
        'rekomendasi',
        'nama_lembaga',
        'jenis',
        'ketua',
        'alamat',
        'kecamatan',
        'desa',
        'peruntukan',
        'pengirim',
        'penerima',
        'nomor_nphd',
        'nomor_spp',
        'nomor_sp2d',
    ];

    /**
     * Rapikan nilai masukan sebelum divalidasi dan disimpan.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public static function normalisasi(array $data): array
    {
        $hasil = [];

        foreach (self::FIELD_TEKS as $field) {
            $nilai = $data[$field] ?? null;
            $nilai = is_string($nilai) ? trim($nilai) : $nilai;
            $hasil[$field] = $nilai === '' ? null : $nilai;
        }

        foreach (['tanggal_proposal', 'tanggal_masuk', 'tanggal_nphd', 'tanggal_spp', 'tanggal_sp2d'] as $field) {
            $nilai = $data[$field] ?? null;
            $hasil[$field] = is_string($nilai) && trim($nilai) === '' ? null : $nilai;
        }

        $hasil['nomor_skt_ijop'] = Lembaga::normalisasiNomor((string) ($data['nomor_skt_ijop'] ?? ''));

        foreach (['nilai_rab', 'nilai_realisasi'] as $field) {
            $nilai = preg_replace('/\D+/', '', (string) ($data[$field] ?? ''));
            $hasil[$field] = $nilai === '' ? null : (int) $nilai;
        }

        $nomorHp = preg_replace('/\D+/', '', (string) ($data['nomor_hp'] ?? ''));

        if (str_starts_with($nomorHp, '62')) {
            $nomorHp = '0'.substr($nomorHp, 2);
        } elseif (preg_match('/^8[0-9]{8,12}$/', $nomorHp) === 1) {
            $nomorHp = '0'.$nomorHp;
        }

        $hasil['nomor_hp'] = $nomorHp === '' ? null : $nomorHp;

        $nomorRekening = preg_replace('/\D+/', '', (string) ($data['nomor_rekening_bank_jatim'] ?? ''));
        $hasil['nomor_rekening_bank_jatim'] = $nomorRekening === '' ? null : $nomorRekening;

        return array_merge($data, $hasil);
    }

    /**
     * Aturan validasi gabungan lembaga dan proposal.
     *
     * @param  bool  $wajibProposal  Nomor proposal, tanggal proposal, dan tanggal masuk wajib diisi.
     * @return array<string, array<int, mixed>>
     */
    public static function rules(bool $wajibLembaga = true, bool $wajibProposal = true): array
    {
        $daftarKecamatan = app(WilayahKediriService::class)
            ->kecamatan()
            ->pluck('nama')
            ->all();

        $aturan = [
            'nomor_skt_ijop' => [
                'required',
                'string',
                'max:100',
                'regex:/^[A-Z0-9][A-Z0-9\s\/.\-]*$/',
            ],
        ];

        if ($wajibLembaga) {
            $aturan += [
                'nama_lembaga' => ['required', 'string', 'max:150'],
                'jenis' => ['required', 'string', Rule::in(Lembaga::JENIS_LEMBAGA)],
                'ketua' => ['required', 'string', 'max:150'],
                'nomor_hp' => ['nullable', 'string', 'max:20', 'regex:/^08[0-9]{8,13}$/'],
                'alamat' => ['required', 'string', 'max:255'],
                'kecamatan' => ['required', 'string', 'max:100', Rule::in($daftarKecamatan)],
                'desa' => ['nullable', 'string', 'max:100'],
                'nomor_rekening_bank_jatim' => ['nullable', 'string', 'max:50', 'regex:/^[0-9]{5,30}$/'],
            ];
        }

        $aturanProposal = [
            'nomor_proposal' => [
                $wajibProposal ? 'required' : 'nullable',
                'string',
                'max:100',
                Rule::unique('proposals', 'nomor_proposal'),
            ],
            'tanggal_proposal' => [$wajibProposal ? 'required' : 'nullable', 'date'],
            'tanggal_masuk' => [$wajibProposal ? 'required' : 'nullable', 'date'],
            'tanggal_nphd' => ['nullable', 'date'],
            'tanggal_spp' => ['nullable', 'date'],
            'tanggal_sp2d' => ['nullable', 'date'],
            'nomor_nphd' => ['nullable', 'string', 'max:100'],
            'nomor_spp' => ['nullable', 'string', 'max:100'],
            'nomor_sp2d' => ['nullable', 'string', 'max:100'],
            'rekomendasi' => ['nullable', 'string', 'max:150'],
            'nilai_rab' => ['required', 'integer', 'min:1', 'max:999999999999'],
            'nilai_realisasi' => ['nullable', 'integer', 'min:1', 'max:999999999999'],
            'peruntukan' => ['required', 'string', 'max:255'],
            'pengirim' => ['nullable', 'string', 'max:150'],
            'penerima' => ['nullable', 'string', 'max:150'],
        ];

        return $aturan + $aturanProposal;
    }

    /**
     * Aturan validasi khusus data lembaga.
     *
     * @return array<string, array<int, mixed>>
     */
    public static function rulesLembaga(): array
    {
        return array_intersect_key(self::rules(true), array_flip(['nomor_skt_ijop', ...self::FIELD_LEMBAGA]));
    }

    /**
     * Pesan validasi dalam bahasa Indonesia.
     *
     * @return array<string, string>
     */
    public static function messages(): array
    {
        return [
            'nomor_skt_ijop.required' => 'Nomor SKT/IJOP wajib diisi.',
            'nomor_skt_ijop.max' => 'Nomor SKT/IJOP terlalu panjang.',
            'nomor_skt_ijop.regex' => 'Nomor SKT/IJOP hanya boleh berisi huruf, angka, spasi, garis miring, titik, dan tanda hubung.',
            'nama_lembaga.required' => 'Nama lembaga wajib diisi.',
            'jenis.required' => 'Jenis lembaga wajib dipilih.',
            'jenis.in' => 'Jenis lembaga yang dipilih tidak tersedia.',
            'ketua.required' => 'Nama ketua lembaga wajib diisi.',
            'nomor_hp.regex' => 'Nomor HP harus berupa nomor Indonesia yang valid, contoh 0812 3456 7890.',
            'alamat.required' => 'Alamat wajib diisi.',
            'kecamatan.required' => 'Kecamatan wajib dipilih.',
            'kecamatan.in' => 'Pilih kecamatan yang tersedia di Kabupaten Kediri.',
            'nomor_rekening_bank_jatim.regex' => 'Nomor rekening Bank Jatim hanya boleh berisi angka.',
            'nomor_proposal.required' => 'Nomor proposal wajib diisi.',
            'nomor_proposal.unique' => 'Nomor proposal sudah terdaftar.',
            'tanggal_proposal.required' => 'Tanggal proposal wajib diisi.',
            'tanggal_proposal.date' => 'Tanggal proposal tidak valid. Gunakan format dd/mm/yyyy.',
            'tanggal_masuk.required' => 'Tanggal masuk wajib diisi.',
            'tanggal_masuk.date' => 'Tanggal masuk tidak valid. Gunakan format dd/mm/yyyy.',
            'tanggal_nphd.date' => 'Tanggal NPHD tidak valid. Gunakan format dd/mm/yyyy.',
            'tanggal_spp.date' => 'Tanggal SPP tidak valid. Gunakan format dd/mm/yyyy.',
            'tanggal_sp2d.date' => 'Tanggal SP2D tidak valid. Gunakan format dd/mm/yyyy.',
            'nomor_nphd.max' => 'Nomor NPHD maksimal 100 karakter.',
            'nomor_spp.max' => 'Nomor SPP maksimal 100 karakter.',
            'nomor_sp2d.max' => 'Nomor SP2D maksimal 100 karakter.',
            'nilai_rab.required' => 'Nilai RAB wajib diisi.',
            'nilai_rab.integer' => 'Nilai RAB harus berupa angka.',
            'nilai_rab.min' => 'Nilai RAB harus lebih dari nol.',
            'nilai_realisasi.integer' => 'Nilai realisasi harus berupa angka.',
            'nilai_realisasi.min' => 'Nilai realisasi harus lebih dari nol.',
            'nilai_realisasi.max' => 'Nilai realisasi terlalu besar.',
            'peruntukan.required' => 'Peruntukan wajib diisi.',
        ];
    }

    /**
     * Nama atribut yang ramah saat ditampilkan pada pesan kesalahan.
     *
     * @return array<string, string>
     */
    public static function attributes(): array
    {
        return [
            'nomor_skt_ijop' => 'nomor SKT/IJOP',
            'nama_lembaga' => 'nama lembaga',
            'jenis' => 'jenis lembaga',
            'ketua' => 'ketua lembaga',
            'nomor_hp' => 'nomor HP',
            'alamat' => 'alamat',
            'kecamatan' => 'kecamatan',
            'desa' => 'desa',
            'nomor_rekening_bank_jatim' => 'nomor rekening Bank Jatim',
            'nomor_proposal' => 'nomor proposal',
            'tanggal_proposal' => 'tanggal proposal',
            'tanggal_masuk' => 'tanggal masuk',
            'tanggal_nphd' => 'tanggal NPHD',
            'nomor_nphd' => 'nomor NPHD',
            'tanggal_spp' => 'tanggal SPP',
            'nomor_spp' => 'nomor SPP',
            'tanggal_sp2d' => 'tanggal SP2D',
            'nomor_sp2d' => 'nomor SP2D',
            'rekomendasi' => 'rekomendasi',
            'nilai_rab' => 'nilai RAB',
            'nilai_realisasi' => 'nilai realisasi',
            'peruntukan' => 'peruntukan',
            'pengirim' => 'pengirim',
            'penerima' => 'penerima',
        ];
    }

    /**
     * Label kolom berdasarkan nama field.
     */
    public static function label(string $field): string
    {
        return self::LABEL_KOLOM[$field] ?? $field;
    }
}
