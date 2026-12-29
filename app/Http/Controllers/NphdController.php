<?php

namespace App\Http\Controllers;

use App\Http\Requests\SimpanKepalaBagianRequest;
use App\Models\KepalaBagian;
use App\Models\KodeRekening;
use App\Models\Pptk;
use App\Models\SubKegiatan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class NphdController extends Controller
{
    /**
     * Tampilkan halaman master NPHD beserta data kepala bagian.
     */
    public function index(Request $request): View
    {
        $kepalaBagian = KepalaBagian::query()->first();
        $modeEditKepalaBagian = $request->boolean('edit') || $kepalaBagian === null;
        $kodeRekening = KodeRekening::query()->first();
        $modeEditKode = $request->query('edit');

        return view('nphd.index', [
            'kepalaBagian' => $kepalaBagian,
            'modeEditKepalaBagian' => $modeEditKepalaBagian,
            'daftarPptk' => Pptk::query()->orderBy('nama')->orderBy('id')->get(),
            'kodeRekening' => $kodeRekening,
            'modeEditPerangkatDaerah' => $modeEditKode === 'perangkat-daerah',
            'modeEditRekeningBelanja' => $modeEditKode === 'belanja',
            'daftarSubKegiatan' => SubKegiatan::query()->orderBy('kode')->orderBy('id')->get(),
        ]);
    }

    /**
     * Simpan data kepala bagian.
     */
    public function storeKepalaBagian(SimpanKepalaBagianRequest $request): RedirectResponse
    {
        if (KepalaBagian::query()->exists()) {
            return redirect()
                ->route('nphd.index')
                ->with('galat', 'Data kepala bagian sudah tersimpan. Gunakan tombol Edit untuk mengubahnya.');
        }

        KepalaBagian::query()->create($request->validated());

        return redirect()
            ->route('nphd.index')
            ->with('status', 'Data kepala bagian berhasil disimpan.');
    }

    /**
     * Perbarui data kepala bagian.
     */
    public function updateKepalaBagian(
        SimpanKepalaBagianRequest $request,
        KepalaBagian $kepalaBagian,
    ): RedirectResponse {
        $kepalaBagian->update($request->validated());

        return redirect()
            ->route('nphd.index')
            ->with('status', 'Data kepala bagian berhasil diperbarui.');
    }
}
