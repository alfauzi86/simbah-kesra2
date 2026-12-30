<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreProposalRequest;
use App\Models\Lembaga;
use App\Models\Pptk;
use App\Models\Proposal;
use App\Models\SubKegiatan;
use App\Services\NphdDocumentService;
use App\Services\WilayahKediriService;
use App\Support\AturanProposal;
use App\Support\ProposalKelompok;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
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
            ->orderByDesc('created_at')
            ->orderBy('id')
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
        $nomorLama = Lembaga::normalisasiNomor((string) old('nomor_skt_ijop', ''));
        $lembagaTerdaftar = $nomorLama !== '' ? Lembaga::query()->find($nomorLama) : null;

        return view('proposal.create', [
            'kecamatan' => $wilayah->kecamatan(),
            'jenisLembaga' => Lembaga::JENIS_LEMBAGA,
            'lembagaTerdaftar' => $lembagaTerdaftar,
            'tahunAwal' => ProposalKelompok::TAHUN_AWAL,
            'tahunBerjalan' => (int) now()->year,
            'tanggalHariIni' => now()->toDateString(),
            'tanggal' => now()->locale('id')->translatedFormat('d F Y'),
        ]);
    }

    /**
     * Simpan proposal hibah baru sekaligus mendaftarkan lembaga baru bila
     * nomor SKT/IJOP belum terdaftar.
     */
    public function store(StoreProposalRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $nomorSkt = Lembaga::normalisasiNomor((string) $data['nomor_skt_ijop']);

        $proposal = DB::transaction(function () use ($data, $nomorSkt, $request): Proposal {
            $lembaga = Lembaga::query()->find($nomorSkt);

            if ($lembaga === null) {
                $lembaga = Lembaga::query()->create([
                    'nomor_skt_ijop' => $nomorSkt,
                    ...array_intersect_key($data, array_flip(AturanProposal::FIELD_LEMBAGA)),
                ]);
            }

            $proposal = Proposal::query()->create([
                'nomor_skt_ijop' => $lembaga->nomor_skt_ijop,
                'nomor_proposal' => $data['nomor_proposal'],
                'tanggal_proposal' => $data['tanggal_proposal'],
                'tanggal_masuk' => $data['tanggal_masuk'],
                'rekomendasi' => $data['rekomendasi'] ?? null,
                'nilai_rab' => $data['nilai_rab'],
                'peruntukan' => $data['peruntukan'],
                'pengirim' => $data['pengirim'] ?? null,
                'penerima' => $data['penerima'] ?? null,
                'progres' => 'Berkas Masuk',
            ]);

            $proposal->catatRiwayatProgres(
                'Berkas Masuk',
                $data['tanggal_masuk'] ?? null,
                null,
                $request->user(),
            );

            return $proposal;
        });

        return redirect()
            ->route('proposal.show', $proposal)
            ->with('status', "Proposal {$proposal->nama_lembaga} berhasil disimpan.");
    }

    /**
     * Periksa apakah nomor SKT/IJOP sudah terdaftar sebagai lembaga.
     * Jika sudah, kembalikan data lembaga untuk mengisi dan mengunci field.
     */
    public function cekSkt(Request $request): JsonResponse
    {
        $nomor = Lembaga::normalisasiNomor((string) $request->query('nomor_skt_ijop', ''));

        if ($nomor === '') {
            return response()->json(['terdaftar' => false]);
        }

        $lembaga = Lembaga::query()->find($nomor);

        if ($lembaga === null) {
            return response()->json(['terdaftar' => false]);
        }

        return response()->json([
            'terdaftar' => true,
            'nama_lembaga' => $lembaga->nama_lembaga,
            'lembaga' => [
                'nomor_skt_ijop' => $lembaga->nomor_skt_ijop,
                'nama_lembaga' => $lembaga->nama_lembaga,
                'jenis' => $lembaga->jenis,
                'ketua' => $lembaga->ketua,
                'nomor_hp' => $lembaga->nomor_hp,
                'alamat' => $lembaga->alamat,
                'kecamatan' => $lembaga->kecamatan,
                'desa' => $lembaga->desa,
                'nomor_rekening_bank_jatim' => $lembaga->nomor_rekening_bank_jatim,
            ],
        ]);
    }

    /**
     * Tampilkan rincian satu proposal hibah.
     */
    public function show(Proposal $proposal, NphdDocumentService $nphdDocument): View
    {
        $proposal->load('riwayatProgres');

        return view('proposal.show', [
            'proposal' => $proposal,
            'tanggal' => now()->locale('id')->translatedFormat('d F Y'),
            'kekuranganNphd' => $nphdDocument->kekuranganData($proposal),
            'daftarPptkNphd' => Pptk::query()->orderBy('nama')->orderBy('id')->get(),
            'daftarSubKegiatanNphd' => SubKegiatan::query()->orderBy('kode')->orderBy('id')->get(),
        ]);
    }

    /**
     * Perbarui tahap progres proposal yang dipilih admin.
     */
    public function updateProgres(Request $request, Proposal $proposal): RedirectResponse
    {
        $tahapDokumen = array_keys(Proposal::PROGRES_NOMOR);
        $tahapDipilih = (string) $request->input('progres');
        $tahapSurvey = $tahapDipilih === 'Survey Lokasi';
        $tahapDiusulkan = $tahapDipilih === 'Diusulkan';
        $tindakLanjutSurvey = $tahapSurvey
            ? trim((string) $request->input('tindak_lanjut_survey', ''))
            : '';
        $alasanSurveyDitolak = $tahapSurvey && $tindakLanjutSurvey === 'ditolak'
            ? trim((string) $request->input('alasan_survey_ditolak', ''))
            : '';
        $tahunDiusulkan = $tahapDiusulkan
            ? trim((string) $request->input('tahun_diusulkan', ''))
            : '';
        $perluNilaiRealisasi = Proposal::memerlukanNilaiRealisasi($tahapDipilih);
        $nilaiRealisasi = preg_replace('/\D+/', '', (string) $request->input('nilai_realisasi', ''));
        $nilaiRealisasiKosong = $nilaiRealisasi === '';
        $wajibNilaiRealisasi = $perluNilaiRealisasi
            && ($tahapDipilih === 'Diusulkan' || ($nilaiRealisasiKosong && $proposal->nilai_realisasi === null));

        $urutanTahap = array_keys(Proposal::PROGRES);
        $indeksSurvey = array_search('Survey Lokasi', $urutanTahap, true);
        $indeksTahapDipilih = array_search($tahapDipilih, $urutanTahap, true);

        // Pengguna non-admin hanya boleh mengelola progres sampai Survey Lokasi.
        if (! $request->user()?->isAdmin()) {
            $indeksTahapSaatIni = array_search($proposal->progres, $urutanTahap, true);

            if (
                $indeksTahapSaatIni !== false
                && $indeksSurvey !== false
                && $indeksTahapSaatIni > $indeksSurvey
            ) {
                throw ValidationException::withMessages([
                    'progres' => 'Progres proposal yang sudah melewati Survey Lokasi hanya dapat diubah oleh admin.',
                ]);
            }

            if (
                $indeksTahapDipilih !== false
                && $indeksSurvey !== false
                && $indeksTahapDipilih > $indeksSurvey
            ) {
                throw ValidationException::withMessages([
                    'progres' => 'Anda hanya dapat mengubah progres hingga tahap Survey Lokasi.',
                ]);
            }
        }

        $request->merge([
            'nilai_realisasi' => $nilaiRealisasiKosong ? null : (int) $nilaiRealisasi,
            'tindak_lanjut_survey' => $tindakLanjutSurvey !== '' ? $tindakLanjutSurvey : null,
            'alasan_survey_ditolak' => $alasanSurveyDitolak !== '' ? $alasanSurveyDitolak : null,
            'tahun_diusulkan' => $tahunDiusulkan !== '' ? $tahunDiusulkan : null,
        ]);

        $data = $request->validate([
            'progres' => ['required', 'string', Rule::in(array_keys(Proposal::PROGRES))],
            'tanggal' => ['required', 'date'],
            'nomor' => [
                Rule::requiredIf(fn (): bool => in_array($tahapDipilih, $tahapDokumen, true)),
                'nullable',
                'string',
                'max:100',
            ],
            'nilai_realisasi' => [
                Rule::requiredIf(fn (): bool => $wajibNilaiRealisasi),
                'nullable',
                'integer',
                'min:1',
                'max:999999999999',
            ],
            'tindak_lanjut_survey' => [
                Rule::requiredIf(fn (): bool => $tahapSurvey),
                'nullable',
                'string',
                Rule::in(array_keys(Proposal::TINDAK_LANJUT_SURVEY)),
            ],
            'alasan_survey_ditolak' => [
                Rule::requiredIf(fn (): bool => $tahapSurvey && $tindakLanjutSurvey === 'ditolak'),
                'nullable',
                'string',
                'max:1000',
            ],
            'tahun_diusulkan' => [
                Rule::requiredIf(fn (): bool => $tahapDiusulkan),
                'nullable',
                'integer',
                Rule::in(Proposal::pilihanTahunDiusulkan()),
            ],
        ], [
            'progres.required' => 'Tahap progres wajib dipilih.',
            'progres.in' => 'Tahap progres tidak valid.',
            'tanggal.required' => 'Tanggal progres wajib diisi.',
            'tanggal.date' => 'Tanggal progres tidak valid.',
            'nomor.required' => 'Nomor :attribute wajib diisi.',
            'nomor.string' => 'Nomor :attribute harus berupa teks.',
            'nomor.max' => 'Nomor :attribute maksimal 100 karakter.',
            'nilai_realisasi.required' => 'Nilai hibah/realisasi wajib diisi.',
            'nilai_realisasi.integer' => 'Nilai hibah/realisasi harus berupa angka.',
            'nilai_realisasi.min' => 'Nilai hibah/realisasi harus lebih dari nol.',
            'nilai_realisasi.max' => 'Nilai hibah/realisasi terlalu besar.',
            'tindak_lanjut_survey.required' => 'Tindak lanjut survey lokasi wajib dipilih.',
            'tindak_lanjut_survey.in' => 'Tindak lanjut survey lokasi tidak valid.',
            'alasan_survey_ditolak.required' => 'Alasan ditolak wajib diisi.',
            'alasan_survey_ditolak.max' => 'Alasan ditolak maksimal 1000 karakter.',
            'tahun_diusulkan.required' => 'Tahun penempatan proposal wajib dipilih.',
            'tahun_diusulkan.integer' => 'Tahun penempatan proposal tidak valid.',
            'tahun_diusulkan.in' => 'Tahun penempatan proposal tidak valid.',
        ], [
            'nomor' => $tahapDipilih,
            'nilai_realisasi' => 'nilai hibah/realisasi',
            'tahun_diusulkan' => 'tahun penempatan',
        ]);

        $indeksTahapBaru = array_search($data['progres'], $urutanTahap, true);
        $indeksTahapLama = array_search($proposal->progres, $urutanTahap, true);
        $indeksMulaiNilai = array_search('Diusulkan', $urutanTahap, true);

        if (
            $proposal->surveyLokasiDitolak()
            && $indeksTahapBaru !== false
            && $indeksSurvey !== false
            && $indeksTahapBaru > $indeksSurvey
        ) {
            throw ValidationException::withMessages([
                'progres' => 'Progres tidak dapat dilanjutkan karena survey lokasi ditolak.',
            ]);
        }

        if ($tahapDiusulkan && ! ($proposal->lembaga?->bebasAturanBerurutan() ?? false)) {
            $tahunDipilih = (int) $data['tahun_diusulkan'];
            $tahunBentrok = Proposal::tahunBerurutanBentrok(
                (string) $proposal->nomor_skt_ijop,
                $tahunDipilih,
                (int) $proposal->getKey(),
            );

            if ($tahunBentrok !== null) {
                throw ValidationException::withMessages([
                    'tahun_diusulkan' => "Lembaga ini sudah menerima dana hibah pada tahun {$tahunBentrok}. Hibah tidak dapat diberikan secara berurutan pada tahun {$tahunDipilih}.",
                ]);
            }
        }

        $perubahan = [
            'progres' => $data['progres'],
            Proposal::PROGRES_TANGGAL[$data['progres']] => Carbon::parse($data['tanggal'])->toDateString(),
        ];

        if ($tahapSurvey) {
            $perubahan['tindak_lanjut_survey'] = $data['tindak_lanjut_survey'];
            $perubahan['alasan_survey_ditolak'] = $data['tindak_lanjut_survey'] === 'ditolak'
                ? trim((string) $data['alasan_survey_ditolak'])
                : null;
        }

        if ($tahapDiusulkan) {
            $perubahan['tahun_diusulkan'] = (int) $data['tahun_diusulkan'];
        }

        if (isset(Proposal::PROGRES_NOMOR[$data['progres']])) {
            $perubahan[Proposal::PROGRES_NOMOR[$data['progres']]] = trim((string) $data['nomor']);
        }

        if ($perluNilaiRealisasi) {
            if (! $nilaiRealisasiKosong) {
                $perubahan['nilai_realisasi'] = (int) $data['nilai_realisasi'];
            }
        } elseif (
            $indeksTahapBaru !== false
            && $indeksTahapLama !== false
            && $indeksMulaiNilai !== false
            && $indeksTahapBaru < $indeksMulaiNilai
            && $indeksTahapLama >= $indeksMulaiNilai
        ) {
            $perubahan['nilai_realisasi'] = null;
        }

        if ($indeksTahapLama !== false && $indeksTahapBaru !== false && $indeksTahapBaru < $indeksTahapLama) {
            foreach (array_slice($urutanTahap, $indeksTahapBaru + 1) as $tahapSesudah) {
                $perubahan[Proposal::PROGRES_TANGGAL[$tahapSesudah]] = null;

                if (isset(Proposal::PROGRES_NOMOR[$tahapSesudah])) {
                    $perubahan[Proposal::PROGRES_NOMOR[$tahapSesudah]] = null;
                }
            }

            if ($indeksSurvey !== false && $indeksTahapBaru < $indeksSurvey) {
                $perubahan['tindak_lanjut_survey'] = null;
                $perubahan['alasan_survey_ditolak'] = null;
            }

            if ($indeksMulaiNilai !== false && $indeksTahapBaru < $indeksMulaiNilai) {
                $perubahan['tahun_diusulkan'] = null;
            }
        }

        $tahapSebelumnya = $proposal->progres;

        DB::transaction(function () use ($proposal, $perubahan, $data, $tahapSebelumnya, $request): void {
            $proposal->update($perubahan);

            $proposal->catatRiwayatProgres(
                $data['progres'],
                $data['tanggal'],
                $tahapSebelumnya,
                $request->user(),
            );
        });

        $status = $proposal->surveyLokasiDitolak()
            ? "Progres proposal {$proposal->nama_lembaga} diubah menjadi Survey Lokasi dengan tindak lanjut Ditolak."
            : "Progres proposal {$proposal->nama_lembaga} diubah menjadi {$proposal->progres}.";

        return redirect()
            ->route('proposal.show', $proposal)
            ->with('status', $status);
    }
}
