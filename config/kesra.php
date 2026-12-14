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

    /*
    |--------------------------------------------------------------------------
    | Data Wilayah Kabupaten Kediri
    |--------------------------------------------------------------------------
    |
    | Sumber utama daftar kecamatan dan desa adalah API wilayah Indonesia.
    | Daftar kecamatan cadangan dipakai agar form tetap dapat dibuka ketika
    | layanan API sedang tidak dapat diakses.
    |
    */

    'wilayah' => [
        'kecamatan_url' => env(
            'KESRA_KECAMATAN_API',
            'https://www.emsifa.com/api-wilayah-indonesia/api/districts/3506.json',
        ),
        'desa_url' => env(
            'KESRA_DESA_API',
            'https://www.emsifa.com/api-wilayah-indonesia/api/villages/%s.json',
        ),
        'cache_ttl' => (int) env('KESRA_WILAYAH_CACHE_TTL', 86400),
        'kecamatan_fallback' => [
            ['kode' => '3506010', 'nama' => 'Mojo'],
            ['kode' => '3506020', 'nama' => 'Semen'],
            ['kode' => '3506030', 'nama' => 'Ngadiluwih'],
            ['kode' => '3506040', 'nama' => 'Kras'],
            ['kode' => '3506050', 'nama' => 'Ringinrejo'],
            ['kode' => '3506060', 'nama' => 'Kandat'],
            ['kode' => '3506070', 'nama' => 'Wates'],
            ['kode' => '3506080', 'nama' => 'Ngancar'],
            ['kode' => '3506090', 'nama' => 'Plosoklaten'],
            ['kode' => '3506100', 'nama' => 'Gurah'],
            ['kode' => '3506110', 'nama' => 'Puncu'],
            ['kode' => '3506120', 'nama' => 'Kepung'],
            ['kode' => '3506130', 'nama' => 'Kandangan'],
            ['kode' => '3506140', 'nama' => 'Pare'],
            ['kode' => '3506141', 'nama' => 'Badas'],
            ['kode' => '3506150', 'nama' => 'Kunjang'],
            ['kode' => '3506160', 'nama' => 'Plemahan'],
            ['kode' => '3506170', 'nama' => 'Purwoasri'],
            ['kode' => '3506180', 'nama' => 'Papar'],
            ['kode' => '3506190', 'nama' => 'Pagu'],
            ['kode' => '3506191', 'nama' => 'Kayen Kidul'],
            ['kode' => '3506200', 'nama' => 'Gampengrejo'],
            ['kode' => '3506201', 'nama' => 'Ngasem'],
            ['kode' => '3506210', 'nama' => 'Banyakan'],
            ['kode' => '3506220', 'nama' => 'Grogol'],
            ['kode' => '3506230', 'nama' => 'Tarokan'],
        ],
    ],

];
