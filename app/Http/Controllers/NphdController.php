<?php

namespace App\Http\Controllers;

use Illuminate\View\View;

class NphdController extends Controller
{
    /**
     * Tampilkan halaman master NPHD.
     */
    public function index(): View
    {
        return view('nphd.index');
    }
}
