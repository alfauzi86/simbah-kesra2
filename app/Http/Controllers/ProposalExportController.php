<?php

namespace App\Http\Controllers;

use App\Models\Proposal;
use App\Services\ProposalExportService;
use App\Support\ProposalKelompok;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class ProposalExportController extends Controller
{
    /**
     * Unduh proposal sesuai kategori tab yang dipilih dalam format CSV/XLSX.
     */
    public function export(Request $request, string $format, ProposalExportService $service): Response
    {
        $kategori = $request->query('kategori');
        $kategori = is_string($kategori) ? $kategori : '';

        if (! array_key_exists($kategori, ProposalKelompok::KELOMPOK)) {
            abort(404);
        }

        $kataKunci = $request->query('q');
        $kataKunci = is_string($kataKunci)
            ? mb_substr(trim($kataKunci), 0, 100)
            : '';

        $tahun = $request->query('tahun');
        $tahun = is_string($tahun) && preg_match('/^\d{4}$/', $tahun) === 1
            ? (int) $tahun
            : null;

        if (! in_array($kategori, ['mendatang', 'realisasi'], true)) {
            $tahun = null;
        }

        $daftarProposal = Proposal::query()
            ->cari($kataKunci)
            ->orderByDesc('tanggal_masuk')
            ->orderByDesc('created_at')
            ->orderBy('id')
            ->get();

        $kelompok = new ProposalKelompok;
        $daftar = $kelompok->bagi($daftarProposal)[$kategori];

        if ($tahun !== null) {
            $daftar = $daftar
                ->filter(fn (Proposal $proposal): bool => $proposal->tahunProposal() === $tahun)
                ->values();
        }

        $judul = ProposalKelompok::KELOMPOK[$kategori]['judul'];
        $isi = $format === 'csv'
            ? $service->csv($daftar)
            : $service->xlsx($daftar, $judul);

        return response($isi, 200, [
            'Content-Type' => $format === 'csv'
                ? 'text/csv; charset=UTF-8'
                : 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="'.$service->namaBerkas($kategori, $tahun, $format).'"',
        ]);
    }
}
