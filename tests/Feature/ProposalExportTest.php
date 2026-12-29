<?php

namespace Tests\Feature;

use App\Models\Proposal;
use App\Models\User;
use App\Support\AturanProposal;
use Database\Seeders\ProposalSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Tests\TestCase;

class ProposalExportTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(ProposalSeeder::class);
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
     * @return array<int, array<int, string>>
     */
    private function bacaCsv(string $isi): array
    {
        $isi = preg_replace('/^\xEF\xBB\xBF/', '', $isi) ?? $isi;
        $baris = [];

        foreach (preg_split('/\r\n|\n|\r/', trim($isi)) ?: [] as $line) {
            if ($line !== '') {
                $baris[] = str_getcsv($line, ';', '"', '');
            }
        }

        return $baris;
    }

    /**
     * @return array<int, array<int, mixed>>
     */
    private function bacaXlsx(string $isi): array
    {
        $path = tempnam(sys_get_temp_dir(), 'export-test-');
        file_put_contents($path, $isi);

        try {
            $spreadsheet = IOFactory::load($path);
            $baris = $spreadsheet->getActiveSheet()->toArray(null, true, false, false);
            $spreadsheet->disconnectWorksheets();

            return $baris;
        } finally {
            unlink($path);
        }
    }

    /**
     * @return array<int, string>
     */
    private function headerEkspor(): array
    {
        return [...array_values(AturanProposal::LABEL_KOLOM), 'Progres'];
    }

    private function unduhCsv(User $admin, string $kategori, array $query = []): TestResponse
    {
        return $this->actingAs($admin)->get(route('proposal.export', [
            'format' => 'csv',
            'kategori' => $kategori,
            ...$query,
        ]));
    }

    public function test_guests_cannot_export_proposals(): void
    {
        $this->get(route('proposal.export', ['format' => 'csv', 'kategori' => 'masuk']))
            ->assertRedirect('/login');

        $this->get(route('proposal.export', ['format' => 'xlsx', 'kategori' => 'masuk']))
            ->assertRedirect('/login');
    }

    public function test_csv_export_for_incoming_tab_contains_only_incoming_proposals_with_all_columns(): void
    {
        $hariIni = now()->format('Ymd');

        $response = $this->unduhCsv($this->createAdmin(), 'masuk');

        $response->assertOk()
            ->assertHeader('content-type', 'text/csv; charset=UTF-8')
            ->assertHeader('content-disposition', 'attachment; filename="proposal-masuk-'.$hariIni.'.csv"');

        $isi = $response->getContent();
        $this->assertStringStartsWith("\xEF\xBB\xBF", $isi);

        $baris = $this->bacaCsv($isi);
        $this->assertSame($this->headerEkspor(), $baris[0]);
        $this->assertCount(9, $baris);

        $nama = array_column(array_slice($baris, 1), 5);
        $this->assertContains('Musholla Nurul Huda', $nama);
        $this->assertContains('Yayasan Al-Falah', $nama);
        $this->assertContains('Masjid Al-Hikmah', $nama);
        $this->assertNotContains('Masjid Baitul Muttaqin', $nama);
        $this->assertNotContains('Panti Asuhan Muhammadiyah', $nama);

        $proposal = Proposal::query()
            ->where('nomor_proposal', 'PRP-002/KESRA/2026')
            ->firstOrFail();
        $barisProposal = collect(array_slice($baris, 1))
            ->first(fn (array $row): bool => $row[1] === 'PRP-002/KESRA/2026');

        $this->assertNotNull($barisProposal);
        $this->assertSame($proposal->nomor_skt_ijop, $barisProposal[0]);
        $this->assertSame('2026-11-25', $barisProposal[2]);
        $this->assertSame('2026-11-27', $barisProposal[3]);
        $this->assertSame($proposal->nama_lembaga, $barisProposal[5]);
        $this->assertSame((string) $proposal->nilai_rab, $barisProposal[12]);
        $this->assertSame((string) $proposal->nilaiRealisasiEfektif(), $barisProposal[13]);
        $this->assertSame('Berkas Masuk', $barisProposal[24]);
    }

    public function test_xlsx_export_for_progress_tab_contains_only_progress_proposals(): void
    {
        $response = $this->actingAs($this->createAdmin())->get(route('proposal.export', [
            'format' => 'xlsx',
            'kategori' => 'progres',
        ]));

        $response->assertOk()
            ->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');

        $this->assertStringContainsString('proposal-progres-', $response->headers->get('content-disposition') ?? '');
        $this->assertStringContainsString('.xlsx"', $response->headers->get('content-disposition') ?? '');
        $this->assertStringStartsWith('PK', $response->getContent());

        $baris = $this->bacaXlsx($response->getContent());
        $this->assertSame($this->headerEkspor(), $baris[0]);
        $this->assertCount(5, $baris);

        $nama = array_column(array_slice($baris, 1), 5);
        $this->assertContains('BAZNAS Kab. Kediri', $nama);
        $this->assertContains('Panti Asuhan Muhammadiyah', $nama);
        $this->assertNotContains('Musholla Nurul Huda', $nama);
        $this->assertNotContains('Masjid Baitul Muttaqin', $nama);

        $barisProposal = collect(array_slice($baris, 1))
            ->first(fn (array $row): bool => $row[1] === 'PRP-006/KESRA/2026');

        $this->assertNotNull($barisProposal);
        $this->assertSame(300000000, $barisProposal[12]);
        $this->assertSame('Diusulkan', $barisProposal[24]);
    }

    public function test_export_contains_realization_value_that_differs_from_rab(): void
    {
        $proposal = Proposal::query()
            ->where('nomor_proposal', 'PRP-013/KESRA/2025')
            ->firstOrFail();

        $proposal->update(['nilai_realisasi' => 80000000]);

        $baris = $this->bacaCsv($this->unduhCsv($this->createAdmin(), 'realisasi')->getContent());
        $barisProposal = collect(array_slice($baris, 1))
            ->first(fn (array $row): bool => $row[1] === 'PRP-013/KESRA/2025');

        $this->assertNotNull($barisProposal);
        $this->assertSame('85000000', $barisProposal[12]);
        $this->assertSame('80000000', $barisProposal[13]);
        $this->assertSame('Realisasi', $barisProposal[24]);
    }

    public function test_export_includes_document_dates_and_numbers(): void
    {
        $proposal = Proposal::query()
            ->where('nomor_proposal', 'PRP-013/KESRA/2025')
            ->firstOrFail();

        $proposal->update([
            'tanggal_nphd' => '2025-06-01',
            'nomor_nphd' => 'NPHD-013/KESRA/2025',
            'tanggal_spp' => '2025-07-01',
            'nomor_spp' => 'SPP-013/KESRA/2025',
            'tanggal_sp2d' => '2025-08-01',
            'nomor_sp2d' => 'SP2D-013/KESRA/2025',
        ]);

        $baris = $this->bacaCsv($this->unduhCsv($this->createAdmin(), 'realisasi')->getContent());
        $barisProposal = collect(array_slice($baris, 1))
            ->first(fn (array $row): bool => $row[1] === 'PRP-013/KESRA/2025');

        $this->assertNotNull($barisProposal);
        $this->assertSame('2025-06-01', $barisProposal[18]);
        $this->assertSame('NPHD-013/KESRA/2025', $barisProposal[19]);
        $this->assertSame('2025-07-01', $barisProposal[20]);
        $this->assertSame('SPP-013/KESRA/2025', $barisProposal[21]);
        $this->assertSame('2025-08-01', $barisProposal[22]);
        $this->assertSame('SP2D-013/KESRA/2025', $barisProposal[23]);
        $this->assertSame('Realisasi', $barisProposal[24]);
    }

    public function test_export_respects_search_keyword_and_category(): void
    {
        $admin = $this->createAdmin();

        $response = $this->unduhCsv($admin, 'realisasi', ['q' => 'Masjid Baitul Muttaqin']);

        $response->assertOk();
        $baris = $this->bacaCsv($response->getContent());

        $this->assertCount(2, $baris);
        $this->assertSame('Masjid Baitul Muttaqin', $baris[1][5]);

        $kosong = $this->unduhCsv($admin, 'masuk', ['q' => 'Masjid Baitul Muttaqin']);

        $kosong->assertOk();
        $barisKosong = $this->bacaCsv($kosong->getContent());
        $this->assertCount(1, $barisKosong);
        $this->assertSame($this->headerEkspor(), $barisKosong[0]);
    }

    public function test_export_respects_selected_year_filter_on_upcoming_and_realization_tabs(): void
    {
        $admin = $this->createAdmin();

        $semuaMendatang = $this->bacaCsv($this->unduhCsv($admin, 'mendatang')->getContent());
        $this->assertCount(5, $semuaMendatang);

        $mendatang2028 = $this->unduhCsv($admin, 'mendatang', ['tahun' => '2028']);
        $mendatang2028->assertOk()
            ->assertHeader('content-disposition', 'attachment; filename="proposal-mendatang-2028-'.now()->format('Ymd').'.csv"');
        $barisMendatang = array_slice($this->bacaCsv($mendatang2028->getContent()), 1);
        $this->assertCount(2, $barisMendatang);
        $this->assertTrue(collect($barisMendatang)->every(fn (array $row): bool => str_starts_with($row[2], '2028-')));

        $realisasi2023 = $this->bacaCsv($this->unduhCsv($admin, 'realisasi', ['tahun' => '2023'])->getContent());
        $barisRealisasi = array_slice($realisasi2023, 1);
        $this->assertCount(2, $barisRealisasi);
        $this->assertTrue(collect($barisRealisasi)->every(fn (array $row): bool => str_starts_with($row[2], '2023-')));

        $semuaRealisasi = $this->bacaCsv($this->unduhCsv($admin, 'realisasi')->getContent());
        $this->assertCount(11, $semuaRealisasi);

        $masukDenganTahun = $this->bacaCsv($this->unduhCsv($admin, 'masuk', ['tahun' => '2023'])->getContent());
        $this->assertCount(9, $masukDenganTahun);
    }

    public function test_export_rejects_unknown_category_or_format(): void
    {
        $admin = $this->createAdmin();

        $this->actingAs($admin)
            ->get(route('proposal.export', ['format' => 'csv', 'kategori' => 'tidak-ada']))
            ->assertNotFound();

        $this->actingAs($admin)
            ->get(route('proposal.export', ['format' => 'csv']))
            ->assertNotFound();

        $this->actingAs($admin)
            ->get('/proposal/export/pdf?kategori=masuk')
            ->assertNotFound();
    }

    public function test_proposal_page_shows_export_dropdown_for_active_tab_and_search(): void
    {
        $admin = $this->createAdmin();

        $this->actingAs($admin)
            ->get('/proposal')
            ->assertOk()
            ->assertSee('data-export', false)
            ->assertSee('id="tombolExport"', false)
            ->assertSee('id="menuExport"', false)
            ->assertSee(route('proposal.export', ['format' => 'xlsx', 'kategori' => 'masuk']), false)
            ->assertSee(route('proposal.export', ['format' => 'csv', 'kategori' => 'masuk']), false);

        $denganPencarian = $this->actingAs($admin)
            ->get('/proposal?q=masjid')
            ->assertOk()
            ->assertSee('data-export', false);

        $this->assertMatchesRegularExpression(
            '/href="[^"]*proposal\/export\/xlsx\?[^"]*q=masjid/',
            $denganPencarian->getContent(),
        );

        $this->actingAs($admin)
            ->get('/proposal?q=zzz-tidak-ada')
            ->assertOk()
            ->assertDontSee('id="tombolExport"', false);
    }
}
