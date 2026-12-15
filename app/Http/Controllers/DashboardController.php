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
        $komposisiJenis = $hibah->komposisiJenis($tahun);
        $rencana = $hibah->rencanaDuaTahun();

        return view('dashboard', [
            'tahunAwal' => HibahPlaceholder::TAHUN_AWAL,
            'tahunBerjalan' => $tahunBerjalan,
            'tahunTersedia' => $tahunTersedia,
            'tahun' => $tahun,
            'tahunRencana' => $hibah->tahunRencana(),
            'tanggal' => now()->locale('id')->translatedFormat('d F Y'),
            'totalPenerima' => $hibah->totalPenerima(),
            'totalPenyaluran' => $hibah->totalPenyaluran(),
            'totalDana' => $hibah->totalDana(),
            // TODO: ganti dengan hitungan proposal saat modul proposal tersedia.
            'totalCalon' => $hibah->totalCalon(),
            'progres' => $hibah->progresPenyaluran($tahun),
            'sebaranKecamatan' => $hibah->sebaranKecamatan($tahun),
            'chart' => [
                'tahun' => array_map('strval', array_keys($danaPerTahun)),
                'dana' => array_values($danaPerTahun),
                'jenisLabels' => array_keys($komposisiJenis),
                'jenisData' => array_values(array_map(fn (array $item): int => $item['dana'], $komposisiJenis)),
                'rencana' => collect($rencana)
                    ->map(fn (array $item, int $tahunRencana) => [
                        'tahun' => $tahunRencana,
                        'proposal' => $item['proposal'],
                        'rab' => $item['rab'],
                    ])
                    ->values()
                    ->all(),
            ],
        ]);
    }
}
