<?php

namespace App\Http\Controllers;

use App\Http\Requests\SimpanBendaharaRequest;
use App\Http\Requests\SimpanKepalaBagianRequest;
use App\Models\Bendahara;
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
        $bendahara = Bendahara::query()->first();
        $modeEditBendahara = $modeEditKode === 'bendahara' || $bendahara === null;

        return view('nphd.index', [
            'kepalaBagian' => $kepalaBagian,
            'modeEditKepalaBagian' => $modeEditKepalaBagian,
            'daftarPptk' => Pptk::query()->orderBy('nama')->orderBy('id')->get(),
            'bendahara' => $bendahara,
            'modeEditBendahara' => $modeEditBendahara,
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

    /**
     * Simpan data bendahara pengeluaran pembantu.
     */
    public function storeBendahara(SimpanBendaharaRequest $request): RedirectResponse
    {
        if (Bendahara::query()->exists()) {
            return redirect()
                ->route('nphd.index')
                ->withFragment('bendahara')
                ->with('galat', 'Data bendahara pengeluaran pembantu sudah tersimpan. Gunakan tombol Edit untuk mengubahnya.');
        }

        Bendahara::query()->create($request->validated());

        return redirect()
            ->route('nphd.index')
            ->withFragment('bendahara')
            ->with('status', 'Data bendahara pengeluaran pembantu berhasil disimpan.');
    }

    /**
     * Perbarui data bendahara pengeluaran pembantu.
     */
    public function updateBendahara(
        SimpanBendaharaRequest $request,
        Bendahara $bendahara,
    ): RedirectResponse {
        $bendahara->update($request->validated());

        return redirect()
            ->route('nphd.index')
            ->withFragment('bendahara')
            ->with('status', 'Data bendahara pengeluaran pembantu berhasil diperbarui.');
    }
}
