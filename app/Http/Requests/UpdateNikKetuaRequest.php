<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateNikKetuaRequest extends FormRequest
{
    /**
     * Nama error bag agar pesan kesalahan NIK tidak bercampur dengan
     * modal progres di halaman detail proposal.
     *
     * @var string
     */
    protected $errorBag = 'nik';

    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    /**
     * Rapikan nilai masukan sebelum divalidasi.
     */
    protected function prepareForValidation(): void
    {
        $this->merge([
            'nik_ketua' => trim((string) $this->input('nik_ketua')),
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
            'nik_ketua' => ['required', 'digits:16'],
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
            'nik_ketua.required' => 'NIK ketua lembaga wajib diisi.',
            'nik_ketua.digits' => 'NIK ketua lembaga harus terdiri dari 16 digit angka.',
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
            'nik_ketua' => 'NIK ketua lembaga',
        ];
    }
}
