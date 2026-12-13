<?php

namespace App\Http\Controllers;

use App\Support\HibahPlaceholder;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    /**
     * Tampilkan dasbor rekapitulasi penerima hibah.
     */
    public function index(Request $request, HibahPlaceholder $hibah): View
    {
        $tahunBerjalan = $hibah->tahunBerjalan();
        $tahunTersedia = $hibah->tahunTersedia();
        $tahun = (int) $request->query('tahun', (string) $tahunBerjalan);

        if (! in_array($tahun, $tahunTersedia, true)) {
            $tahun = $tahunBerjalan;
        }

        $danaPerTahun = $hibah->danaPerTahun();
        $komposisi = $hibah->komposisiKategori();

        return view('dashboard', [
            'tahunAwal' => HibahPlaceholder::TAHUN_AWAL,
            'tahunBerjalan' => $tahunBerjalan,
            'tahunTersedia' => $tahunTersedia,
            'tahun' => $tahun,
            'tahunCalon' => $hibah->tahunCalon(),
            'tanggal' => now()->locale('id')->translatedFormat('d F Y'),
            'penerima' => $hibah->penyaluran($tahun),
            'totalDanaTahun' => $hibah->totalDana($tahun),
            'totalPenerima' => $hibah->totalPenerima(),
            'totalPenyaluran' => $hibah->totalPenyaluran(),
            'totalDana' => $hibah->totalDana(),
            'totalCalon' => $hibah->totalCalon(),
            'calonPerTahun' => $hibah->calonPerTahun(),
            'totalDanaCalon' => collect($hibah->tahunCalon())
                ->mapWithKeys(fn (int $tahunUsulan) => [$tahunUsulan => $hibah->totalDanaCalon($tahunUsulan)]),
            'chart' => [
                'tahun' => array_map('strval', array_keys($danaPerTahun)),
                'dana' => array_values($danaPerTahun),
                'kategoriLabels' => array_keys($komposisi),
                'kategoriData' => array_values($komposisi),
            ],
        ]);
    }
}
