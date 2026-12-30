<?php

namespace App\Http\Controllers;

use App\Models\Pptk;
use App\Models\Proposal;
use App\Models\SubKegiatan;
use App\Services\NphdDocumentService;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class NphdDocumentController extends Controller
{
    /**
     * Tampilkan atau unduh dokumen NPHD dalam format PDF.
     */
    public function show(
        Request $request,
        Proposal $proposal,
        NphdDocumentService $service,
    ): Response {
        $pptk = Pptk::query()->find($request->integer('pptk'));
        $subKegiatan = SubKegiatan::query()->find($request->integer('sub_kegiatan'));

        abort_if($pptk === null || $subKegiatan === null, 404);

        $kekurangan = $service->kekuranganData($proposal);

        if ($kekurangan !== []) {
            abort(422, 'Data NPHD belum lengkap: '.implode(', ', $kekurangan).'.');
        }

        $pdf = $service->buatPdf($proposal, $pptk, $subKegiatan);
        $namaBerkas = $service->namaBerkas($proposal);
        $disposisi = $request->boolean('unduh') ? 'attachment' : 'inline';

        return response($pdf, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Length' => (string) strlen($pdf),
            'Content-Disposition' => $disposisi.'; filename="'.$namaBerkas.'"',
            'Cache-Control' => 'no-store, no-cache, must-revalidate',
        ]);
    }
}
