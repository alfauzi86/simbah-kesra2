<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Str;

#[Fillable(['name', 'username', 'password', 'role'])]
#[Hidden(['username', 'password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    public const ROLE_ADMIN = 'admin';

    public const ROLE_USER = 'user';

    /**
     * Apakah pengguna memiliki peran administrator.
     */
    public function isAdmin(): bool
    {
        return $this->role === self::ROLE_ADMIN;
    }

    /**
     * Username yang aman ditampilkan meskipun data terenkripsi tidak dapat
     * didekripsi (misalnya setelah kunci aplikasi berubah).
     */
    public function usernameTerbaca(): string
    {
        try {
            return (string) $this->username;
        } catch (DecryptException) {
            return '';
        }
    }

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
