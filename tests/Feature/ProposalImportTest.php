<?php

namespace Tests\Feature;

use App\Models\Proposal;
use App\Models\User;
use App\Support\AturanProposal;
use Database\Seeders\ProposalSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use PhpOffice\PhpSpreadsheet\Cell\DataValidation;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx as XlsxWriter;
use Tests\TestCase;

class ProposalImportTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(ProposalSeeder::class);

        Http::fake([
            '*districts/3506.json' => Http::response([
                ['id' => '3506201', 'regency_id' => '3506', 'name' => 'NGASEM'],
                ['id' => '3506010', 'regency_id' => '3506', 'name' => 'MOJO'],
            ], 200),
            '*villages/*' => Http::response([
                ['id' => '3506201001', 'district_id' => '3506201', 'name' => 'NGASEM'],
            ], 200),
        ]);
    }

    private function createAdmin(): User
    {
        return User::create([
            'name' => 'Administrator',
            'username' => 'admin@kesra',
            'password' => 'hibah@kesra86',
            'role' => 'admin',
        ]);
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function dataValid(array $overrides = []): array
    {
        return [
            'nomor_skt_ijop' => 'SKT-201/KESRA/2023',
            'nomor_proposal' => 'PRP-201/KESRA/2023',
            'tanggal_proposal' => '15/02/2024',
            'tanggal_masuk' => '20/02/2024',
            'rekomendasi' => 'Drs. H. Mulyono, M.M.',
            'nama_lembaga' => 'Masjid Al-Ikhlas',
            'jenis' => 'Masjid',
            'ketua' => 'H. Ahmad Fauzi',
            'nomor_hp' => '081234567890',
            'alamat' => 'Jl. Raya Kediri No. 10',
            'kecamatan' => 'Ngasem',
            'desa' => 'Ngasem',
            'nilai_rab' => 'Rp 25.000.000',
            'peruntukan' => 'Renovasi ruang utama',
            'pengirim' => 'Ahmad Fauzi',
            'penerima' => 'Rina Kusumawardani',
            'nomor_rekening_bank_jatim' => '001234567890',
            'tanggal_nphd' => '',
            'nomor_nphd' => '',
            'tanggal_spp' => '',
            'nomor_spp' => '',
            'tanggal_sp2d' => '',
            'nomor_sp2d' => '',
            ...$overrides,
        ];
    }

    /**
     * @param  array<int, array<string, mixed>>  $daftar
     */
    private function csvFile(array $daftar, string $nama = 'proposal.csv', string $pemisah = ';'): UploadedFile
    {
        $fields = array_keys(AturanProposal::LABEL_KOLOM);
        $lines = [array_values(AturanProposal::LABEL_KOLOM)];

        foreach ($daftar as $row) {
            $baris = [];

            foreach ($fields as $field) {
                $baris[] = $row[$field] ?? '';
            }

            $lines[] = $baris;
        }

        $content = "\xEF\xBB\xBF";

        foreach ($lines as $line) {
            $handle = fopen('php://temp', 'r+');
            fputcsv($handle, $line, $pemisah, '"', '', "\r\n");
            rewind($handle);
            $content .= stream_get_contents($handle);
            fclose($handle);
        }

        $path = tempnam(sys_get_temp_dir(), 'import-csv-');
        file_put_contents($path, $content);

        return new UploadedFile($path, $nama, 'text/csv', null, true);
    }

    /**
     * @param  array<int, array<int, mixed>>  $baris
     */
    private function xlsxFile(array $baris, string $nama = 'proposal.xlsx'): UploadedFile
    {
        $spreadsheet = new Spreadsheet;
        $spreadsheet->getActiveSheet()->fromArray($baris, null, 'A1');

        $path = tempnam(sys_get_temp_dir(), 'import-xlsx-');
        (new XlsxWriter($spreadsheet))->save($path);
        $spreadsheet->disconnectWorksheets();

        return new UploadedFile(
            $path,
            $nama,
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            null,
            true,
        );
    }

    public function test_create_page_shows_bulk_import_button_and_dialog(): void
    {
        $this->actingAs($this->createAdmin())
            ->get('/proposal/create')
            ->assertOk()
            ->assertSee('Input Massal')
            ->assertSee('id="importModal"', false)
            ->assertSee('id="bukaImportMassal"', false)
            ->assertSee(route('proposal.import'), false)
            ->assertSee('name="tahun"', false)
            ->assertSee('value="2021"', false)
            ->assertSee('value="'.now()->year.'"', false)
            ->assertSee('accept=".xlsx,.csv,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet,text/csv"', false)
            ->assertSee(route('proposal.import.template', ['format' => 'xlsx']), false)
            ->assertSee(route('proposal.import.template', ['format' => 'csv']), false);
    }

    public function test_import_templates_can_be_downloaded(): void
    {
        $admin = $this->createAdmin();

        $csv = $this->actingAs($admin)->get(route('proposal.import.template', ['format' => 'csv']));
        $csv->assertOk()
            ->assertHeader('content-disposition', 'attachment; filename="template-import-proposal.csv"');
        $this->assertStringContainsString('Nomor SKT/IJOP', $csv->getContent());
        $this->assertStringContainsString('Nilai RAB', $csv->getContent());
        $this->assertStringContainsString('Nilai Realisasi', $csv->getContent());
        $this->assertStringContainsString('Nomor Rekening Bank Jatim', $csv->getContent());
        $this->assertStringContainsString('Tanggal NPHD', $csv->getContent());
        $this->assertStringContainsString('Nomor NPHD', $csv->getContent());
        $this->assertStringContainsString('Tanggal SPP', $csv->getContent());
        $this->assertStringContainsString('Nomor SPP', $csv->getContent());
        $this->assertStringContainsString('Tanggal SP2D', $csv->getContent());
        $this->assertStringContainsString('Nomor SP2D', $csv->getContent());

        $xlsx = $this->actingAs($admin)->get(route('proposal.import.template', ['format' => 'xlsx']));
        $xlsx->assertOk()
            ->assertHeader('content-disposition', 'attachment; filename="template-import-proposal.xlsx"');
        $this->assertStringStartsWith('PK', $xlsx->getContent());

        $path = tempnam(sys_get_temp_dir(), 'template-test-');
        file_put_contents($path, $xlsx->getContent());

        try {
            $spreadsheet = IOFactory::load($path);
            $sheet = $spreadsheet->getActiveSheet();
            $this->assertSame('Nomor SKT/IJOP', $sheet->getCell('A1')->getValue());
            $this->assertSame('Nilai RAB', $sheet->getCell('M1')->getValue());
            $this->assertSame('Nilai Realisasi', $sheet->getCell('N1')->getValue());
            $this->assertSame('Peruntukan', $sheet->getCell('O1')->getValue());
            $this->assertSame('Nomor Rekening Bank Jatim', $sheet->getCell('R1')->getValue());
            $this->assertSame('Tanggal NPHD', $sheet->getCell('S1')->getValue());
            $this->assertSame('Nomor NPHD', $sheet->getCell('T1')->getValue());
            $this->assertSame('Tanggal SPP', $sheet->getCell('U1')->getValue());
            $this->assertSame('Nomor SPP', $sheet->getCell('V1')->getValue());
            $this->assertSame('Tanggal SP2D', $sheet->getCell('W1')->getValue());
            $this->assertSame('Nomor SP2D', $sheet->getCell('X1')->getValue());

            foreach (['C2', 'D2', 'S2', 'U2', 'W2'] as $selTanggal) {
                $this->assertSame('dd/mm/yyyy', $sheet->getStyle($selTanggal)->getNumberFormat()->getFormatCode());
            }

            $validasiJenis = $sheet->getCell('G2')->getDataValidation();
            $this->assertSame(DataValidation::TYPE_LIST, $validasiJenis->getType());
            $this->assertTrue($validasiJenis->getAllowBlank());
            $this->assertTrue($validasiJenis->getShowErrorMessage());
            $this->assertStringContainsString('Masjid', $validasiJenis->getFormula1());
            $this->assertStringContainsString('Musholla', $validasiJenis->getFormula1());
            $this->assertStringContainsString('Badan/Lembaga', $validasiJenis->getFormula1());

            $validasiKecamatan = $sheet->getCell('K2')->getDataValidation();
            $this->assertSame(DataValidation::TYPE_LIST, $validasiKecamatan->getType());
            $this->assertTrue($validasiKecamatan->getAllowBlank());
            $this->assertTrue($validasiKecamatan->getShowErrorMessage());
            $this->assertStringContainsString('Referensi!$A$2:', $validasiKecamatan->getFormula1());

            $referensi = $spreadsheet->getSheetByName('Referensi');
            $this->assertNotNull($referensi);
            $this->assertSame(Worksheet::SHEETSTATE_HIDDEN, $referensi->getSheetState());
            $this->assertSame('Kecamatan', $referensi->getCell('A1')->getValue());
            $this->assertSame('Mojo', $referensi->getCell('A2')->getValue());
            $this->assertSame('Ngasem', $referensi->getCell('A3')->getValue());

            $this->assertSame(DataValidation::TYPE_NONE, $sheet->getCell('L2')->getDataValidation()->getType());

            $spreadsheet->disconnectWorksheets();
        } finally {
            unlink($path);
        }
    }

    public function test_csv_import_stores_proposals_for_selected_year_and_normalizes_values(): void
    {
        $admin = $this->createAdmin();
        $sebelum = Proposal::query()->count();

        $berkas = $this->csvFile([
            $this->dataValid([
                'nomor_skt_ijop' => 'skt-201/kesra/2023',
                'nomor_proposal' => 'PRP-201/KESRA/2023',
                'jenis' => 'Ponpes',
                'nomor_hp' => '+62 812-3456-7890',
                'nilai_rab' => 'Rp 25.000.000',
                'nilai_realisasi' => 'Rp 21.500.000',
                'nomor_rekening_bank_jatim' => '0012 3456 7890',
            ]),
            $this->dataValid([
                'nomor_skt_ijop' => 'SKT-202/KESRA/2023',
                'nomor_proposal' => 'PRP-202/KESRA/2023',
                'nama_lembaga' => 'Musholla Nurul Huda',
                'jenis' => 'Musholla',
                'nomor_hp' => '',
                'nilai_rab' => '15.000.000',
                'nomor_rekening_bank_jatim' => '',
            ]),
        ]);

        $this->actingAs($admin)
            ->post('/proposal/import', [
                'tahun' => 2023,
                'file' => $berkas,
            ])
            ->assertRedirect(route('proposal.index'))
            ->assertSessionHas('status', 'Berhasil mengimpor 2 proposal untuk tahun 2023.');

        $this->assertDatabaseCount('proposals', $sebelum + 2);
        $this->assertDatabaseCount('lembaga', 17);
        $this->assertDatabaseHas('lembaga', [
            'nomor_skt_ijop' => 'SKT-201/KESRA/2023',
            'nama_lembaga' => 'Masjid Al-Ikhlas',
            'jenis' => 'Ponpes',
            'nomor_hp' => '081234567890',
            'nomor_rekening_bank_jatim' => '001234567890',
        ]);
        $this->assertDatabaseHas('lembaga', [
            'nomor_skt_ijop' => 'SKT-202/KESRA/2023',
            'nama_lembaga' => 'Musholla Nurul Huda',
            'jenis' => 'Musholla',
            'nomor_hp' => null,
            'nomor_rekening_bank_jatim' => null,
        ]);
        $this->assertDatabaseHas('proposals', [
            'nomor_skt_ijop' => 'SKT-201/KESRA/2023',
            'nomor_proposal' => 'PRP-201/KESRA/2023',
            'tanggal_proposal' => '2023-02-15 00:00:00',
            'tanggal_masuk' => '2023-02-20 00:00:00',
            'nilai_rab' => 25000000,
            'nilai_realisasi' => 21500000,
            'progres' => 'Berkas Masuk',
        ]);
        $this->assertDatabaseHas('proposals', [
            'nomor_skt_ijop' => 'SKT-202/KESRA/2023',
            'nomor_proposal' => 'PRP-202/KESRA/2023',
            'tanggal_proposal' => '2023-02-15 00:00:00',
            'nilai_rab' => 15000000,
            'nilai_realisasi' => null,
            'progres' => 'Berkas Masuk',
        ]);
        $this->assertNotNull(Proposal::query()->where('nomor_skt_ijop', 'SKT-201/KESRA/2023')->value('slug'));
    }

    public function test_import_stores_optional_document_dates_and_numbers_with_selected_year(): void
    {
        $admin = $this->createAdmin();

        $berkas = $this->csvFile([
            $this->dataValid([
                'nomor_skt_ijop' => 'SKT-210/KESRA/2025',
                'nomor_proposal' => 'PRP-210/KESRA/2025',
                'tanggal_nphd' => '10/03/2026',
                'nomor_nphd' => 'NPHD-001/KESRA/2026',
                'tanggal_spp' => '15/04/2026',
                'nomor_spp' => 'SPP-002/KESRA/2026',
                'tanggal_sp2d' => '20/05/2026',
                'nomor_sp2d' => 'SP2D-003/KESRA/2026',
            ]),
        ]);

        $this->actingAs($admin)
            ->post('/proposal/import', [
                'tahun' => 2025,
                'file' => $berkas,
            ])
            ->assertRedirect(route('proposal.index'))
            ->assertSessionHas('status', 'Berhasil mengimpor 1 proposal untuk tahun 2025.');

        $proposal = Proposal::query()->where('nomor_proposal', 'PRP-210/KESRA/2025')->sole();

        $this->assertSame('2025-03-10', $proposal->tanggal_nphd?->toDateString());
        $this->assertSame('NPHD-001/KESRA/2026', $proposal->nomor_nphd);
        $this->assertSame('2025-04-15', $proposal->tanggal_spp?->toDateString());
        $this->assertSame('SPP-002/KESRA/2026', $proposal->nomor_spp);
        $this->assertSame('2025-05-20', $proposal->tanggal_sp2d?->toDateString());
        $this->assertSame('SP2D-003/KESRA/2026', $proposal->nomor_sp2d);
    }

    public function test_import_allows_blank_proposal_number_dates_and_optional_fields(): void
    {
        $admin = $this->createAdmin();
        $sebelum = Proposal::query()->count();

        $berkas = $this->csvFile([
            $this->dataValid([
                'nomor_skt_ijop' => 'SKT-701/KESRA/2023',
                'nomor_proposal' => '',
                'tanggal_proposal' => '',
                'tanggal_masuk' => '',
                'rekomendasi' => '',
                'desa' => '',
                'pengirim' => '',
                'penerima' => '',
            ]),
            $this->dataValid([
                'nomor_skt_ijop' => 'SKT-702/KESRA/2023',
                'nama_lembaga' => 'Musholla Al-Falah',
                'nomor_proposal' => '',
                'tanggal_proposal' => '',
                'tanggal_masuk' => '',
                'rekomendasi' => '-',
                'desa' => '-',
                'pengirim' => '-',
                'penerima' => '-',
            ]),
        ]);

        $this->actingAs($admin)
            ->post('/proposal/import', [
                'tahun' => 2023,
                'file' => $berkas,
            ])
            ->assertRedirect(route('proposal.index'))
            ->assertSessionHas('status', 'Berhasil mengimpor 2 proposal untuk tahun 2023.');

        $this->assertSame($sebelum + 2, Proposal::query()->count());
        $this->assertDatabaseHas('lembaga', [
            'nomor_skt_ijop' => 'SKT-701/KESRA/2023',
            'desa' => null,
        ]);
        $this->assertDatabaseHas('lembaga', [
            'nomor_skt_ijop' => 'SKT-702/KESRA/2023',
            'desa' => '-',
        ]);

        $pertama = Proposal::query()->where('nomor_skt_ijop', 'SKT-701/KESRA/2023')->sole();
        $this->assertNull($pertama->nomor_proposal);
        $this->assertNull($pertama->tanggal_proposal);
        $this->assertNull($pertama->tanggal_masuk);
        $this->assertNull($pertama->tanggal_nphd);
        $this->assertNull($pertama->nomor_nphd);
        $this->assertNull($pertama->tanggal_spp);
        $this->assertNull($pertama->nomor_spp);
        $this->assertNull($pertama->tanggal_sp2d);
        $this->assertNull($pertama->nomor_sp2d);
        $this->assertNull($pertama->rekomendasi);
        $this->assertNull($pertama->pengirim);
        $this->assertNull($pertama->penerima);

        $kedua = Proposal::query()->where('nomor_skt_ijop', 'SKT-702/KESRA/2023')->sole();
        $this->assertNull($kedua->nomor_proposal);
        $this->assertNull($kedua->tanggal_proposal);
        $this->assertNull($kedua->tanggal_masuk);
        $this->assertSame('-', $kedua->rekomendasi);
        $this->assertSame('-', $kedua->pengirim);
        $this->assertSame('-', $kedua->penerima);
        $this->assertNotSame($pertama->slug, $kedua->slug);
    }

    public function test_import_rejects_invalid_date_when_filled(): void
    {
        $admin = $this->createAdmin();

        $berkas = $this->csvFile([
            $this->dataValid([
                'nomor_skt_ijop' => 'SKT-801/KESRA/2023',
                'tanggal_proposal' => 'bukan-tanggal',
                'tanggal_masuk' => '',
            ]),
        ]);

        $this->actingAs($admin)
            ->from('/proposal/create')
            ->post('/proposal/import', [
                'tahun' => 2023,
                'file' => $berkas,
            ])
            ->assertSessionHas('import_errors');

        $this->assertStringContainsString(
            'Baris 2 (Tanggal Proposal): Tanggal proposal tidak valid.',
            implode("\n", session('import_errors')),
        );
        $this->assertDatabaseMissing('lembaga', ['nomor_skt_ijop' => 'SKT-801/KESRA/2023']);
    }

    public function test_import_rejects_date_not_in_dd_mm_yyyy_format(): void
    {
        $admin = $this->createAdmin();

        $berkas = $this->csvFile([
            $this->dataValid([
                'nomor_skt_ijop' => 'SKT-803/KESRA/2023',
                'tanggal_proposal' => '2024-02-15',
            ]),
        ]);

        $this->actingAs($admin)
            ->from('/proposal/create')
            ->post('/proposal/import', [
                'tahun' => 2023,
                'file' => $berkas,
            ])
            ->assertSessionHas('import_errors');

        $this->assertStringContainsString(
            'Baris 2 (Tanggal Proposal): Tanggal proposal tidak valid. Gunakan format dd/mm/yyyy.',
            implode("\n", session('import_errors')),
        );
        $this->assertDatabaseMissing('lembaga', ['nomor_skt_ijop' => 'SKT-803/KESRA/2023']);
    }

    public function test_import_rejects_invalid_nphd_date_when_filled(): void
    {
        $admin = $this->createAdmin();

        $berkas = $this->csvFile([
            $this->dataValid([
                'nomor_skt_ijop' => 'SKT-802/KESRA/2023',
                'tanggal_nphd' => 'bukan-tanggal',
            ]),
        ]);

        $this->actingAs($admin)
            ->from('/proposal/create')
            ->post('/proposal/import', [
                'tahun' => 2023,
                'file' => $berkas,
            ])
            ->assertSessionHas('import_errors');

        $this->assertStringContainsString(
            'Baris 2 (Tanggal NPHD): Tanggal NPHD tidak valid.',
            implode("\n", session('import_errors')),
        );
        $this->assertDatabaseMissing('lembaga', ['nomor_skt_ijop' => 'SKT-802/KESRA/2023']);
    }

    public function test_xlsx_import_stores_proposal_with_excel_date_and_numeric_rab(): void
    {
        $admin = $this->createAdmin();
        $fields = array_keys(AturanProposal::LABEL_KOLOM);
        $data = $this->dataValid([
            'nomor_skt_ijop' => 'SKT-301/KESRA/2024',
            'nomor_proposal' => 'PRP-301/KESRA/2024',
            'nama_lembaga' => 'Pondok Pesantren Al-Falah',
            'jenis' => 'Ponpes',
            'tanggal_proposal' => ExcelDate::PHPToExcel(new \DateTime('2025-05-10')),
            'tanggal_masuk' => '20/05/2025',
            'nilai_rab' => 150000000,
            'nilai_realisasi' => 132500000,
        ]);

        $baris = [array_values(AturanProposal::LABEL_KOLOM)];

        foreach ($fields as $field) {
            $baris[1][] = $data[$field];
        }

        $this->actingAs($admin)
            ->post('/proposal/import', [
                'tahun' => 2024,
                'file' => $this->xlsxFile($baris),
            ])
            ->assertRedirect(route('proposal.index'))
            ->assertSessionHas('status', 'Berhasil mengimpor 1 proposal untuk tahun 2024.');

        $this->assertDatabaseHas('lembaga', [
            'nomor_skt_ijop' => 'SKT-301/KESRA/2024',
            'nama_lembaga' => 'Pondok Pesantren Al-Falah',
            'jenis' => 'Ponpes',
        ]);
        $this->assertDatabaseHas('proposals', [
            'nomor_skt_ijop' => 'SKT-301/KESRA/2024',
            'nomor_proposal' => 'PRP-301/KESRA/2024',
            'tanggal_proposal' => '2024-05-10 00:00:00',
            'tanggal_masuk' => '2024-05-20 00:00:00',
            'nilai_rab' => 150000000,
            'nilai_realisasi' => 132500000,
            'progres' => 'Berkas Masuk',
        ]);
    }

    public function test_import_validates_realization_value_and_rejects_invalid_value(): void
    {
        $admin = $this->createAdmin();

        $berkas = $this->csvFile([
            $this->dataValid([
                'nomor_skt_ijop' => 'SKT-901/KESRA/2023',
                'nomor_proposal' => 'PRP-901/KESRA/2023',
                'nilai_realisasi' => '0',
            ]),
        ]);

        $this->actingAs($admin)
            ->from('/proposal/create')
            ->post('/proposal/import', [
                'tahun' => 2023,
                'file' => $berkas,
            ])
            ->assertSessionHas('import_errors');

        $this->assertStringContainsString(
            'Baris 2 (Nilai Realisasi): Nilai realisasi harus lebih dari nol.',
            implode("\n", session('import_errors')),
        );
        $this->assertDatabaseMissing('lembaga', ['nomor_skt_ijop' => 'SKT-901/KESRA/2023']);
    }

    public function test_import_accepts_legacy_file_without_realization_column(): void
    {
        $admin = $this->createAdmin();
        $kolom = AturanProposal::LABEL_KOLOM;
        unset($kolom['nilai_realisasi']);

        $fields = array_keys($kolom);
        $data = $this->dataValid([
            'nomor_skt_ijop' => 'SKT-902/KESRA/2023',
            'nomor_proposal' => 'PRP-902/KESRA/2023',
        ]);
        $baris = [];

        foreach ($fields as $field) {
            $baris[] = $data[$field];
        }

        $path = tempnam(sys_get_temp_dir(), 'import-lama-');
        $handle = fopen($path, 'w+');
        fputcsv($handle, array_values($kolom), ';', '"', '', "\r\n");
        fputcsv($handle, $baris, ';', '"', '', "\r\n");
        fclose($handle);

        $this->actingAs($admin)
            ->post('/proposal/import', [
                'tahun' => 2023,
                'file' => new UploadedFile($path, 'proposal-lama.csv', 'text/csv', null, true),
            ])
            ->assertRedirect(route('proposal.index'))
            ->assertSessionHas('status', 'Berhasil mengimpor 1 proposal untuk tahun 2023.');

        $this->assertDatabaseHas('proposals', [
            'nomor_proposal' => 'PRP-902/KESRA/2023',
            'nilai_rab' => 25000000,
            'nilai_realisasi' => null,
        ]);
    }

    public function test_import_accepts_legacy_file_without_document_columns(): void
    {
        $admin = $this->createAdmin();
        $kolom = AturanProposal::LABEL_KOLOM;

        foreach (['tanggal_nphd', 'nomor_nphd', 'tanggal_spp', 'nomor_spp', 'tanggal_sp2d', 'nomor_sp2d'] as $field) {
            unset($kolom[$field]);
        }

        $fields = array_keys($kolom);
        $data = $this->dataValid([
            'nomor_skt_ijop' => 'SKT-903/KESRA/2023',
            'nomor_proposal' => 'PRP-903/KESRA/2023',
        ]);
        $baris = [];

        foreach ($fields as $field) {
            $baris[] = $data[$field] ?? '';
        }

        $path = tempnam(sys_get_temp_dir(), 'import-tanpa-dokumen-');
        $handle = fopen($path, 'w+');
        fputcsv($handle, array_values($kolom), ';', '"', '', "\r\n");
        fputcsv($handle, $baris, ';', '"', '', "\r\n");
        fclose($handle);

        $this->actingAs($admin)
            ->post('/proposal/import', [
                'tahun' => 2023,
                'file' => new UploadedFile($path, 'proposal-tanpa-dokumen.csv', 'text/csv', null, true),
            ])
            ->assertRedirect(route('proposal.index'))
            ->assertSessionHas('status', 'Berhasil mengimpor 1 proposal untuk tahun 2023.');

        $proposal = Proposal::query()->where('nomor_proposal', 'PRP-903/KESRA/2023')->sole();

        $this->assertNull($proposal->tanggal_nphd);
        $this->assertNull($proposal->nomor_nphd);
        $this->assertNull($proposal->tanggal_spp);
        $this->assertNull($proposal->nomor_spp);
        $this->assertNull($proposal->tanggal_sp2d);
        $this->assertNull($proposal->nomor_sp2d);
    }

    public function test_import_rejects_year_outside_allowed_range_and_invalid_file_extension(): void
    {
        $admin = $this->createAdmin();
        $berkas = $this->csvFile([$this->dataValid()]);

        $this->actingAs($admin)
            ->from('/proposal/create')
            ->post('/proposal/import', [
                'tahun' => 2020,
                'file' => $berkas,
            ])
            ->assertRedirect('/proposal/create')
            ->assertSessionHasErrors('tahun');

        $this->assertDatabaseMissing('proposals', [
            'nomor_skt_ijop' => 'SKT-201/KESRA/2023',
        ]);

        $path = tempnam(sys_get_temp_dir(), 'import-txt-');
        file_put_contents($path, 'bukan berkas impor');
        $fileTxt = new UploadedFile($path, 'proposal.txt', 'text/plain', null, true);

        $this->actingAs($admin)
            ->from('/proposal/create')
            ->post('/proposal/import', [
                'tahun' => now()->year,
                'file' => $fileTxt,
            ])
            ->assertRedirect('/proposal/create')
            ->assertSessionHasErrors('file');

        $this->assertDatabaseMissing('proposals', [
            'nomor_skt_ijop' => 'SKT-201/KESRA/2023',
        ]);
    }

    public function test_import_validates_all_rows_and_saves_nothing_when_any_row_is_invalid(): void
    {
        $admin = $this->createAdmin();

        $berkas = $this->csvFile([
            $this->dataValid([
                'nomor_skt_ijop' => 'SKT-401/KESRA/2023',
                'nomor_proposal' => 'PRP-401/KESRA/2023',
            ]),
            $this->dataValid([
                'nomor_skt_ijop' => 'SKT-402/KESRA/2023',
                'nomor_proposal' => 'PRP-402/KESRA/2023',
                'nama_lembaga' => '',
                'jenis' => 'Organisasi',
                'kecamatan' => 'Tidak Ada',
            ]),
        ]);

        $response = $this->actingAs($admin)
            ->from('/proposal/create')
            ->post('/proposal/import', [
                'tahun' => 2023,
                'file' => $berkas,
            ]);

        $response->assertRedirect('/proposal/create')
            ->assertSessionHas('import_errors');

        $errors = session('import_errors');
        $gabungan = implode("\n", $errors);

        $this->assertStringContainsString('Baris 3 (Nama Lembaga): Nama lembaga wajib diisi.', $gabungan);
        $this->assertStringContainsString('Jenis lembaga yang dipilih tidak tersedia.', $gabungan);
        $this->assertStringContainsString('Pilih kecamatan yang tersedia di Kabupaten Kediri.', $gabungan);
        $this->assertDatabaseMissing('lembaga', ['nomor_skt_ijop' => 'SKT-401/KESRA/2023']);
        $this->assertDatabaseMissing('lembaga', ['nomor_skt_ijop' => 'SKT-402/KESRA/2023']);
        $this->assertDatabaseMissing('proposals', ['nomor_skt_ijop' => 'SKT-401/KESRA/2023']);
        $this->assertDatabaseMissing('proposals', ['nomor_skt_ijop' => 'SKT-402/KESRA/2023']);
    }

    public function test_import_allows_multiple_proposals_for_same_new_and_registered_lembaga(): void
    {
        $admin = $this->createAdmin();

        $berkas = $this->csvFile([
            $this->dataValid([
                'nomor_skt_ijop' => 'skt-501/kesra/2023',
                'nomor_proposal' => 'PRP-501/KESRA/2023',
            ]),
            $this->dataValid([
                'nomor_skt_ijop' => 'SKT-501/KESRA/2023',
                'nomor_proposal' => 'PRP-502/KESRA/2023',
            ]),
            $this->dataValid([
                'nomor_skt_ijop' => 'SKT-040/KESRA/2027',
                'nama_lembaga' => 'Masjid Al-Hikmah',
                'jenis' => 'Masjid',
                'ketua' => 'H. Fauzan',
                'nomor_hp' => '0812-3456-7801',
                'alamat' => 'Jl. Ahmad Yani No. 12',
                'kecamatan' => 'Ngasem',
                'desa' => 'Ngasem',
                'nomor_rekening_bank_jatim' => '001234567823',
                'nomor_proposal' => 'PRP-503/KESRA/2023',
            ]),
        ]);

        $this->actingAs($admin)
            ->post('/proposal/import', [
                'tahun' => 2023,
                'file' => $berkas,
            ])
            ->assertRedirect(route('proposal.index'))
            ->assertSessionHas('status', 'Berhasil mengimpor 3 proposal untuk tahun 2023.');

        $this->assertDatabaseCount('lembaga', 16);
        $this->assertSame(2, Proposal::query()->where('nomor_skt_ijop', 'SKT-501/KESRA/2023')->count());
        $this->assertSame(4, Proposal::query()->where('nomor_skt_ijop', 'SKT-040/KESRA/2027')->count());
        $this->assertDatabaseHas('proposals', [
            'nomor_proposal' => 'PRP-503/KESRA/2023',
            'nomor_skt_ijop' => 'SKT-040/KESRA/2027',
        ]);
    }

    public function test_import_rejects_conflicting_lembaga_data_or_duplicate_proposal_number(): void
    {
        $admin = $this->createAdmin();

        $berkasKonflik = $this->csvFile([
            $this->dataValid([
                'nomor_skt_ijop' => 'SKT-501/KESRA/2023',
                'nomor_proposal' => 'PRP-501/KESRA/2023',
            ]),
            $this->dataValid([
                'nomor_skt_ijop' => 'SKT-501/KESRA/2023',
                'nomor_proposal' => 'PRP-502/KESRA/2023',
                'ketua' => 'Ketua Berbeda',
            ]),
        ]);

        $this->actingAs($admin)
            ->from('/proposal/create')
            ->post('/proposal/import', [
                'tahun' => 2023,
                'file' => $berkasKonflik,
            ])
            ->assertSessionHas('import_errors');

        $errors = implode("\n", session('import_errors'));
        $this->assertStringContainsString('berbeda dengan baris 2 di dalam berkas', $errors);
        $this->assertStringContainsString('Ketua Lembaga', $errors);
        $this->assertDatabaseMissing('lembaga', ['nomor_skt_ijop' => 'SKT-501/KESRA/2023']);

        $berkasDb = $this->csvFile([
            $this->dataValid([
                'nomor_skt_ijop' => 'SKT-040/KESRA/2027',
                'nama_lembaga' => 'Masjid Al-Hikmah',
                'jenis' => 'Masjid',
                'ketua' => 'H. Fauzan',
                'nomor_hp' => '0812-3456-7801',
                'alamat' => 'Jl. Ahmad Yani No. 12',
                'kecamatan' => 'Ngasem',
                'desa' => 'Ngasem',
                'nomor_rekening_bank_jatim' => '001234567823',
                'ketua' => 'H. Fauzan Palsu',
                'nomor_proposal' => 'PRP-503/KESRA/2023',
            ]),
        ]);

        $this->actingAs($admin)
            ->from('/proposal/create')
            ->post('/proposal/import', [
                'tahun' => 2023,
                'file' => $berkasDb,
            ])
            ->assertSessionHas('import_errors');

        $errorsDb = implode("\n", session('import_errors'));
        $this->assertStringContainsString('berbeda dengan data lembaga yang sudah terdaftar', $errorsDb);
        $this->assertStringContainsString('Ketua Lembaga', $errorsDb);
        $this->assertDatabaseMissing('proposals', ['nomor_proposal' => 'PRP-503/KESRA/2023']);

        $berkasDuplikatProposal = $this->csvFile([
            $this->dataValid([
                'nomor_skt_ijop' => 'SKT-601/KESRA/2023',
                'nomor_proposal' => 'prp-601/kesra/2023',
            ]),
            $this->dataValid([
                'nomor_skt_ijop' => 'SKT-601/KESRA/2023',
                'nomor_proposal' => 'PRP-601/KESRA/2023',
            ]),
        ]);

        $this->actingAs($admin)
            ->from('/proposal/create')
            ->post('/proposal/import', [
                'tahun' => 2023,
                'file' => $berkasDuplikatProposal,
            ])
            ->assertSessionHas('import_errors');

        $this->assertStringContainsString(
            'Nomor proposal duplikat dengan baris 2 di dalam berkas',
            implode("\n", session('import_errors')),
        );
        $this->assertDatabaseMissing('lembaga', ['nomor_skt_ijop' => 'SKT-601/KESRA/2023']);
    }

    public function test_import_rejects_file_with_missing_required_columns_or_no_data(): void
    {
        $admin = $this->createAdmin();

        $lengkap = array_values(AturanProposal::LABEL_KOLOM);
        $kolomSatu = array_search('Nomor SKT/IJOP', $lengkap, true);
        $kolomDua = array_search('Nama Lembaga', $lengkap, true);

        $path = tempnam(sys_get_temp_dir(), 'import-header-');
        file_put_contents($path, "Nomor SKT/IJOP;Nama Lembaga\r\nSKT-601/KESRA/2023;Masjid Al-Falah\r\n");
        $berkas = new UploadedFile($path, 'kolom-kurang.csv', 'text/csv', null, true);

        $this->assertNotFalse($kolomSatu);
        $this->assertNotFalse($kolomDua);

        $this->actingAs($admin)
            ->from('/proposal/create')
            ->post('/proposal/import', [
                'tahun' => 2023,
                'file' => $berkas,
            ])
            ->assertSessionHas('import_errors');

        $this->assertStringContainsString(
            'Kolom wajib tidak ditemukan',
            implode("\n", session('import_errors')),
        );
        $this->assertDatabaseMissing('proposals', ['nomor_skt_ijop' => 'SKT-601/KESRA/2023']);

        $berkasKosong = $this->csvFile([]);

        $this->actingAs($admin)
            ->from('/proposal/create')
            ->post('/proposal/import', [
                'tahun' => 2023,
                'file' => $berkasKosong,
            ])
            ->assertSessionHas('import_errors');

        $this->assertStringContainsString(
            'Berkas tidak memiliki baris data proposal',
            implode("\n", session('import_errors')),
        );
    }

    public function test_guest_cannot_import_or_download_template(): void
    {
        $this->post('/proposal/import', [])->assertRedirect('/login');
        $this->get(route('proposal.import.template', ['format' => 'csv']))->assertRedirect('/login');
    }
}
