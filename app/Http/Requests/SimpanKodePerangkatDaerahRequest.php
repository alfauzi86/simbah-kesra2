<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SimpanKodePerangkatDaerahRequest extends FormRequest
{
    /**
     * Nama error bag agar pesan kesalahan form kode perangkat daerah
     * tidak bercampur dengan form lain di halaman yang sama.
     *
     * @var string
     */
    protected $errorBag = 'kodePerangkatDaerah';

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
            'kode_perangkat_daerah' => trim((string) $this->input('kode_perangkat_daerah')),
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
            'kode_perangkat_daerah' => ['required', 'string', 'max:100'],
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
            'kode_perangkat_daerah.required' => 'Kode perangkat daerah wajib diisi.',
            'kode_perangkat_daerah.string' => 'Kode perangkat daerah harus berupa teks.',
            'kode_perangkat_daerah.max' => 'Kode perangkat daerah maksimal 100 karakter.',
        ];
    }
}
