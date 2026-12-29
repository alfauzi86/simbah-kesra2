<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SimpanKepalaBagianRequest extends FormRequest
{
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
            'golongan_pangkat' => trim((string) $this->input('golongan_pangkat')),
            'jabatan' => trim((string) $this->input('jabatan')),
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
            'nip' => ['required', 'string', 'max:30'],
            'golongan_pangkat' => ['required', 'string', 'max:100'],
            'jabatan' => ['required', 'string', 'max:150'],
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
            'golongan_pangkat.required' => 'Golongan/Pangkat wajib diisi.',
            'golongan_pangkat.string' => 'Golongan/Pangkat harus berupa teks.',
            'golongan_pangkat.max' => 'Golongan/Pangkat maksimal 100 karakter.',
            'jabatan.required' => 'Jabatan wajib diisi.',
            'jabatan.string' => 'Jabatan harus berupa teks.',
            'jabatan.max' => 'Jabatan maksimal 150 karakter.',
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
            'nama' => 'nama',
            'nip' => 'NIP',
            'golongan_pangkat' => 'Golongan/Pangkat',
            'jabatan' => 'jabatan',
        ];
    }
}
