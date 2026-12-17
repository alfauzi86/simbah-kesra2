<?php

namespace App\Http\Controllers;

use App\Exceptions\ProposalImportException;
use App\Http\Requests\ImportProposalRequest;
use App\Services\ProposalImportService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Response;

class ProposalImportController extends Controller
{
    /**
     * Proses impor proposal massal dari berkas CSV/XLSX.
     */
    public function store(ImportProposalRequest $request, ProposalImportService $service): RedirectResponse
    {
        $tahun = (int) $request->validated('tahun');

        try {
            $hasil = $service->impor($request->file('file'), $tahun);
        } catch (ProposalImportException $exception) {
            return redirect()
                ->route('proposal.create')
                ->withInput([
                    '_form' => 'import',
                    'tahun' => (string) $tahun,
                ])
                ->with('import_errors', $exception->rincian());
        }

        return redirect()
            ->route('proposal.index')
            ->with('status', "Berhasil mengimpor {$hasil['jumlah']} proposal untuk tahun {$hasil['tahun']}.");
    }

    /**
     * Unduh template impor dalam format CSV atau XLSX.
     */
    public function template(string $format, ProposalImportService $service): Response
    {
        if ($format === 'csv') {
            return response($service->templateCsv(), 200, [
                'Content-Type' => 'text/csv; charset=UTF-8',
                'Content-Disposition' => 'attachment; filename="template-import-proposal.csv"',
            ]);
        }

        if ($format === 'xlsx') {
            return response($service->templateXlsx(), 200, [
                'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                'Content-Disposition' => 'attachment; filename="template-import-proposal.xlsx"',
            ]);
        }

        abort(404);
    }
}
