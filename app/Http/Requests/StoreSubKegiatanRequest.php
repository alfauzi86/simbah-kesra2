<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreSubKegiatanRequest extends FormRequest
{
    /**
     * Nama error bag agar pesan kesalahan dialog tambah sub kegiatan
     * tidak bercampur dengan form lain di halaman yang sama.
     *
     * @var string
     */
    protected $errorBag = 'subKegiatanTambah';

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
            'kode' => trim((string) $this->input('kode')),
            'nama' => trim((string) $this->input('nama')),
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
            'kode' => ['required', 'string', 'max:50', 'unique:sub_kegiatan,kode'],
            'nama' => ['required', 'string', 'max:255'],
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
            'kode.required' => 'Kode sub kegiatan wajib diisi.',
            'kode.string' => 'Kode sub kegiatan harus berupa teks.',
            'kode.max' => 'Kode sub kegiatan maksimal 50 karakter.',
            'kode.unique' => 'Kode sub kegiatan sudah terdaftar.',
            'nama.required' => 'Nama sub kegiatan wajib diisi.',
            'nama.string' => 'Nama sub kegiatan harus berupa teks.',
            'nama.max' => 'Nama sub kegiatan maksimal 255 karakter.',
        ];
    }
}
