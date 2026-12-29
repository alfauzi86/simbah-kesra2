<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SimpanDataSkRequest extends FormRequest
{
    /**
     * Nama error bag agar pesan kesalahan form data SK
     * tidak bercampur dengan form lain di halaman yang sama.
     *
     * @var string
     */
    protected $errorBag = 'dataSk';

    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Rapikan nilai masukan sebelum divalidasi.
     */
    protected function prepareForValidation(): void
    {
        $this->merge([
            'nomor_sk' => trim((string) $this->input('nomor_sk')),
            'tentang_sk' => trim((string) $this->input('tentang_sk')),
        ]);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'nomor_sk' => ['required', 'string', 'max:100'],
            'tanggal_sk' => ['required', 'date'],
            'tentang_sk' => ['required', 'string', 'max:255'],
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
            'nomor_sk.required' => 'Nomor SK wajib diisi.',
            'nomor_sk.string' => 'Nomor SK harus berupa teks.',
            'nomor_sk.max' => 'Nomor SK maksimal 100 karakter.',
            'tanggal_sk.required' => 'Tanggal SK wajib diisi.',
            'tanggal_sk.date' => 'Tanggal SK tidak valid. Gunakan format dd/mm/yyyy.',
            'tentang_sk.required' => 'Tentang SK wajib diisi.',
            'tentang_sk.string' => 'Tentang SK harus berupa teks.',
            'tentang_sk.max' => 'Tentang SK maksimal 255 karakter.',
        ];
    }
}
