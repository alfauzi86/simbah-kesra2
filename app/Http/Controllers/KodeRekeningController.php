<?php

namespace App\Http\Controllers;

use App\Http\Requests\SimpanKodePerangkatDaerahRequest;
use App\Http\Requests\SimpanKodeRekeningBelanjaRequest;
use App\Http\Requests\StoreSubKegiatanRequest;
use App\Http\Requests\UpdateSubKegiatanRequest;
use App\Models\KodeRekening;
use App\Models\SubKegiatan;
use Illuminate\Http\RedirectResponse;

class KodeRekeningController extends Controller
{
    /**
     * Simpan kode perangkat daerah.
     */
    public function updateKodePerangkatDaerah(SimpanKodePerangkatDaerahRequest $request): RedirectResponse
    {
        $kodeRekening = KodeRekening::query()->firstOrNew();
        $kodeRekening->kode_perangkat_daerah = $request->validated('kode_perangkat_daerah');
        $kodeRekening->save();

        return redirect()
            ->route('nphd.index')
            ->withFragment('kode-rekening')
            ->with('status', 'Kode perangkat daerah berhasil disimpan.');
    }

    /**
     * Simpan kode rekening belanja.
     */
    public function updateKodeRekeningBelanja(SimpanKodeRekeningBelanjaRequest $request): RedirectResponse
    {
        $kodeRekening = KodeRekening::query()->firstOrNew();
        $kodeRekening->kode_rekening_belanja = $request->validated('kode_rekening_belanja');
        $kodeRekening->save();

        return redirect()
            ->route('nphd.index')
            ->withFragment('kode-rekening')
            ->with('status', 'Kode rekening belanja berhasil disimpan.');
    }

    /**
     * Simpan data sub kegiatan baru.
     */
    public function storeSubKegiatan(StoreSubKegiatanRequest $request): RedirectResponse
    {
        $subKegiatan = SubKegiatan::query()->create($request->validated());

        return redirect()
            ->route('nphd.index')
            ->withFragment('sub-kegiatan')
            ->with('status', 'Sub kegiatan "'.$subKegiatan->nama.'" berhasil ditambahkan.');
    }

    /**
     * Perbarui data sub kegiatan.
     */
    public function updateSubKegiatan(
        UpdateSubKegiatanRequest $request,
        SubKegiatan $subKegiatan,
    ): RedirectResponse {
        $subKegiatan->update($request->validated());

        return redirect()
            ->route('nphd.index')
            ->withFragment('sub-kegiatan')
            ->with('status', 'Sub kegiatan "'.$subKegiatan->nama.'" berhasil diperbarui.');
    }

    /**
     * Hapus data sub kegiatan.
     */
    public function destroySubKegiatan(SubKegiatan $subKegiatan): RedirectResponse
    {
        $nama = $subKegiatan->nama;
        $subKegiatan->delete();

        return redirect()
            ->route('nphd.index')
            ->withFragment('sub-kegiatan')
            ->with('status', 'Sub kegiatan "'.$nama.'" berhasil dihapus.');
    }
}
