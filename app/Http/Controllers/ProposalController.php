<?php

namespace App\Http\Controllers;

use App\Support\ProposalPlaceholder;
use Illuminate\View\View;

class ProposalController extends Controller
{
    /**
     * Tampilkan daftar proposal hibah yang masuk.
     */
    public function index(ProposalPlaceholder $proposal): View
    {
        return view('proposal.index', [
            'daftarProposal' => $proposal->semua(),
            'totalProposal' => $proposal->total(),
            'totalRab' => $proposal->totalRab(),
            'tanggal' => now()->locale('id')->translatedFormat('d F Y'),
        ]);
    }
}
