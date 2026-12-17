<?php

namespace App\Services;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

class WilayahKediriService
{
    /**
     * Daftar kecamatan di Kabupaten Kediri (kode wilayah 3506).
     *
     * @return Collection<int, array{kode: string, nama: string}>
     */
    public function kecamatan(): Collection
    {
        $kunci = 'kesra.wilayah.kecamatan.3506';
        $tersimpan = Cache::get($kunci);

        if (is_array($tersimpan)) {
            return $this->urutkanKecamatan(collect($tersimpan));
        }

        $daftar = $this->ambilKecamatan();
        Cache::put($kunci, $daftar->all(), now()->addSeconds((int) config('kesra.wilayah.cache_ttl', 86400)));

        return $this->urutkanKecamatan($daftar);
    }

    /**
     * Urutkan daftar kecamatan menurut abjad nama.
     *
     * @param  Collection<int, array{kode: string, nama: string}>  $daftar
     * @return Collection<int, array{kode: string, nama: string}>
     */
    private function urutkanKecamatan(Collection $daftar): Collection
    {
        return $daftar
            ->sortBy('nama', SORT_NATURAL | SORT_FLAG_CASE)
            ->values();
    }

    /**
     * Daftar desa/kelurahan berdasarkan kode kecamatan.
     *
     * @return Collection<int, array{kode: string, nama: string}>
     */
    public function desa(string $kodeKecamatan): Collection
    {
        $kodeKecamatan = trim($kodeKecamatan);

        if (! preg_match('/^3506\d{3}$/', $kodeKecamatan)) {
            return collect();
        }

        $kunci = 'kesra.wilayah.desa.'.$kodeKecamatan;
        $tersimpan = Cache::get($kunci);

        if (is_array($tersimpan)) {
            return collect($tersimpan);
        }

        $daftar = $this->ambilDesa($kodeKecamatan);

        if ($daftar->isNotEmpty()) {
            Cache::put($kunci, $daftar->all(), now()->addSeconds((int) config('kesra.wilayah.cache_ttl', 86400)));
        }

        return $daftar;
    }

    /**
     * @return Collection<int, array{kode: string, nama: string}>
     */
    private function ambilKecamatan(): Collection
    {
        try {
            $response = Http::timeout(8)
                ->retry(2, 200)
                ->acceptJson()
                ->get((string) config('kesra.wilayah.kecamatan_url'));

            if (! $response->successful()) {
                throw new RuntimeException('API kecamatan mengembalikan status '.$response->status().'.');
            }

            $daftar = collect($response->json())
                ->map(fn (array $item): array => [
                    'kode' => (string) ($item['id'] ?? ''),
                    'nama' => Str::title(Str::lower((string) ($item['name'] ?? ''))),
                ])
                ->filter(fn (array $item): bool => $item['kode'] !== '' && $item['nama'] !== '')
                ->values();

            if ($daftar->isEmpty()) {
                throw new RuntimeException('API kecamatan tidak mengembalikan data.');
            }

            return $daftar;
        } catch (Throwable $exception) {
            report($exception);

            return $this->kecamatanCadangan();
        }
    }

    /**
     * @return Collection<int, array{kode: string, nama: string}>
     */
    private function ambilDesa(string $kodeKecamatan): Collection
    {
        try {
            $url = sprintf((string) config('kesra.wilayah.desa_url'), $kodeKecamatan);

            $response = Http::timeout(8)
                ->retry(2, 200)
                ->acceptJson()
                ->get($url);

            if (! $response->successful()) {
                throw new RuntimeException('API desa mengembalikan status '.$response->status().'.');
            }

            return collect($response->json())
                ->map(fn (array $item): array => [
                    'kode' => (string) ($item['id'] ?? ''),
                    'nama' => Str::title(Str::lower((string) ($item['name'] ?? ''))),
                ])
                ->filter(fn (array $item): bool => $item['kode'] !== '' && $item['nama'] !== '')
                ->values();
        } catch (Throwable $exception) {
            report($exception);

            return collect();
        }
    }

    /**
     * @return Collection<int, array{kode: string, nama: string}>
     */
    private function kecamatanCadangan(): Collection
    {
        return collect(config('kesra.wilayah.kecamatan_fallback', []))
            ->map(fn (array $item): array => [
                'kode' => (string) $item['kode'],
                'nama' => (string) $item['nama'],
            ])
            ->values();
    }
}
