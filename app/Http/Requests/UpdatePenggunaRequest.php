<?php

namespace App\Http\Requests;

use App\Models\User;
use App\Rules\UsernameUnik;
use Illuminate\Foundation\Http\FormRequest;

class UpdatePenggunaRequest extends FormRequest
{
    /**
     * Nama error bag agar pesan kesalahan form ubah pengguna
     * tidak bercampur dengan form lain di halaman yang sama.
     *
     * @var string
     */
    protected $errorBag = 'ubah';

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
            'name' => trim((string) $this->input('name')),
            'username' => trim((string) $this->input('username')),
        ]);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        $pengguna = $this->route('user');

        $aturan = [
            'name' => ['required', 'string', 'max:255'],
            'username' => [
                'required',
                'string',
                'max:255',
                new UsernameUnik($pengguna instanceof User ? $pengguna->id : null),
            ],
            'password' => ['nullable', 'string', 'min:8'],
        ];

        if ($pengguna instanceof User && $this->user()?->is($pengguna)) {
            $aturan['current_password'] = ['required', 'string', 'current_password'];
        }

        return $aturan;
    }

    /**
     * Pesan validasi dalam bahasa Indonesia.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => 'Nama wajib diisi.',
            'name.max' => 'Nama terlalu panjang.',
            'username.required' => 'Username wajib diisi.',
            'username.max' => 'Username terlalu panjang.',
            'password.min' => 'Password baru minimal 8 karakter.',
            'current_password.required' => 'Password saat ini wajib diisi.',
            'current_password.current_password' => 'Password saat ini tidak sesuai.',
        ];
    }
}
