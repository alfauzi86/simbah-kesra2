<?php

namespace Tests\Unit;

use App\Support\Terbilang;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class TerbilangTest extends TestCase
{
    /**
     * @return array<string, array{0: int, 1: string}>
     */
    public static function nilaiTerbilang(): array
    {
        return [
            'nol' => [0, 'nol'],
            'satu' => [1, 'satu'],
            'sebelas' => [11, 'sebelas'],
            'lima belas' => [15, 'lima belas'],
            'dua puluh satu' => [21, 'dua puluh satu'],
            'seratus satu' => [101, 'seratus satu'],
            'seribu' => [1000, 'seribu'],
            'seribu lima ratus' => [1500, 'seribu lima ratus'],
            'tahun' => [2026, 'dua ribu dua puluh enam'],
            'lima puluh juta' => [50_000_000, 'lima puluh juta'],
            'satu miliar' => [1_000_000_000, 'satu miliar'],
        ];
    }

    #[DataProvider('nilaiTerbilang')]
    public function test_kata_mengubah_angka_menjadi_kata(int $nilai, string $kata): void
    {
        $this->assertSame($kata, Terbilang::kata($nilai));
    }

    public function test_kalimat_mengkapkan_huruf_awal_saja(): void
    {
        $this->assertSame('Empat puluh lima juta', Terbilang::kalimat(45_000_000));
    }

    public function test_kapital_setiap_kata(): void
    {
        $this->assertSame('Lima Puluh Juta', Terbilang::kapitalSetiapKata(50_000_000));
    }
}
