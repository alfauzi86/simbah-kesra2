<?php

namespace App\Http\Controllers;

use App\Support\ProposalPlaceholder;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProposalController extends Controller
{
    /**
     * Tampilkan daftar proposal hibah yang masuk.
     */
    public function index(Request $request, ProposalPlaceholder $proposal): View
    {
        $kataKunci = $request->query('q');
        $kataKunci = is_string($kataKunci)
            ? mb_substr(trim($kataKunci), 0, 100)
            : '';

        $daftarProposal = $proposal->cari($kataKunci);

        return view('proposal.index', [
            'daftarProposal' => $daftarProposal,
            'totalProposal' => $proposal->total(),
            'totalRab' => $proposal->totalRab(),
            'totalRabHasil' => (int) $daftarProposal->sum('nilai_rab'),
            'kataKunci' => $kataKunci,
            'tanggal' => now()->locale('id')->translatedFormat('d F Y'),
        ]);
    }

    /**
     * Tampilkan rincian satu proposal hibah.
     */
    public function show(ProposalPlaceholder $placeholder, int $proposal): View
    {
        $item = $placeholder->temukan($proposal);

        abort_if($item === null, 404);

        return view('proposal.show', [
            'proposal' => $item,
            'tanggal' => now()->locale('id')->translatedFormat('d F Y'),
        ]);
    }
}
