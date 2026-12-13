<?php

namespace App\Http\Controllers;

use Illuminate\View\View;

class ProposalController extends Controller
{
    /**
     * Tampilkan halaman data proposal.
     */
    public function index(): View
    {
        return view('proposal.index');
    }
}
