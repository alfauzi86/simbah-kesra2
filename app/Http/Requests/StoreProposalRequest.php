<?php

namespace App\Http\Requests;

use App\Models\Proposal;
use App\Rules\NomorSktUnik;
use App\Services\WilayahKediriService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreProposalRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Rapikan nilai masukan sebelum divalidasi dan disimpan.
     */
    protected function prepareForValidation(): void
    {
        $teks = [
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
        ];

        $data = [];

        foreach ($teks as $field) {
            $nilai = $this->input($field);
            $data[$field] = is_string($nilai) ? trim($nilai) : $nilai;
        }

        $data['nomor_skt_ijop'] = Proposal::normalisasiNomor((string) $this->input('nomor_skt_ijop'));

        $nilaiRab = preg_replace('/\D+/', '', (string) $this->input('nilai_rab'));
        $data['nilai_rab'] = $nilaiRab === '' ? null : (int) $nilaiRab;

        $nomorHp = preg_replace('/\D+/', '', (string) $this->input('nomor_hp'));

        if (str_starts_with($nomorHp, '62')) {
            $nomorHp = '0'.substr($nomorHp, 2);
        }

        $data['nomor_hp'] = $nomorHp === '' ? null : $nomorHp;

        $nomorRekening = preg_replace('/\D+/', '', (string) $this->input('nomor_rekening_bank_jatim'));
        $data['nomor_rekening_bank_jatim'] = $nomorRekening === '' ? null : $nomorRekening;

        $this->merge($data);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        $daftarKecamatan = app(WilayahKediriService::class)
            ->kecamatan()
            ->pluck('nama')
            ->all();

        return [
            'nomor_skt_ijop' => [
                'required',
                'string',
                'max:100',
                'regex:/^[A-Z0-9][A-Z0-9\s\/.\-]*$/',
                new NomorSktUnik,
            ],
            'nomor_proposal' => ['required', 'string', 'max:100'],
            'tanggal_proposal' => ['required', 'date'],
            'tanggal_masuk' => ['required', 'date'],
            'rekomendasi' => ['required', 'string', 'max:150'],
            'nama_lembaga' => ['required', 'string', 'max:150'],
            'jenis' => ['required', 'string', Rule::in(Proposal::JENIS_LEMBAGA)],
            'ketua' => ['required', 'string', 'max:150'],
            'nomor_hp' => ['nullable', 'string', 'max:20', 'regex:/^08[0-9]{8,13}$/'],
            'alamat' => ['required', 'string', 'max:255'],
            'kecamatan' => ['required', 'string', 'max:100', Rule::in($daftarKecamatan)],
            'desa' => ['required', 'string', 'max:100'],
            'nilai_rab' => ['required', 'integer', 'min:1', 'max:999999999999'],
            'peruntukan' => ['required', 'string', 'max:255'],
            'pengirim' => ['required', 'string', 'max:150'],
            'penerima' => ['required', 'string', 'max:150'],
            'nomor_rekening_bank_jatim' => ['nullable', 'string', 'max:50', 'regex:/^[0-9]{5,30}$/'],
        ];
    }

    /**
     * Pesan validasi dalam bahasa Indonesia.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'nomor_skt_ijop.required' => 'Nomor SKT/IJOP wajib diisi.',
            'nomor_skt_ijop.max' => 'Nomor SKT/IJOP terlalu panjang.',
            'nomor_skt_ijop.regex' => 'Nomor SKT/IJOP hanya boleh berisi huruf, angka, spasi, garis miring, titik, dan tanda hubung.',
            'nomor_proposal.required' => 'Nomor proposal wajib diisi.',
            'tanggal_proposal.required' => 'Tanggal proposal wajib diisi.',
            'tanggal_proposal.date' => 'Tanggal proposal tidak valid.',
            'tanggal_masuk.required' => 'Tanggal masuk wajib diisi.',
            'tanggal_masuk.date' => 'Tanggal masuk tidak valid.',
            'rekomendasi.required' => 'Nama pemberi rekomendasi wajib diisi.',
            'nama_lembaga.required' => 'Nama lembaga wajib diisi.',
            'jenis.required' => 'Jenis lembaga wajib dipilih.',
            'jenis.in' => 'Jenis lembaga yang dipilih tidak tersedia.',
            'ketua.required' => 'Nama ketua lembaga wajib diisi.',
            'nomor_hp.regex' => 'Nomor HP harus berupa nomor Indonesia yang valid, contoh 0812 3456 7890.',
            'alamat.required' => 'Alamat wajib diisi.',
            'kecamatan.required' => 'Kecamatan wajib dipilih.',
            'kecamatan.in' => 'Pilih kecamatan yang tersedia di Kabupaten Kediri.',
            'desa.required' => 'Desa wajib diisi.',
            'nilai_rab.required' => 'Nilai RAB wajib diisi.',
            'nilai_rab.integer' => 'Nilai RAB harus berupa angka.',
            'nilai_rab.min' => 'Nilai RAB harus lebih dari nol.',
            'peruntukan.required' => 'Peruntukan wajib diisi.',
            'pengirim.required' => 'Nama pengirim wajib diisi.',
            'penerima.required' => 'Nama penerima wajib diisi.',
            'nomor_rekening_bank_jatim.regex' => 'Nomor rekening Bank Jatim hanya boleh berisi angka.',
        ];
    }

    /**
     * Nama atribut yang ramah saat ditampilkan pada pesan kesalahan.
     *
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'nomor_skt_ijop' => 'nomor SKT/IJOP',
            'nomor_proposal' => 'nomor proposal',
            'tanggal_proposal' => 'tanggal proposal',
            'tanggal_masuk' => 'tanggal masuk',
            'rekomendasi' => 'rekomendasi',
            'nama_lembaga' => 'nama lembaga',
            'jenis' => 'jenis lembaga',
            'ketua' => 'ketua lembaga',
            'nomor_hp' => 'nomor HP',
            'alamat' => 'alamat',
            'kecamatan' => 'kecamatan',
            'desa' => 'desa',
            'nilai_rab' => 'nilai RAB',
            'peruntukan' => 'peruntukan',
            'pengirim' => 'pengirim',
            'penerima' => 'penerima',
            'nomor_rekening_bank_jatim' => 'nomor rekening Bank Jatim',
        ];
    }
}
