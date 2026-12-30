<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SimpanKodeRekeningBelanjaRequest extends FormRequest
{
    /**
     * Nama error bag agar pesan kesalahan form kode rekening belanja
     * tidak bercampur dengan form lain di halaman yang sama.
     *
     * @var string
     */
    protected $errorBag = 'kodeRekeningBelanja';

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
            'kode_rekening_belanja' => trim((string) $this->input('kode_rekening_belanja')),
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
            'kode_rekening_belanja' => ['required', 'string', 'max:100'],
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
            'kode_rekening_belanja.required' => 'Kode rekening belanja wajib diisi.',
            'kode_rekening_belanja.string' => 'Kode rekening belanja harus berupa teks.',
            'kode_rekening_belanja.max' => 'Kode rekening belanja maksimal 100 karakter.',
        ];
    }
}
