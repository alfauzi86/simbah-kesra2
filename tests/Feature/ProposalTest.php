<?php

namespace Tests\Feature;

use App\Models\Proposal;
use App\Models\User;
use Database\Seeders\ProposalSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ProposalTest extends TestCase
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
                ['id' => '3506201002', 'district_id' => '3506201', 'name' => 'JONO'],
            ], 200),
        ]);
    }

    private function createAdmin(): User
    {
        return User::create([
            'name' => 'Administrator',
            'username' => 'admin@kesra',
            'password' => 'hibah@kesra86',
        ]);
    }

    private function proposal(string $nomorSkt): Proposal
    {
        return Proposal::query()
            ->where('nomor_skt_ijop', $nomorSkt)
            ->firstOrFail();
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function validProposalData(array $overrides = []): array
    {
        return [
            'nomor_skt_ijop' => 'SKT-099/KESRA/2026',
            'nomor_proposal' => 'PRP-099/KESRA/2026',
            'tanggal_proposal' => '2026-12-01',
            'tanggal_masuk' => '2026-12-03',
            'rekomendasi' => 'Drs. H. Mulyono, M.M.',
            'nama_lembaga' => 'Masjid Al-Ikhlas',
            'jenis' => 'Masjid',
            'ketua' => 'H. Ahmad Fauzi',
            'nomor_hp' => '081234567890',
            'alamat' => 'Jl. Raya Kediri No. 10',
            'kecamatan' => 'Ngasem',
            'desa' => 'Ngasem',
            'nilai_rab' => 'Rp 12.500.000',
            'peruntukan' => 'Renovasi ruang utama',
            'pengirim' => 'Ahmad Fauzi',
            'penerima' => 'Rina Kusumawardani',
            'nomor_rekening_bank_jatim' => '001234567890',
            ...$overrides,
        ];
    }

    public function test_guests_are_redirected_from_proposal_page(): void
    {
        $this->get('/proposal')->assertRedirect('/login');
    }

    public function test_guests_are_redirected_from_create_page(): void
    {
        $this->get('/proposal/create')->assertRedirect('/login');
    }

    public function test_guests_are_redirected_from_proposal_detail(): void
    {
        $this->get(route('proposal.show', $this->proposal('SKT-014/KESRA/2026')))
            ->assertRedirect('/login');
    }

    public function test_admin_can_see_incoming_proposals_with_all_columns(): void
    {
        $this->actingAs($this->createAdmin())
            ->get('/proposal')
            ->assertOk()
            ->assertSee('Daftar Proposal Masuk')
            ->assertSee('Nama Lembaga')
            ->assertSee('No. SKT/IJOP')
            ->assertSee('Alamat')
            ->assertSee('Ketua Lembaga')
            ->assertSee('Nilai RAB')
            ->assertSee('Peruntukan')
            ->assertSee('Progres')
            ->assertSee('Masjid Al-Hikmah')
            ->assertSee('SKT-014/KESRA/2026')
            ->assertSee('H. Abdul Rohman')
            ->assertSee('Renovasi ruang utama dan tempat wudu')
            ->assertSee('Rp 95.000.000');
    }

    public function test_page_shows_total_rab_and_database_note(): void
    {
        $this->actingAs($this->createAdmin())
            ->get('/proposal')
            ->assertOk()
            ->assertSee('12 proposal')
            ->assertSee('Total RAB Rp 1.320.000.000')
            ->assertSee('Data proposal ditampilkan dari database');
    }

    public function test_progress_is_rendered_as_badge_and_accessible_bar(): void
    {
        $this->actingAs($this->createAdmin())
            ->get('/proposal')
            ->assertOk()
            ->assertSee('Berkas Masuk')
            ->assertSee('Verifikasi')
            ->assertSee('Survey Lokasi')
            ->assertSee('Disetujui')
            ->assertSee('role="progressbar"', false)
            ->assertSee('aria-valuenow="25"', false)
            ->assertSee('aria-valuenow="50"', false)
            ->assertSee('aria-valuenow="75"', false)
            ->assertSee('aria-valuenow="100"', false);
    }

    public function test_rows_expose_proposal_numbers(): void
    {
        $this->actingAs($this->createAdmin())
            ->get('/proposal')
            ->assertOk()
            ->assertSee('data-proposal-id="SKT-014/KESRA/2026"', false)
            ->assertSee('data-proposal-id="IJOP-015/2023"', false);
    }

    public function test_each_proposal_has_a_detail_link(): void
    {
        $first = $this->proposal('SKT-014/KESRA/2026');
        $last = $this->proposal('IJOP-015/2023');

        $this->actingAs($this->createAdmin())
            ->get('/proposal')
            ->assertOk()
            ->assertSee('href="'.route('proposal.show', $first).'"', false)
            ->assertSee('href="'.route('proposal.show', $last).'"', false)
            ->assertSee('Lihat detail')
            ->assertSee('aria-label="Lihat detail proposal Masjid Al-Hikmah"', false);
    }

    public function test_admin_can_see_proposal_detail_with_all_fields(): void
    {
        $this->actingAs($this->createAdmin())
            ->get(route('proposal.show', $this->proposal('SKT-014/KESRA/2026')))
            ->assertOk()
            ->assertSee('Masjid Al-Hikmah')
            ->assertSee('Identitas Proposal')
            ->assertSee('Jenis Lembaga')
            ->assertSee('Lembaga &amp; Kontak', false)
            ->assertSee('Ringkasan Permohonan')
            ->assertSee('Progres Verifikasi')
            ->assertSee('PRP-001/KESRA/2026')
            ->assertSee('18 November 2026')
            ->assertSee('20 November 2026')
            ->assertSee('SKT-014/KESRA/2026')
            ->assertSee('Drs. H. Mulyono, M.M.')
            ->assertSee('H. Abdul Rohman')
            ->assertSee('0812-3456-7801')
            ->assertSee('Jl. Ahmad Yani No. 12')
            ->assertSee('Ngasem')
            ->assertSee('Rp 95.000.000')
            ->assertSee('Renovasi ruang utama dan tempat wudu')
            ->assertSee('Ahmad Fauzi')
            ->assertSee('Rina Kusumawardani')
            ->assertSee('Bank Jatim 0012 3456 7801')
            ->assertSee('Kembali ke Data Proposal');
    }

    public function test_proposal_detail_shows_current_progress_step(): void
    {
        $this->actingAs($this->createAdmin())
            ->get(route('proposal.show', $this->proposal('SKT-014/KESRA/2026')))
            ->assertOk()
            ->assertSee('role="progressbar"', false)
            ->assertSee('aria-valuenow="50"', false)
            ->assertSee('aria-current="step"', false)
            ->assertSee('Berkas Masuk')
            ->assertSee('Disetujui');
    }

    public function test_unknown_proposal_detail_returns_not_found(): void
    {
        $this->actingAs($this->createAdmin())
            ->get('/proposal/proposal-tidak-ada')
            ->assertNotFound();
    }

    public function test_admin_can_open_create_form_with_all_fields_and_kecamatan_options(): void
    {
        $this->actingAs($this->createAdmin())
            ->get('/proposal/create')
            ->assertOk()
            ->assertSee('Input Proposal')
            ->assertSee('Nomor SKT/IJOP')
            ->assertSee('Nomor Proposal')
            ->assertSee('Tanggal Proposal')
            ->assertSee('Tanggal Masuk')
            ->assertSee('Rekomendasi')
            ->assertSee('Nama Lembaga')
            ->assertSee('Jenis Lembaga')
            ->assertSee('Badan/Lembaga')
            ->assertSee('Masjid')
            ->assertSee('Musholla')
            ->assertSee('Gereja')
            ->assertSee('Pura')
            ->assertSee('Ponpes')
            ->assertSee('LPQ')
            ->assertSee('Vihara')
            ->assertSee('Ketua Lembaga')
            ->assertSee('Nomor HP')
            ->assertSee('Alamat')
            ->assertSee('Kecamatan')
            ->assertSee('Desa')
            ->assertSee('Nilai RAB')
            ->assertSee('Peruntukan')
            ->assertSee('Pengirim')
            ->assertSee('Penerima')
            ->assertSee('Nomor Rekening Bank Jatim')
            ->assertSee('Opsional')
            ->assertSeeInOrder([
                '<option value="Mojo"',
                '<option value="Ngasem"',
            ], false)
            ->assertSee('Simpan Proposal');
    }

    public function test_admin_can_store_proposal_with_optional_fields_empty(): void
    {
        $admin = $this->createAdmin();

        $response = $this->actingAs($admin)
            ->from('/proposal/create')
            ->post('/proposal', $this->validProposalData([
                'nomor_hp' => '',
                'nomor_rekening_bank_jatim' => '',
            ]));

        $proposal = $this->proposal('SKT-099/KESRA/2026');

        $response->assertRedirect(route('proposal.show', $proposal));
        $this->assertDatabaseHas('proposals', [
            'nomor_skt_ijop' => 'SKT-099/KESRA/2026',
            'nama_lembaga' => 'Masjid Al-Ikhlas',
            'jenis' => 'Masjid',
            'nilai_rab' => 12500000,
            'nomor_hp' => null,
            'nomor_rekening_bank_jatim' => null,
            'progres' => 'Berkas Masuk',
        ]);
    }

    public function test_stored_proposal_appears_on_list_and_detail(): void
    {
        $admin = $this->createAdmin();

        $this->actingAs($admin)->post('/proposal', $this->validProposalData());

        $this->actingAs($admin)
            ->get('/proposal')
            ->assertOk()
            ->assertSee('Masjid Al-Ikhlas')
            ->assertSee('Rp 12.500.000');

        $this->actingAs($admin)
            ->get(route('proposal.show', $this->proposal('SKT-099/KESRA/2026')))
            ->assertOk()
            ->assertSee('Masjid Al-Ikhlas')
            ->assertSee('Nomor HP')
            ->assertSee('081234567890')
            ->assertSee('Bank Jatim 0012 3456 7890');
    }

    public function test_duplicate_nomor_skt_ijop_is_rejected_with_registered_institution_name(): void
    {
        $admin = $this->createAdmin();

        $this->actingAs($admin)
            ->from('/proposal/create')
            ->post('/proposal', $this->validProposalData([
                'nomor_skt_ijop' => 'skt-014/kesra/2026',
            ]))
            ->assertRedirect('/proposal/create')
            ->assertSessionHasErrors([
                'nomor_skt_ijop' => "Nomor SKT/IJOP sudah terdaftar dengan 'Masjid Al-Hikmah'.",
            ]);

        $this->assertDatabaseMissing('proposals', [
            'nomor_skt_ijop' => 'SKT-099/KESRA/2026',
        ]);
    }

    public function test_nomor_skt_ijop_is_required(): void
    {
        $this->actingAs($this->createAdmin())
            ->from('/proposal/create')
            ->post('/proposal', $this->validProposalData(['nomor_skt_ijop' => '']))
            ->assertSessionHasErrors([
                'nomor_skt_ijop' => 'Nomor SKT/IJOP wajib diisi.',
            ]);
    }

    public function test_jenis_lembaga_is_required_and_must_be_an_available_option(): void
    {
        $admin = $this->createAdmin();

        $this->actingAs($admin)
            ->from('/proposal/create')
            ->post('/proposal', $this->validProposalData(['jenis' => '']))
            ->assertSessionHasErrors([
                'jenis' => 'Jenis lembaga wajib dipilih.',
            ]);

        $this->actingAs($admin)
            ->from('/proposal/create')
            ->post('/proposal', $this->validProposalData(['jenis' => 'Organisasi']))
            ->assertSessionHasErrors([
                'jenis' => 'Jenis lembaga yang dipilih tidak tersedia.',
            ]);

        $this->assertDatabaseMissing('proposals', [
            'nomor_skt_ijop' => 'SKT-099/KESRA/2026',
        ]);
    }

    public function test_stored_proposal_saves_selected_jenis_lembaga(): void
    {
        $admin = $this->createAdmin();

        $this->actingAs($admin)
            ->post('/proposal', $this->validProposalData(['jenis' => 'Ponpes']))
            ->assertRedirect();

        $this->assertDatabaseHas('proposals', [
            'nomor_skt_ijop' => 'SKT-099/KESRA/2026',
            'jenis' => 'Ponpes',
        ]);

        $this->actingAs($admin)
            ->get(route('proposal.show', $this->proposal('SKT-099/KESRA/2026')))
            ->assertOk()
            ->assertSee('Jenis Lembaga')
            ->assertSee('Ponpes');
    }

    public function test_nomor_skt_ijop_check_endpoint_returns_registered_institution(): void
    {
        $admin = $this->createAdmin();

        $this->actingAs($admin)
            ->getJson(route('proposal.cek-skt', ['nomor_skt_ijop' => 'skt-014/kesra/2026']))
            ->assertOk()
            ->assertJson([
                'terdaftar' => true,
                'nama_lembaga' => 'Masjid Al-Hikmah',
            ]);

        $this->actingAs($admin)
            ->getJson(route('proposal.cek-skt', ['nomor_skt_ijop' => 'SKT-BARU/2026']))
            ->assertOk()
            ->assertJson(['terdaftar' => false]);
    }

    public function test_search_by_lembaga_filters_the_list_and_updates_summary(): void
    {
        $this->actingAs($this->createAdmin())
            ->get('/proposal?q=masjid')
            ->assertOk()
            ->assertSee('value="masjid"', false)
            ->assertSee('Hasil pencarian')
            ->assertSee('1 dari 12 proposal')
            ->assertSee('Total RAB hasil Rp 95.000.000')
            ->assertSee('Masjid Al-Hikmah')
            ->assertDontSee('Musholla Nurul Huda')
            ->assertSee('Reset');
    }

    public function test_search_is_case_insensitive_and_accepts_multiple_terms(): void
    {
        $this->actingAs($this->createAdmin())
            ->get('/proposal?q=ABDUL+NGASEM')
            ->assertOk()
            ->assertSee('Masjid Al-Hikmah')
            ->assertSee('1 dari 12 proposal')
            ->assertDontSee('Panti Asuhan Muhammadiyah');
    }

    public function test_search_by_document_number_and_status_works(): void
    {
        $admin = $this->createAdmin();

        $this->actingAs($admin)
            ->get('/proposal?q=IJOP-015')
            ->assertOk()
            ->assertSee('Panti Asuhan Muhammadiyah')
            ->assertSee('1 dari 12 proposal')
            ->assertDontSee('Masjid Al-Hikmah');

        $this->actingAs($admin)
            ->get('/proposal?q=survey+lokasi')
            ->assertOk()
            ->assertSee('3 dari 12 proposal');
    }

    public function test_search_without_matches_shows_empty_state(): void
    {
        $this->actingAs($this->createAdmin())
            ->get('/proposal?q=zzz-tidak-ada')
            ->assertOk()
            ->assertSee('0 dari 12 proposal')
            ->assertSee('Tidak ada proposal yang cocok dengan pencarian')
            ->assertSee('Reset pencarian')
            ->assertDontSee('Masjid Al-Hikmah');
    }

    public function test_blank_search_shows_all_proposals_again(): void
    {
        $this->actingAs($this->createAdmin())
            ->get('/proposal?q=%20%20')
            ->assertOk()
            ->assertSee('12 proposal')
            ->assertSee('Total RAB Rp 1.320.000.000')
            ->assertDontSee('Hasil pencarian');
    }
}
