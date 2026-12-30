<?php

namespace Tests\Feature;

use App\Models\Bendahara;
use App\Models\DataSk;
use App\Models\KepalaBagian;
use App\Models\KodeRekening;
use App\Models\Lembaga;
use App\Models\Pptk;
use App\Models\Proposal;
use App\Models\SubKegiatan;
use App\Models\User;
use App\Services\NphdPdfConverter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use ZipArchive;

class NphdDocumentTest extends TestCase
{
    use RefreshDatabase;

    private function createAdmin(): User
    {
        return User::create([
            'name' => 'Administrator',
            'username' => 'admin@kesra',
            'password' => 'hibah@kesra86',
            'role' => User::ROLE_ADMIN,
        ]);
    }

    private function createPengguna(): User
    {
        return User::create([
            'name' => 'Operator Hibah',
            'username' => 'operator',
            'password' => 'rahasia123',
            'role' => User::ROLE_USER,
        ]);
    }

    private function buatProposal(): Proposal
    {
        Lembaga::query()->create([
            'nomor_skt_ijop' => 'SKT-001/KESRA/2026',
            'nama_lembaga' => 'Masjid Al-Hikmah',
            'jenis' => 'Masjid',
            'ketua' => 'H. Abdul Rohman',
            'nik_ketua' => '3506012345678901',
            'nomor_hp' => '081234567801',
            'alamat' => 'Jl. Ahmad Yani No. 12',
            'kecamatan' => 'Ngasem',
            'desa' => 'Ngasem',
            'nomor_rekening_bank_jatim' => '001234567890',
        ]);

        return Proposal::query()->create([
            'nomor_skt_ijop' => 'SKT-001/KESRA/2026',
            'nomor_proposal' => 'PRP-001/KESRA/2026',
            'tanggal_proposal' => '2026-12-01',
            'tanggal_masuk' => '2026-12-02',
            'rekomendasi' => 'Drs. H. Mulyono, M.M.',
            'nilai_rab' => 50_000_000,
            'nilai_realisasi' => 45_000_000,
            'peruntukan' => 'Renovasi ruang utama',
            'progres' => 'Diusulkan',
            'tanggal_nphd' => '2026-12-30',
            'tahun_diusulkan' => 2026,
        ]);
    }

    /**
     * @return array{0: Pptk, 1: SubKegiatan}
     */
    private function buatMasterLengkap(): array
    {
        KepalaBagian::query()->create([
            'nama' => 'Drs. H. Mulyono, M.M.',
            'nip' => '196501011990031001',
            'golongan_pangkat' => 'Pembina / IV/a',
            'jabatan' => 'Kepala Bagian Kesejahteraan Rakyat',
        ]);

        DataSk::query()->create([
            'nomor_sk' => '188.4.5/123/418.04/2026',
            'tanggal_sk' => '2026-01-05',
            'tentang_sk' => 'Penetapan Penerima Hibah',
        ]);

        Bendahara::query()->create([
            'nama' => 'Siti Aminah',
            'nip' => '198001012005012001',
        ]);

        KodeRekening::query()->create([
            'kode_perangkat_daerah' => '1.01.01',
            'kode_rekening_belanja' => '5.1.02.01.01.0001',
        ]);

        $pptk = Pptk::query()->create([
            'nama' => 'Budi Santoso, S.Sos',
            'nip' => '198202022006041002',
        ]);

        Pptk::query()->create([
            'nama' => 'Ani Lestari, S.E',
            'nip' => '198303032007012003',
        ]);

        $subKegiatan = SubKegiatan::query()->create([
            'kode' => '1.01.01.2.01',
            'nama' => 'Pemberian Bantuan Sosial Keagamaan',
        ]);

        SubKegiatan::query()->create([
            'kode' => '1.01.01.2.02',
            'nama' => 'Fasilitasi Sarana Ibadah',
        ]);

        return [$pptk, $subKegiatan];
    }

    public function test_guests_are_redirected_from_nphd_document_route(): void
    {
        $proposal = $this->buatProposal();

        $this->get(route('proposal.nphd.show', [
            'proposal' => $proposal,
            'pptk' => 1,
            'sub_kegiatan' => 1,
        ]))->assertRedirect('/login');
    }

    public function test_non_admin_cannot_open_nphd_document_route(): void
    {
        $proposal = $this->buatProposal();
        [$pptk, $subKegiatan] = $this->buatMasterLengkap();
        $pengguna = $this->createPengguna();

        $this->actingAs($pengguna)
            ->get(route('proposal.nphd.show', [
                'proposal' => $proposal,
                'pptk' => $pptk->id,
                'sub_kegiatan' => $subKegiatan->id,
            ]))
            ->assertForbidden();

        $this->actingAs($pengguna)
            ->get(route('proposal.show', $proposal))
            ->assertOk()
            ->assertDontSee('id="nphdModal"', false)
            ->assertDontSee('id="nphdPptk"', false);
    }

    public function test_modal_shows_missing_data_warning_when_master_is_incomplete(): void
    {
        $proposal = $this->buatProposal();

        $this->actingAs($this->createAdmin())
            ->get(route('proposal.show', $proposal))
            ->assertOk()
            ->assertSee('Data NPHD belum lengkap')
            ->assertSee('Data kepala bagian di Master NPHD')
            ->assertSee('Data SK di Master NPHD')
            ->assertSee(route('nphd.index'), false)
            ->assertDontSee('id="nphdFrame"', false);
    }

