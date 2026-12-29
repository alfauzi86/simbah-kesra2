<?php

namespace App\Http\Controllers;

use App\Http\Requests\StorePptkRequest;
use App\Http\Requests\UpdatePptkRequest;
use App\Models\Pptk;
use Illuminate\Http\RedirectResponse;

class PptkController extends Controller
{
    /**
     * Simpan data PPTK baru.
     */
    public function store(StorePptkRequest $request): RedirectResponse
    {
        $pptk = Pptk::query()->create($request->validated());

        return redirect()
            ->route('nphd.index')
            ->withFragment('pptk')
            ->with('status', 'Data PPTK "'.$pptk->nama.'" berhasil ditambahkan.');
    }

    /**
     * Perbarui data PPTK.
     */
    public function update(UpdatePptkRequest $request, Pptk $pptk): RedirectResponse
    {
        $pptk->update($request->validated());

        return redirect()
            ->route('nphd.index')
            ->withFragment('pptk')
            ->with('status', 'Data PPTK "'.$pptk->nama.'" berhasil diperbarui.');
    }

    /**
     * Hapus data PPTK.
     */
    public function destroy(Pptk $pptk): RedirectResponse
    {
        $nama = $pptk->nama;
        $pptk->delete();

        return redirect()
            ->route('nphd.index')
            ->withFragment('pptk')
            ->with('status', 'Data PPTK "'.$nama.'" berhasil dihapus.');
    }
}
