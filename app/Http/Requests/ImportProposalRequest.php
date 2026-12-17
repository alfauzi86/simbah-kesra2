<?php

namespace App\Http\Requests;

use App\Support\ProposalKelompok;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ImportProposalRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'tahun' => [
                'required',
                'integer',
                Rule::in(range(ProposalKelompok::TAHUN_AWAL, (int) now()->year)),
            ],
            'file' => [
                'required',
                'file',
                'mimes:xlsx,csv,txt',
                'extensions:xlsx,csv',
                'max:5120',
            ],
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
            'tahun.required' => 'Tahun proposal wajib dipilih.',
            'tahun.integer' => 'Tahun proposal tidak valid.',
            'tahun.in' => 'Tahun proposal harus berada di antara '.ProposalKelompok::TAHUN_AWAL.' dan '.now()->year.'.',
            'file.required' => 'Berkas impor wajib dipilih.',
            'file.file' => 'Berkas impor tidak valid.',
            'file.mimes' => 'Berkas harus berupa file .xlsx atau .csv.',
            'file.extensions' => 'Berkas harus berekstensi .xlsx atau .csv.',
            'file.max' => 'Ukuran berkas maksimal 5 MB.',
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
            'tahun' => 'tahun proposal',
            'file' => 'berkas impor',
        ];
    }
}
