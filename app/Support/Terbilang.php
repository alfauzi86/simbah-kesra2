<?php

namespace App\Support;

/**
 * Mengubah angka menjadi kata dalam bahasa Indonesia.
 */
class Terbilang
{
    /**
     * Satuan angka dasar.
     *
     * @var array<int, string>
     */
    private const SATUAN = [
        0 => 'nol',
        1 => 'satu',
        2 => 'dua',
        3 => 'tiga',
        4 => 'empat',
        5 => 'lima',
        6 => 'enam',
        7 => 'tujuh',
        8 => 'delapan',
        9 => 'sembilan',
        10 => 'sepuluh',
        11 => 'sebelas',
    ];

    /**
     * Ambil kata dasar angka dalam huruf kecil.
     */
    public static function kata(int $nilai): string
    {
        if ($nilai < 0) {
            return 'minus '.self::kata(-$nilai);
        }

        if ($nilai < 12) {
            return self::SATUAN[$nilai];
        }

        if ($nilai < 20) {
            return self::kata($nilai - 10).' belas';
        }

        if ($nilai < 100) {
            return self::kelompok($nilai, 10, 'puluh');
        }

        if ($nilai < 200) {
            return self::sambung('seratus', $nilai % 100);
        }

        if ($nilai < 1000) {
            return self::kelompok($nilai, 100, 'ratus');
        }

        if ($nilai < 2000) {
            return self::sambung('seribu', $nilai % 1000);
        }

        if ($nilai < 1_000_000) {
            return self::kelompok($nilai, 1000, 'ribu');
        }

        if ($nilai < 1_000_000_000) {
            return self::kelompok($nilai, 1_000_000, 'juta');
        }

        if ($nilai < 1_000_000_000_000) {
            return self::kelompok($nilai, 1_000_000_000, 'miliar');
        }

        return self::kelompok($nilai, 1_000_000_000_000, 'triliun');
    }

    /**
     * Versi kalimat: hanya huruf pertama yang dikapitalkan.
     */
    public static function kalimat(int $nilai): string
    {
        return ucfirst(self::kata($nilai));
    }

    /**
     * Versi kapital pada setiap awal kata.
     */
    public static function kapitalSetiapKata(int $nilai): string
    {
        return ucwords(self::kata($nilai));
    }

    /**
     * Gabungkan kata utama dengan sisa nilai bila ada.
     */
    private static function sambung(string $utama, int $sisa): string
    {
        return $sisa > 0 ? $utama.' '.self::kata($sisa) : $utama;
    }

    /**
     * Susun kelompok angka seperti "dua puluh", "lima ratus", "tiga ribu".
     */
    private static function kelompok(int $nilai, int $pembagi, string $satuan): string
    {
        $depan = intdiv($nilai, $pembagi);
        $sisa = $nilai % $pembagi;

        return self::sambung(self::kata($depan).' '.$satuan, $sisa);
    }
}
