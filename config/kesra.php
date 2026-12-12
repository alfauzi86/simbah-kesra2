<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Akun Administrator Awal
    |--------------------------------------------------------------------------
    |
    | Nilai-nilai ini dipakai oleh AdminSeeder saat pertama kali membuat akun
    | administrator. Ubah melalui .env sebelum menjalankan seeder.
    |
    */

    'admin' => [
        'name' => env('ADMIN_NAME', 'Administrator'),
        'username' => env('ADMIN_USERNAME', 'admin@kesra'),
        'password' => env('ADMIN_PASSWORD', 'hibah@kesra86'),
    ],

];
