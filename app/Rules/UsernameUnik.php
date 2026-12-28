<?php

namespace App\Rules;

use App\Models\User;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class UsernameUnik implements ValidationRule
{
    public function __construct(private readonly ?int $abaikanId = null) {}

    /**
     * Pastikan username belum dipakai pengguna lain.
     *
     * Pengecekan memakai blind index username_hash karena kolom username
     * disimpan dalam bentuk terenkripsi.
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $query = User::query()->where('username_hash', User::hashUsername((string) $value));

        if ($this->abaikanId !== null) {
            $query->whereKeyNot($this->abaikanId);
        }

        if ($query->exists()) {
            $fail('Username sudah digunakan.');
        }
    }
}