    public function test_modal_shows_pptk_and_sub_kegiatan_options_when_data_is_complete(): void
    {
        $proposal = $this->buatProposal();
        $this->buatMasterLengkap();

        $this->actingAs($this->createAdmin())
            ->get(route('proposal.show', $proposal))
            ->assertOk()
            ->assertDontSee('Data NPHD belum lengkap')
            ->assertSee('id="nphdPptk"', false)
            ->assertSee('id="nphdSubKegiatan"', false)
            ->assertSee('Budi Santoso, S.Sos')
            ->assertSee('Ani Lestari, S.E')
            ->assertSee('1.01.01.2.01')
            ->assertSee('Fasilitasi Sarana Ibadah')
            ->assertSee('data-url-dasar="'.route('proposal.nphd.show', $proposal).'"', false)
            ->assertSee('id="nphdFrame"', false);
    }

    public function test_admin_can_render_nphd_pdf_with_selected_master_data(): void
    {
        $proposal = $this->buatProposal();
        [$pptk, $subKegiatan] = $this->buatMasterLengkap();

        $konverter = new class extends NphdPdfConverter
        {
            public string $xml = '';

            public function konversi(string $docxPath, string $pdfPath): void
            {
                $zip = new ZipArchive;
                $zip->open($docxPath);
                $this->xml = $zip->getFromName('word/document.xml') ?: '';
                $zip->close();
                file_put_contents($pdfPath, "%PDF-1.4\nisi palsu");
            }
        };

        $this->app->instance(NphdPdfConverter::class, $konverter);

        $response = $this->actingAs($this->createAdmin())
            ->get(route('proposal.nphd.show', [
                'proposal' => $proposal,
                'pptk' => $pptk->id,
                'sub_kegiatan' => $subKegiatan->id,
            ]));

        $response->assertOk()
            ->assertHeader('Content-Type', 'application/pdf')
            ->assertHeader('Content-Disposition', 'inline; filename="NPHD-prp-001-kesra-2026.pdf"')
            ->assertSee('%PDF-1.4', false);

        $this->assertStringContainsString('Masjid Al-Hikmah', $konverter->xml);
        $this->assertStringContainsString('H. Abdul Rohman', $konverter->xml);
        $this->assertStringContainsString('3506012345678901', $konverter->xml);
        $this->assertStringContainsString('Jl. Ahmad Yani No. 12', $konverter->xml);
        $this->assertStringContainsString('Renovasi ruang utama', $konverter->xml);
        $this->assertStringContainsString('50.000.000', $konverter->xml);
        $this->assertStringContainsString('45.000.000', $konverter->xml);
        $this->assertStringContainsString('Rp 45.000.000', $konverter->xml);
        $this->assertStringContainsString('Lima Puluh Juta', $konverter->xml);
        $this->assertStringContainsString('Empat puluh lima juta', $konverter->xml);
        $this->assertStringContainsString('Drs. H. Mulyono, M.M.', $konverter->xml);
        $this->assertStringContainsString('196501011990031001', $konverter->xml);
        $this->assertStringContainsString('Pembina / IV/a', $konverter->xml);
        $this->assertStringContainsString('Kepala Bagian Kesejahteraan Rakyat', $konverter->xml);
        $this->assertStringContainsString('188.4.5/123/418.04/2026', $konverter->xml);
        $this->assertStringContainsString('5 Januari 2026', $konverter->xml);
        $this->assertStringContainsString('Penetapan Penerima Hibah', $konverter->xml);
        $this->assertStringContainsString('Siti Aminah', $konverter->xml);
        $this->assertStringContainsString('198001012005012001', $konverter->xml);
        $this->assertStringContainsString('1.01.01', $konverter->xml);
        $this->assertStringContainsString('5.1.02.01.01.0001', $konverter->xml);
        $this->assertStringContainsString('1.01.01.2.01', $konverter->xml);
        $this->assertStringContainsString('Pemberian Bantuan Sosial Keagamaan', $konverter->xml);
        $this->assertStringContainsString('Budi Santoso, S.Sos', $konverter->xml);
        $this->assertStringContainsString('198202022006041002', $konverter->xml);
        $this->assertStringContainsString('Rabu', $konverter->xml);
        $this->assertStringContainsString('30 Desember 2026', $konverter->xml);
        $this->assertStringContainsString('dua ribu dua puluh enam', $konverter->xml);
        $this->assertStringNotContainsString('${', $konverter->xml);
    }

    public function test_download_query_returns_attachment_disposition(): void
    {
        $proposal = $this->buatProposal();
        [$pptk, $subKegiatan] = $this->buatMasterLengkap();

        $this->app->instance(NphdPdfConverter::class, new class extends NphdPdfConverter
        {
            public function konversi(string $docxPath, string $pdfPath): void
            {
                file_put_contents($pdfPath, "%PDF-1.4\nisi palsu");
            }
        });

        $this->actingAs($this->createAdmin())
            ->get(route('proposal.nphd.show', [
                'proposal' => $proposal,
                'pptk' => $pptk->id,
                'sub_kegiatan' => $subKegiatan->id,
                'unduh' => 1,
            ]))
            ->assertOk()
            ->assertHeader('Content-Disposition', 'attachment; filename="NPHD-prp-001-kesra-2026.pdf"');
    }

    public function test_incomplete_master_data_returns_unprocessable_response(): void
    {
        $proposal = $this->buatProposal();
        $pptk = Pptk::query()->create([
            'nama' => 'Budi Santoso, S.Sos',
            'nip' => '198202022006041002',
        ]);
        $subKegiatan = SubKegiatan::query()->create([
            'kode' => '1.01.01.2.01',
            'nama' => 'Pemberian Bantuan Sosial Keagamaan',
        ]);

        $this->actingAs($this->createAdmin())
            ->get(route('proposal.nphd.show', [
                'proposal' => $proposal,
                'pptk' => $pptk->id,
                'sub_kegiatan' => $subKegiatan->id,
            ]))
            ->assertStatus(422);
    }
}
