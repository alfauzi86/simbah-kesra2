<?php

namespace App\Http\Controllers;

use App\Services\WilayahKediriService;
use Illuminate\Http\JsonResponse;

class WilayahController extends Controller
{
    /**
     * Ambil daftar desa/kelurahan untuk kecamatan terpilih.
     */
    public function desa(string $kode, WilayahKediriService $wilayah): JsonResponse
    {
        return response()->json([
            'data' => $wilayah->desa($kode),
        ]);
    }
}
