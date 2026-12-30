<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateNikKetuaRequest;
use App\Models\Lembaga;
use App\Models\Proposal;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class LembagaController extends Controller
{
    /**
     * Tampilkan daftar lembaga pemohon hibah beserta jumlah proposalnya.
     */
    public function index(Request $request): View
    {
        $kataKunci = $request->query('q');
        $kataKunci = is_string($kataKunci)
            ? mb_substr(trim($kataKunci), 0, 100)
            : '';

        $daftarLembaga = Lembaga::query()
            ->withCount('proposals')
            ->cari($kataKunci)
            ->orderBy('nama_lembaga')
            ->orderBy('nomor_skt_ijop')
            ->get();

        $totalRab = (int) Proposal::query()->sum('nilai_rab');

        return view('lembaga.index', [
            'daftarLembaga' => $daftarLembaga,
            'totalLembaga' => Lembaga::query()->count(),
            'totalProposal' => Proposal::query()->count(),
            'totalRab' => $totalRab,
            'jumlahHasil' => $daftarLembaga->count(),
            'totalRabHasil' => (int) Proposal::query()
                ->whereIn('nomor_skt_ijop', $daftarLembaga->pluck('nomor_skt_ijop'))
                ->sum('nilai_rab'),
            'kataKunci' => $kataKunci,
            'tanggal' => now()->locale('id')->translatedFormat('d F Y'),
        ]);
    }

    /**
     * Tampilkan detail lembaga beserta ringkasan dan riwayat proposalnya.
     */
    public function show(Lembaga $lembaga): View
    {
        $proposals = $lembaga->proposals()
            ->without('lembaga')
            ->orderByDesc('tanggal_masuk')
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->get();

        $proposalRealisasi = $proposals->where('progres', 'Realisasi');

        return view('lembaga.show', [
            'lembaga' => $lembaga,
            'proposals' => $proposals,
            'jumlahProposal' => $proposals->count(),
            'totalRab' => (int) $proposals->sum('nilai_rab'),
            'jumlahRealisasi' => $proposalRealisasi->count(),
            'totalRealisasi' => (int) $proposalRealisasi->sum(
                fn (Proposal $proposal): int => $proposal->nilaiRealisasiEfektif(),
            ),
            'jumlahDiproses' => $proposals->count() - $proposalRealisasi->count(),
            'proposalTerakhir' => $proposals->first(),
            'tanggal' => now()->locale('id')->translatedFormat('d F Y'),
        ]);
    }

    /**
     * Simpan NIK ketua lembaga.
     */
    public function updateNikKetua(UpdateNikKetuaRequest $request, Lembaga $lembaga): RedirectResponse
    {
        $lembaga->update([
            'nik_ketua' => $request->validated('nik_ketua'),
        ]);

        return back()->with('status', 'NIK ketua lembaga berhasil disimpan.');
    }
}
