<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StorePptkRequest extends FormRequest
{
    /**
     * Nama error bag agar pesan kesalahan dialog tambah PPTK
     * tidak bercampur dengan form lain di halaman yang sama.
     *
     * @var string
     */
    protected $errorBag = 'pptkTambah';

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
            'nama' => trim((string) $this->input('nama')),
            'nip' => trim((string) $this->input('nip')),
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
            'nama' => ['required', 'string', 'max:150'],
            'nip' => ['required', 'string', 'max:30', 'unique:pptk,nip'],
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
            'nama.required' => 'Nama wajib diisi.',
            'nama.string' => 'Nama harus berupa teks.',
            'nama.max' => 'Nama maksimal 150 karakter.',
            'nip.required' => 'NIP wajib diisi.',
            'nip.string' => 'NIP harus berupa teks.',
            'nip.max' => 'NIP maksimal 30 karakter.',
            'nip.unique' => 'NIP sudah terdaftar.',
        ];
    }
}
