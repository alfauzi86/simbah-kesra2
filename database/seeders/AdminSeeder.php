<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class AdminSeeder extends Seeder
{
    /**
     * Membuat akun administrator awal.
     *
     * Username akan dienkripsi oleh cast "encrypted" pada model User,
     * sedangkan password di-hash dengan bcrypt (cast "hashed").
     */
    public function run(): void
    {
        $username = (string) config('kesra.admin.username');
        $password = (string) config('kesra.admin.password');

        User::query()->updateOrCreate(
            ['username_hash' => User::hashUsername($username)],
            [
                'name' => (string) config('kesra.admin.name'),
                'username' => $username,
                'password' => $password,
                'role' => User::ROLE_ADMIN,
            ],
        );
    }
}
