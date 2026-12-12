<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Str;

#[Fillable(['name', 'username', 'password'])]
#[Hidden(['username', 'password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'username' => 'encrypted',
            'password' => 'hashed',
        ];
    }

    /**
     * Selaraskan blind index setiap kali username diubah.
     */
    protected static function booted(): void
    {
        static::saving(function (User $user): void {
            if ($user->isDirty('username')) {
                $user->username_hash = static::hashUsername((string) $user->username);
            }
        });
    }

    /**
     * Blind index untuk username terenkripsi.
     *
     * Nilainya deterministik sehingga bisa dipakai sebagai kunci pencarian
     * saat login, tanpa perlu menyimpan username dalam bentuk plaintext.
     */
    public static function hashUsername(string $username): string
    {
        return hash_hmac('sha256', Str::lower(trim($username)), (string) config('app.key'));
    }
}
