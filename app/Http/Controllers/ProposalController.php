<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreProposalRequest;
use App\Models\Proposal;
use App\Services\WilayahKediriService;
use App\Support\ProposalKelompok;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProposalController extends Controller
{
    /**
     * Tampilkan daftar proposal hibah yang masuk.
     */
    public function index(Request $request): View
    {
        $kataKunci = $request->query('q');
        $kataKunci = is_string($kataKunci)
            ? mb_substr(trim($kataKunci), 0, 100)
            : '';

        $daftarProposal = Proposal::query()
            ->cari($kataKunci)
            ->orderByDesc('tanggal_masuk')
            ->orderBy('nama_lembaga')
            ->get();

        $kelompok = new ProposalKelompok;
        $grup = $kelompok->bagi($daftarProposal);

        return view('proposal.index', [
            'grup' => $grup,
            'realisasiPerTahun' => $kelompok->perTahun($grup['realisasi']),
            'mendatangPerTahun' => $kelompok->perTahun($grup['mendatang'], false),
            'totalProposal' => Proposal::query()->count(),
            'totalRab' => (int) Proposal::query()->sum('nilai_rab'),
            'jumlahHasil' => $daftarProposal->count(),
            'totalRabHasil' => (int) $daftarProposal->sum('nilai_rab'),
            'kataKunci' => $kataKunci,
            'tahunAwal' => $kelompok->tahunAwal(),
            'tahunBerjalan' => $kelompok->tahunBerjalan(),
            'tahunAkhirRealisasi' => $kelompok->tahunAkhirRealisasi(),
            'tahunMendatang' => $kelompok->tahunMendatang(),
            'persentaseRealisasi' => $kelompok->persentaseRealisasi($grup['progres']),
            'tanggal' => now()->locale('id')->translatedFormat('d F Y'),
        ]);
    }

    /**
     * Tampilkan formulir input proposal hibah.
     */
    public function create(WilayahKediriService $wilayah): View
    {
        return view('proposal.create', [
            'kecamatan' => $wilayah->kecamatan(),
            'jenisLembaga' => Proposal::JENIS_LEMBAGA,
            'tahunAwal' => ProposalKelompok::TAHUN_AWAL,
            'tahunBerjalan' => (int) now()->year,
            'tanggalHariIni' => now()->toDateString(),
            'tanggal' => now()->locale('id')->translatedFormat('d F Y'),
        ]);
    }

    /**
     * Simpan proposal hibah baru.
     */
    public function store(StoreProposalRequest $request): RedirectResponse
    {
        $data = $request->validated();

        try {
            $proposal = Proposal::query()->create([
                ...$data,
                'progres' => 'Berkas Masuk',
            ]);
        } catch (QueryException $exception) {
            $existing = Proposal::query()->find(
                Proposal::normalisasiNomor((string) $request->input('nomor_skt_ijop')),
            );

            if ($existing === null) {
                throw $exception;
            }

            return back()
                ->withInput()
                ->withErrors([
                    'nomor_skt_ijop' => "Nomor SKT/IJOP sudah terdaftar dengan '{$existing->nama_lembaga}'.",
                ]);
        }

        return redirect()
            ->route('proposal.show', $proposal)
            ->with('status', "Proposal {$proposal->nama_lembaga} berhasil disimpan.");
    }

    /**
     * Periksa ketersediaan nomor SKT/IJOP sebelum form dikirim.
     */
    public function cekSkt(Request $request): JsonResponse
    {
        $nomor = Proposal::normalisasiNomor((string) $request->query('nomor_skt_ijop', ''));

        if ($nomor === '') {
            return response()->json(['terdaftar' => false]);
        }

        $proposal = Proposal::query()->find($nomor);

        return response()->json([
            'terdaftar' => $proposal !== null,
            'nama_lembaga' => $proposal?->nama_lembaga,
        ]);
    }

    /**
     * Tampilkan rincian satu proposal hibah.
     */
    public function show(Proposal $proposal): View
    {
        return view('proposal.show', [
            'proposal' => $proposal,
            'tanggal' => now()->locale('id')->translatedFormat('d F Y'),
        ]);
    }
}
