<?php

namespace App\Http\Controllers;

use App\Models\Proposal;
use App\Support\RingkasanProposal;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    /**
     * Tampilkan dasbor rekapitulasi penerima hibah.
     */
    public function index(Request $request): View
    {
        $ringkasan = new RingkasanProposal(Proposal::query()->get());

        $tahunBerjalan = $ringkasan->tahunBerjalan();
        $tahunTersedia = $ringkasan->tahunTersedia();
        $tahun = (int) $request->query('tahun', (string) $tahunBerjalan);

        if (! in_array($tahun, $tahunTersedia, true)) {
            $tahun = $tahunBerjalan;
        }

        $danaPerTahun = $ringkasan->danaPerTahun();
        $komposisiJenis = $ringkasan->komposisiJenis($tahun);
        $rencana = $ringkasan->rencanaDuaTahun();

        return view('dashboard', [
            'tahunAwal' => RingkasanProposal::TAHUN_AWAL,
            'tahunBerjalan' => $tahunBerjalan,
            'tahunTersedia' => $tahunTersedia,
            'tahun' => $tahun,
            'tahunRencana' => $ringkasan->tahunRencana(),
            'tanggal' => now()->locale('id')->translatedFormat('d F Y'),
            'totalPenerima' => $ringkasan->totalPenerima(),
            'totalPenyaluran' => $ringkasan->totalPenyaluran(),
            'totalDana' => $ringkasan->totalDana(),
            'totalCalon' => $ringkasan->totalCalon(),
            'progres' => $ringkasan->progresPenyaluran($tahun),
            'sebaranKecamatan' => $ringkasan->sebaranKecamatan($tahun),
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
