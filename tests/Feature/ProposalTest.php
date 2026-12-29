<?php

namespace Tests\Feature;

use App\Models\Lembaga;
use App\Models\Proposal;
use App\Models\User;
use App\Support\ProposalKelompok;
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
            'role' => 'admin',
        ]);
    }

    private function proposal(string $nomor): Proposal
    {
        return Proposal::query()
            ->where('nomor_proposal', $nomor)
            ->orWhere('nomor_skt_ijop', $nomor)
            ->orderBy('id')
            ->firstOrFail();
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function proposalLainUntukLembaga(
        Proposal $acuan,
        string $nomorProposal,
        string $progres = 'Realisasi',
        array $overrides = [],
    ): Proposal {
        return Proposal::query()->create([
            'nomor_skt_ijop' => $acuan->nomor_skt_ijop,
            'nomor_proposal' => $nomorProposal,
            'tanggal_proposal' => '2026-05-10',
            'tanggal_masuk' => '2026-05-11',
            'nilai_rab' => 50_000_000,
            'peruntukan' => 'Kegiatan uji aturan berurutan',
            'progres' => $progres,
            ...$overrides,
        ]);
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
        $this->get(route('proposal.show', $this->proposal('PRP-001/KESRA/2026')))
            ->assertRedirect('/login');
    }

    public function test_admin_can_see_incoming_proposals_with_all_columns(): void
    {
        $this->actingAs($this->createAdmin())
            ->get('/proposal')
            ->assertOk()
            ->assertSee('Proposal Masuk')
            ->assertSee('Nama Lembaga')
            ->assertSee('No. SKT/IJOP')
            ->assertSee('Alamat')
            ->assertSee('Ketua Lembaga')
            ->assertSee('Nilai RAB')
            ->assertSee('Peruntukan')
            ->assertSee('Progres')
            ->assertSee('Masjid Al-Hikmah')
            ->assertSee('SKT-040/KESRA/2027')
            ->assertSee('H. Fauzan')
            ->assertSee('Renovasi ruang utama dan tempat wudu')
            ->assertSee('Rp 95.000.000');
    }

    public function test_page_shows_total_rab_and_database_note(): void
    {
        $this->actingAs($this->createAdmin())
            ->get('/proposal')
            ->assertOk()
            ->assertSee('26 proposal')
            ->assertSee('Total RAB Rp 2.790.000.000')
            ->assertSee('Data proposal ditampilkan dari database');
    }

    public function test_proposal_page_shows_three_summary_stat_cards(): void
    {
        $response = $this->actingAs($this->createAdmin())
            ->get('/proposal');

        $response->assertOk()
            ->assertSee('proposal-stats', false)
            ->assertSee('Proposal Masuk')
            ->assertSee('Progres Tahun Ini')
            ->assertSee('Rencana 2 Tahun Mendatang')
            ->assertSee('Tahun 2026')
            ->assertSee('Realisasi 2021')
            ->assertSee('67%')
            ->assertSee('Rp 520.000.000')
            ->assertSee('Rp 150.000.000')
            ->assertSee('Rp 450.000.000')
            ->assertSee('proposal-item', false)
            ->assertSee('proposal-table', false);

        $this->assertSame(3, preg_match_all('/<article class="proposal-stat /', $response->getContent()));
    }

    public function test_categories_are_rendered_as_tabs_instead_of_accordions(): void
    {
        $response = $this->actingAs($this->createAdmin())
            ->get('/proposal');

        $response->assertOk()
            ->assertSee('role="tablist"', false)
            ->assertSee('id="tab-masuk"', false)
            ->assertSee('id="tab-progres"', false)
            ->assertSee('id="tab-mendatang"', false)
            ->assertSee('id="tab-realisasi"', false)
            ->assertSeeInOrder(['id="tab-masuk"', 'aria-selected="true"'], false)
            ->assertDontSee('<details', false);

        $this->assertSame(4, preg_match_all('/role="tab"(?=\s)/', $response->getContent()));
    }

    public function test_proposals_are_grouped_into_incoming_current_upcoming_and_realization_sections(): void
    {
        $this->actingAs($this->createAdmin())
            ->get('/proposal')
            ->assertOk()
            ->assertSeeInOrder([
                'id="proposal-masuk"',
                'id="proposal-progres"',
                'id="proposal-mendatang"',
                'id="proposal-realisasi"',
            ], false)
            ->assertSee('SKT-040/KESRA/2027')
            ->assertSee('IJOP-002/2021')
            ->assertSee('SKT-041/KESRA/2027')
            ->assertSee('Tahun 2026')
            ->assertSee('Tahun 2025')
            ->assertSee('Tahun 2021')
            ->assertSee('Tahun 2028');
    }

    public function test_upcoming_proposals_have_year_filter_buttons(): void
    {
        $admin = $this->createAdmin();

        $this->actingAs($admin)
            ->get('/proposal')
            ->assertOk()
            ->assertSee('class="proposal-year-filter"', false)
            ->assertSee('data-tahun-filter="semua"', false)
            ->assertSee('data-tahun-filter="2027"', false)
            ->assertSee('data-tahun-filter="2028"', false)
            ->assertSee('data-tahun-mendatang="2027"', false)
            ->assertSee('data-tahun-mendatang="2028"', false)
            ->assertSee('aria-pressed="true"', false);

        $this->actingAs($admin)
            ->get('/proposal?q=masjid')
            ->assertOk()
            ->assertDontSee('data-filter-key="mendatang"', false)
            ->assertSee('data-filter-key="realisasi"', false)
            ->assertSee('data-tahun-mendatang="2027"', false);
    }

    public function test_realization_proposals_have_year_filter_buttons(): void
    {
        $admin = $this->createAdmin();

        $this->actingAs($admin)
            ->get('/proposal')
            ->assertOk()
            ->assertSee('data-filter-key="realisasi"', false)
            ->assertSee('data-tahun-filter="semua"', false)
            ->assertSee('data-tahun-filter="2021"', false)
            ->assertSee('data-tahun-filter="2022"', false)
            ->assertSee('data-tahun-filter="2023"', false)
            ->assertSee('data-tahun-filter="2024"', false)
            ->assertSee('data-tahun-filter="2025"', false)
            ->assertSee('data-tahun-realisasi="2021"', false)
            ->assertSee('data-tahun-realisasi="2025"', false)
            ->assertSee('aria-pressed="true"', false);

        $this->actingAs($admin)
            ->get('/proposal?q=Masjid+Baitul+Muttaqin')
            ->assertOk()
            ->assertDontSee('data-filter-key="realisasi"', false)
            ->assertSee('data-tahun-realisasi="2025"', false);
    }

    public function test_search_results_are_distributed_across_the_new_groups(): void
    {
        $admin = $this->createAdmin();

        $this->actingAs($admin)
            ->get('/proposal?q=renovasi')
            ->assertOk()
            ->assertSee('id="tab-masuk"', false)
            ->assertSee('id="tab-progres"', false)
            ->assertSee('id="tab-mendatang"', false)
            ->assertSee('id="tab-realisasi"', false)
            ->assertSee('id="proposal-masuk"', false)
            ->assertSee('id="proposal-progres"', false)
            ->assertSee('id="proposal-mendatang"', false)
            ->assertSee('id="proposal-realisasi"', false);

        $this->actingAs($admin)
            ->get('/proposal?q=berkas+masuk')
            ->assertOk()
            ->assertSee('id="proposal-masuk"', false)
            ->assertSee('id="tab-masuk"', false)
            ->assertDontSee('id="proposal-progres"', false)
            ->assertDontSee('id="proposal-mendatang"', false)
            ->assertDontSee('id="proposal-realisasi"', false)
            ->assertDontSee('id="tab-progres"', false)
            ->assertDontSee('id="tab-mendatang"', false)
            ->assertDontSee('id="tab-realisasi"', false);
    }

    public function test_verification_and_survey_progress_keep_proposal_in_incoming_group(): void
    {
        $admin = $this->createAdmin();
        $proposal = $this->proposal('PRP-002/KESRA/2026');

        $this->actingAs($admin)
            ->patch(route('proposal.progres.update', $proposal), [
                'progres' => 'Verifikasi Berkas',
                'tanggal' => '2026-12-21',
            ])
            ->assertRedirect(route('proposal.show', $proposal))
            ->assertSessionHasNoErrors();

        $grup = (new ProposalKelompok(2026))->bagi(Proposal::query()->get());
        $this->assertTrue($grup['masuk']->contains('id', $proposal->id));
        $this->assertFalse($grup['progres']->contains('id', $proposal->id));

        $this->actingAs($admin)
            ->patch(route('proposal.progres.update', $proposal), [
                'progres' => 'Survey Lokasi',
                'tanggal' => '2026-12-22',
                'tindak_lanjut_survey' => 'lanjut',
            ])
            ->assertRedirect(route('proposal.show', $proposal))
            ->assertSessionHasNoErrors();

        $grup = (new ProposalKelompok(2026))->bagi(Proposal::query()->get());
        $this->assertTrue($grup['masuk']->contains('id', $proposal->id));
        $this->assertFalse($grup['progres']->contains('id', $proposal->id));
    }

    public function test_each_proposal_category_has_placeholder_data(): void
    {
        $kelompok = new ProposalKelompok(2026);
        $grup = $kelompok->bagi(Proposal::query()->get());

        $this->assertSame(8, $grup['masuk']->count());
        $this->assertSame(4, $grup['progres']->count());
        $this->assertSame(4, $grup['mendatang']->count());
        $this->assertSame(10, $grup['realisasi']->count());

        $this->assertTrue($grup['masuk']->every(fn (Proposal $proposal): bool => ! $proposal->sudahDiusulkan()));
        $this->assertTrue($grup['progres']->every(fn (Proposal $proposal): bool => $proposal->sudahDiusulkan()));
        $this->assertTrue($grup['mendatang']->every(fn (Proposal $proposal): bool => in_array(
            $proposal->tahunProposal(),
            [2027, 2028],
            true,
        )));
        $this->assertTrue($grup['realisasi']->every(fn (Proposal $proposal): bool => $proposal->progres === 'Realisasi'));
    }

    public function test_progress_is_rendered_as_badge_and_accessible_bar(): void
    {
        $this->actingAs($this->createAdmin())
            ->get('/proposal')
            ->assertOk()
            ->assertSee('Berkas Masuk')
            ->assertSee('Verifikasi Berkas')
            ->assertSee('Survey Lokasi')
            ->assertSee('Diusulkan')
            ->assertSee('NPHD')
            ->assertSee('SPP')
            ->assertSee('Realisasi')
            ->assertSee('role="progressbar"', false)
            ->assertSee('aria-valuenow="10"', false)
            ->assertSee('aria-valuenow="25"', false)
            ->assertSee('aria-valuenow="40"', false)
            ->assertSee('aria-valuenow="55"', false)
            ->assertSee('aria-valuenow="70"', false)
            ->assertSee('aria-valuenow="85"', false)
            ->assertSee('aria-valuenow="100"', false);
    }

    public function test_rows_expose_proposal_numbers(): void
    {
        $pertama = $this->proposal('PRP-001/KESRA/2026');
        $terakhir = $this->proposal('PRP-022/KESRA/2021');

        $this->actingAs($this->createAdmin())
            ->get('/proposal')
            ->assertOk()
            ->assertSee('data-proposal-id="'.$pertama->id.'"', false)
            ->assertSee('data-proposal-id="'.$terakhir->id.'"', false);
    }

    public function test_each_proposal_has_a_detail_link(): void
    {
        $first = $this->proposal('PRP-001/KESRA/2026');
        $last = $this->proposal('PRP-022/KESRA/2021');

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
            ->get(route('proposal.show', $this->proposal('PRP-001/KESRA/2026')))
            ->assertOk()
            ->assertSee('Masjid Al-Hikmah')
            ->assertSee('Identitas Proposal')
            ->assertSee('Jenis Lembaga')
            ->assertSee('Lembaga &amp; Kontak', false)
            ->assertSee('Ringkasan Permohonan')
            ->assertSee('Progres Proposal')
            ->assertSee('PRP-001/KESRA/2026')
            ->assertSee('18 November 2026')
            ->assertSee('20 November 2026')
            ->assertSee('SKT-040/KESRA/2027')
            ->assertSee('Drs. H. Mulyono, M.M.')
            ->assertSee('H. Fauzan')
            ->assertSee('0812-3456-7801')
            ->assertSee('Jl. Ahmad Yani No. 12')
            ->assertSee('Ngasem')
            ->assertSee('Rp 95.000.000')
            ->assertSee('Renovasi ruang utama dan tempat wudu')
            ->assertSee('Ahmad Fauzi')
            ->assertSee('Rina Kusumawardani')
            ->assertSee('Bank Jatim 0012 3456 7823')
            ->assertSee('Kembali ke Data Proposal');
    }

    public function test_proposal_detail_shows_current_progress_step(): void
    {
        $this->actingAs($this->createAdmin())
            ->get(route('proposal.show', $this->proposal('PRP-001/KESRA/2026')))
            ->assertOk()
            ->assertSee('role="progressbar"', false)
            ->assertSee('aria-valuenow="25"', false)
            ->assertSee('aria-current="step"', false)
            ->assertSee('Berkas Masuk')
            ->assertSee('Verifikasi Berkas')
            ->assertSee('Survey Lokasi')
            ->assertSee('Diusulkan')
            ->assertSee('NPHD')
            ->assertSeeInOrder(['SPP', 'SP2D', 'Realisasi'])
            ->assertSee('Realisasi');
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
            ->assertSee('Simpan Proposal')
            ->assertSee('role="combobox"', false)
            ->assertSee('aria-controls="daftar-desa"', false)
            ->assertSee('role="listbox"', false)
            ->assertDontSee('<datalist', false)
            ->assertDontSee('list="daftar-desa"', false);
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
        $this->assertDatabaseHas('lembaga', [
            'nomor_skt_ijop' => 'SKT-099/KESRA/2026',
            'nama_lembaga' => 'Masjid Al-Ikhlas',
            'jenis' => 'Masjid',
            'ketua' => 'H. Ahmad Fauzi',
            'nomor_hp' => null,
            'alamat' => 'Jl. Raya Kediri No. 10',
            'kecamatan' => 'Ngasem',
            'desa' => 'Ngasem',
            'nomor_rekening_bank_jatim' => null,
        ]);
        $this->assertDatabaseHas('proposals', [
            'nomor_skt_ijop' => 'SKT-099/KESRA/2026',
            'nomor_proposal' => 'PRP-099/KESRA/2026',
            'nilai_rab' => 12500000,
            'progres' => 'Berkas Masuk',
        ]);
    }

    public function test_admin_can_store_proposal_with_empty_optional_fields(): void
    {
        $admin = $this->createAdmin();

        $response = $this->actingAs($admin)
            ->post('/proposal', $this->validProposalData([
                'desa' => '',
                'rekomendasi' => '',
                'pengirim' => '',
                'penerima' => '',
            ]));

        $proposal = $this->proposal('PRP-099/KESRA/2026');

        $response->assertRedirect(route('proposal.show', $proposal));
        $this->assertDatabaseHas('lembaga', [
            'nomor_skt_ijop' => 'SKT-099/KESRA/2026',
            'desa' => null,
        ]);
        $this->assertDatabaseHas('proposals', [
            'nomor_proposal' => 'PRP-099/KESRA/2026',
            'rekomendasi' => null,
            'pengirim' => null,
            'penerima' => null,
        ]);

        $this->actingAs($admin)
            ->get(route('proposal.show', $proposal))
            ->assertOk()
            ->assertSee('—');
    }

    public function test_admin_can_store_strip_as_optional_field_value(): void
    {
        $admin = $this->createAdmin();

        $this->actingAs($admin)
            ->post('/proposal', $this->validProposalData([
                'desa' => '-',
                'rekomendasi' => '-',
                'pengirim' => '-',
                'penerima' => '-',
            ]))
            ->assertRedirect();

        $this->assertDatabaseHas('lembaga', [
            'nomor_skt_ijop' => 'SKT-099/KESRA/2026',
            'desa' => '-',
        ]);
        $this->assertDatabaseHas('proposals', [
            'nomor_proposal' => 'PRP-099/KESRA/2026',
            'rekomendasi' => '-',
            'pengirim' => '-',
            'penerima' => '-',
        ]);
    }

    public function test_nomor_proposal_and_dates_remain_required_for_single_input(): void
    {
        $admin = $this->createAdmin();

        foreach ([
            'nomor_proposal' => 'Nomor proposal wajib diisi.',
            'tanggal_proposal' => 'Tanggal proposal wajib diisi.',
            'tanggal_masuk' => 'Tanggal masuk wajib diisi.',
        ] as $field => $message) {
            $this->actingAs($admin)
                ->from('/proposal/create')
                ->post('/proposal', $this->validProposalData([$field => '']))
                ->assertSessionHasErrors([$field => $message]);
        }

        $this->assertDatabaseMissing('lembaga', ['nomor_skt_ijop' => 'SKT-099/KESRA/2026']);
        $this->assertDatabaseMissing('proposals', ['nomor_skt_ijop' => 'SKT-099/KESRA/2026']);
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
            ->get(route('proposal.show', $this->proposal('PRP-099/KESRA/2026')))
            ->assertOk()
            ->assertSee('Masjid Al-Ikhlas')
            ->assertSee('Nomor HP')
            ->assertSee('081234567890')
            ->assertSee('Bank Jatim 0012 3456 7890');
    }

    public function test_storing_proposal_for_registered_lembaga_reuses_lembaga_and_ignores_changed_institution_fields(): void
    {
        $admin = $this->createAdmin();
        $jumlahLembaga = Lembaga::query()->count();

        $response = $this->actingAs($admin)
            ->post('/proposal', $this->validProposalData([
                'nomor_skt_ijop' => 'skt-040/kesra/2027',
                'nomor_proposal' => 'PRP-099/KESRA/2026',
                'nama_lembaga' => 'Nama Lembaga Palsu',
                'jenis' => 'Ponpes',
                'ketua' => 'Ketua Palsu',
                'nomor_hp' => '081200000000',
                'alamat' => 'Alamat Palsu',
                'kecamatan' => 'Pare',
                'desa' => 'Desa Palsu',
                'nomor_rekening_bank_jatim' => '999999999999',
            ]));

        $proposal = $this->proposal('PRP-099/KESRA/2026');

        $response->assertRedirect(route('proposal.show', $proposal));
        $this->assertDatabaseCount('lembaga', $jumlahLembaga);
        $this->assertDatabaseHas('lembaga', [
            'nomor_skt_ijop' => 'SKT-040/KESRA/2027',
            'nama_lembaga' => 'Masjid Al-Hikmah',
            'jenis' => 'Masjid',
            'ketua' => 'H. Fauzan',
            'kecamatan' => 'Ngasem',
        ]);
        $this->assertDatabaseHas('proposals', [
            'nomor_skt_ijop' => 'SKT-040/KESRA/2027',
            'nomor_proposal' => 'PRP-099/KESRA/2026',
        ]);
    }

    public function test_multiple_proposals_can_be_stored_for_the_same_lembaga(): void
    {
        $admin = $this->createAdmin();
        $jumlahProposal = Proposal::query()->count();
        $jumlahLembaga = Lembaga::query()->count();

        $this->actingAs($admin)
            ->post('/proposal', $this->validProposalData([
                'nomor_proposal' => 'PRP-099/KESRA/2026',
            ]))
            ->assertRedirect();

        $this->actingAs($admin)
            ->post('/proposal', [
                'nomor_skt_ijop' => 'skt-099/kesra/2026',
                'nomor_proposal' => 'PRP-100/KESRA/2026',
                'tanggal_proposal' => '2026-12-02',
                'tanggal_masuk' => '2026-12-04',
                'rekomendasi' => 'Drs. H. Mulyono, M.M.',
                'nilai_rab' => 'Rp 7.500.000',
                'peruntukan' => 'Penambahan penerangan',
                'pengirim' => 'Ahmad Fauzi',
                'penerima' => 'Rina Kusumawardani',
            ])
            ->assertRedirect();

        $this->assertDatabaseCount('proposals', $jumlahProposal + 2);
        $this->assertDatabaseCount('lembaga', $jumlahLembaga + 1);
        $this->assertSame(2, Proposal::query()->where('nomor_skt_ijop', 'SKT-099/KESRA/2026')->count());
        $this->assertDatabaseHas('proposals', [
            'nomor_proposal' => 'PRP-100/KESRA/2026',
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

        $this->assertDatabaseMissing('lembaga', [
            'nomor_skt_ijop' => 'SKT-099/KESRA/2026',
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

        $this->assertDatabaseHas('lembaga', [
            'nomor_skt_ijop' => 'SKT-099/KESRA/2026',
            'jenis' => 'Ponpes',
        ]);
        $this->assertDatabaseHas('proposals', [
            'nomor_skt_ijop' => 'SKT-099/KESRA/2026',
            'nomor_proposal' => 'PRP-099/KESRA/2026',
        ]);

        $this->actingAs($admin)
            ->get(route('proposal.show', $this->proposal('PRP-099/KESRA/2026')))
            ->assertOk()
            ->assertSee('Jenis Lembaga')
            ->assertSee('Ponpes');
    }

    public function test_nomor_skt_ijop_check_endpoint_returns_registered_institution(): void
    {
        $admin = $this->createAdmin();

        $this->actingAs($admin)
            ->getJson(route('proposal.cek-skt', ['nomor_skt_ijop' => 'skt-040/kesra/2027']))
            ->assertOk()
            ->assertJson([
                'terdaftar' => true,
                'nama_lembaga' => 'Masjid Al-Hikmah',
                'lembaga' => [
                    'nomor_skt_ijop' => 'SKT-040/KESRA/2027',
                    'nama_lembaga' => 'Masjid Al-Hikmah',
                    'jenis' => 'Masjid',
                    'ketua' => 'H. Fauzan',
                    'kecamatan' => 'Ngasem',
                ],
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
            ->assertSee('5 dari 26 proposal')
            ->assertSee('Total RAB hasil Rp 450.000.000')
            ->assertSee('Masjid Al-Hikmah')
            ->assertDontSee('Musholla Nurul Huda')
            ->assertSee('Reset');
    }

    public function test_search_is_case_insensitive_and_accepts_multiple_terms(): void
    {
        $this->actingAs($this->createAdmin())
            ->get('/proposal?q=FAUZAN+NGASEM')
            ->assertOk()
            ->assertSee('Masjid Al-Hikmah')
            ->assertSee('3 dari 26 proposal')
            ->assertDontSee('Panti Asuhan Muhammadiyah');
    }

    public function test_search_by_document_number_and_status_works(): void
    {
        $admin = $this->createAdmin();

        $this->actingAs($admin)
            ->get('/proposal?q=IJOP-015')
            ->assertOk()
            ->assertSee('Panti Asuhan Muhammadiyah')
            ->assertSee('2 dari 26 proposal')
            ->assertDontSee('Masjid Al-Hikmah');

        $this->actingAs($admin)
            ->get('/proposal?q=survey+lokasi')
            ->assertOk()
            ->assertSee('4 dari 26 proposal');
    }

    public function test_search_without_matches_shows_empty_state(): void
    {
        $this->actingAs($this->createAdmin())
            ->get('/proposal?q=zzz-tidak-ada')
            ->assertOk()
            ->assertSee('0 dari 26 proposal')
            ->assertSee('Tidak ada proposal yang cocok dengan pencarian')
            ->assertSee('Reset pencarian')
            ->assertDontSee('Masjid Al-Hikmah');
    }

    public function test_blank_search_shows_all_proposals_again(): void
    {
        $this->actingAs($this->createAdmin())
            ->get('/proposal?q=%20%20')
            ->assertOk()
            ->assertSee('26 proposal')
            ->assertSee('Total RAB Rp 2.790.000.000')
            ->assertDontSee('Hasil pencarian');
    }

    public function test_guests_are_redirected_from_updating_progress(): void
    {
        $proposal = $this->proposal('PRP-001/KESRA/2026');

        $this->patch(route('proposal.progres.update', $proposal), ['progres' => 'Survey Lokasi'])
            ->assertRedirect('/login');

        $this->assertDatabaseHas('proposals', [
            'id' => $proposal->id,
            'progres' => 'Verifikasi Berkas',
        ]);
    }

    public function test_admin_can_update_proposal_progress(): void
    {
        $admin = $this->createAdmin();
        $proposal = $this->proposal('PRP-001/KESRA/2026');

        $response = $this->actingAs($admin)
            ->patch(route('proposal.progres.update', $proposal), [
                'progres' => 'Survey Lokasi',
                'tanggal' => '2026-12-21',
                'tindak_lanjut_survey' => 'lanjut',
            ]);

        $response->assertRedirect(route('proposal.show', $proposal));
        $response->assertSessionHas('status', 'Progres proposal Masjid Al-Hikmah diubah menjadi Survey Lokasi.');
        $this->assertDatabaseHas('proposals', [
            'id' => $proposal->id,
            'progres' => 'Survey Lokasi',
            'tindak_lanjut_survey' => 'lanjut',
            'alasan_survey_ditolak' => null,
        ]);

        $proposal->refresh();
        $this->assertSame('2026-12-21', $proposal->tanggal_survey_lokasi?->toDateString());

        $this->actingAs($admin)
            ->get(route('proposal.show', $proposal))
            ->assertOk()
            ->assertSee('aria-valuenow="40"', false)
            ->assertSee('aria-current="step"', false)
            ->assertSee('21 Desember 2026');
    }

    public function test_survey_stage_requires_valid_follow_up_choice(): void
    {
        $admin = $this->createAdmin();
        $proposal = $this->proposal('PRP-001/KESRA/2026');

        $this->actingAs($admin)
            ->from(route('proposal.show', $proposal))
            ->patch(route('proposal.progres.update', $proposal), [
                'progres' => 'Survey Lokasi',
                'tanggal' => '2026-12-21',
            ])
            ->assertRedirect(route('proposal.show', $proposal))
            ->assertSessionHasErrors([
                'tindak_lanjut_survey' => 'Tindak lanjut survey lokasi wajib dipilih.',
            ]);

        $this->actingAs($admin)
            ->from(route('proposal.show', $proposal))
            ->patch(route('proposal.progres.update', $proposal), [
                'progres' => 'Survey Lokasi',
                'tanggal' => '2026-12-21',
                'tindak_lanjut_survey' => 'tidak-dikenal',
            ])
            ->assertRedirect(route('proposal.show', $proposal))
            ->assertSessionHasErrors([
                'tindak_lanjut_survey' => 'Tindak lanjut survey lokasi tidak valid.',
            ]);

        $this->assertDatabaseHas('proposals', [
            'id' => $proposal->id,
            'progres' => 'Verifikasi Berkas',
            'tindak_lanjut_survey' => null,
        ]);
    }

    public function test_rejected_survey_requires_reason(): void
    {
        $admin = $this->createAdmin();
        $proposal = $this->proposal('PRP-001/KESRA/2026');

        $this->actingAs($admin)
            ->from(route('proposal.show', $proposal))
            ->patch(route('proposal.progres.update', $proposal), [
                'progres' => 'Survey Lokasi',
                'tanggal' => '2026-12-21',
                'tindak_lanjut_survey' => 'ditolak',
                'alasan_survey_ditolak' => '   ',
            ])
            ->assertRedirect(route('proposal.show', $proposal))
            ->assertSessionHasErrors([
                'alasan_survey_ditolak' => 'Alasan ditolak wajib diisi.',
            ]);

        $this->assertDatabaseHas('proposals', [
            'id' => $proposal->id,
            'progres' => 'Verifikasi Berkas',
            'tindak_lanjut_survey' => null,
            'alasan_survey_ditolak' => null,
        ]);
    }

    public function test_rejected_survey_saves_reason_and_blocks_later_stages(): void
    {
        $admin = $this->createAdmin();
        $proposal = $this->proposal('PRP-001/KESRA/2026');

        $this->actingAs($admin)
            ->patch(route('proposal.progres.update', $proposal), [
                'progres' => 'Survey Lokasi',
                'tanggal' => '2026-12-21',
                'tindak_lanjut_survey' => 'ditolak',
                'alasan_survey_ditolak' => 'Lokasi tidak sesuai peruntukan.',
            ])
            ->assertRedirect(route('proposal.show', $proposal))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('proposals', [
            'id' => $proposal->id,
            'progres' => 'Survey Lokasi',
            'tindak_lanjut_survey' => 'ditolak',
            'alasan_survey_ditolak' => 'Lokasi tidak sesuai peruntukan.',
        ]);

        $proposal->refresh();
        $this->assertSame('2026-12-21', $proposal->tanggal_survey_lokasi?->toDateString());

        $this->actingAs($admin)
            ->get(route('proposal.show', $proposal))
            ->assertOk()
            ->assertSee('Survey lokasi ditolak: Lokasi tidak sesuai peruntukan.')
            ->assertSee('Tindak Lanjut: Ditolak')
            ->assertSee('Ubah Tindak Lanjut')
            ->assertSee('aria-label="Progres ke tahap Diusulkan terkunci karena survey lokasi ditolak"', false)
            ->assertSee('aria-label="Ubah progres ke tahap Berkas Masuk"', false);

        $this->actingAs($admin)
            ->from(route('proposal.show', $proposal))
            ->patch(route('proposal.progres.update', $proposal), [
                'progres' => 'Diusulkan',
                'tanggal' => '2027-01-05',
                'nilai_realisasi' => 'Rp 80.000.000',
                'tahun_diusulkan' => now()->year + 1,
            ])
            ->assertRedirect(route('proposal.show', $proposal))
            ->assertSessionHasErrors([
                'progres' => 'Progres tidak dapat dilanjutkan karena survey lokasi ditolak.',
            ]);

        $this->assertDatabaseHas('proposals', [
            'id' => $proposal->id,
            'progres' => 'Survey Lokasi',
            'tanggal_diusulkan' => null,
            'nilai_realisasi' => null,
        ]);
    }

    public function test_rejected_survey_can_be_changed_to_lanjut_and_unlocks_progress(): void
    {
        $admin = $this->createAdmin();
        $proposal = $this->proposal('PRP-001/KESRA/2026');

        $proposal->update([
            'progres' => 'Survey Lokasi',
            'tanggal_survey_lokasi' => '2026-12-21',
            'tindak_lanjut_survey' => 'ditolak',
            'alasan_survey_ditolak' => 'Lokasi tidak sesuai peruntukan.',
        ]);

        $this->actingAs($admin)
            ->patch(route('proposal.progres.update', $proposal), [
                'progres' => 'Survey Lokasi',
                'tanggal' => '2026-12-21',
                'tindak_lanjut_survey' => 'lanjut',
                'alasan_survey_ditolak' => 'Alasan lama harus diabaikan.',
            ])
            ->assertRedirect(route('proposal.show', $proposal))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('proposals', [
            'id' => $proposal->id,
            'progres' => 'Survey Lokasi',
            'tindak_lanjut_survey' => 'lanjut',
            'alasan_survey_ditolak' => null,
        ]);

        $this->actingAs($admin)
            ->patch(route('proposal.progres.update', $proposal), [
                'progres' => 'Diusulkan',
                'tanggal' => '2027-01-05',
                'nilai_realisasi' => 'Rp 80.000.000',
                'tahun_diusulkan' => now()->year + 1,
            ])
            ->assertRedirect(route('proposal.show', $proposal))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('proposals', [
            'id' => $proposal->id,
            'progres' => 'Diusulkan',
            'nilai_realisasi' => 80000000,
        ]);
    }

    public function test_moving_progress_before_survey_clears_follow_up_and_reason(): void
    {
        $proposal = $this->proposal('PRP-001/KESRA/2026');

        $proposal->update([
            'progres' => 'Survey Lokasi',
            'tanggal_survey_lokasi' => '2026-12-21',
            'tindak_lanjut_survey' => 'ditolak',
            'alasan_survey_ditolak' => 'Lokasi tidak sesuai peruntukan.',
        ]);

        $this->actingAs($this->createAdmin())
            ->patch(route('proposal.progres.update', $proposal), [
                'progres' => 'Verifikasi Berkas',
                'tanggal' => '2026-12-20',
            ])
            ->assertRedirect(route('proposal.show', $proposal))
            ->assertSessionHasNoErrors();

        $proposal->refresh();
        $this->assertSame('Verifikasi Berkas', $proposal->progres);
        $this->assertNull($proposal->tanggal_survey_lokasi);
        $this->assertNull($proposal->tindak_lanjut_survey);
        $this->assertNull($proposal->alasan_survey_ditolak);
    }

    public function test_updating_proposal_progress_rejects_unknown_stage(): void
    {
        $proposal = $this->proposal('PRP-001/KESRA/2026');

        $this->actingAs($this->createAdmin())
            ->from(route('proposal.show', $proposal))
            ->patch(route('proposal.progres.update', $proposal), [
                'progres' => 'Tahap Tidak Dikenal',
                'tanggal' => '2026-12-21',
            ])
            ->assertRedirect(route('proposal.show', $proposal))
            ->assertSessionHasErrors(['progres' => 'Tahap progres tidak valid.']);

        $this->assertDatabaseHas('proposals', [
            'id' => $proposal->id,
            'progres' => 'Verifikasi Berkas',
        ]);
    }

    public function test_updating_proposal_progress_requires_date_and_document_number(): void
    {
        $admin = $this->createAdmin();
        $proposal = $this->proposal('PRP-001/KESRA/2026');

        $this->actingAs($admin)
            ->from(route('proposal.show', $proposal))
            ->patch(route('proposal.progres.update', $proposal), [
                'progres' => 'Survey Lokasi',
                'tindak_lanjut_survey' => 'lanjut',
            ])
            ->assertRedirect(route('proposal.show', $proposal))
            ->assertSessionHasErrors(['tanggal' => 'Tanggal progres wajib diisi.']);

        foreach (['NPHD', 'SPP', 'SP2D'] as $tahap) {
            $this->actingAs($admin)
                ->from(route('proposal.show', $proposal))
                ->patch(route('proposal.progres.update', $proposal), [
                    'progres' => $tahap,
                    'tanggal' => '2027-01-10',
                    'nilai_realisasi' => 'Rp 10.000.000',
                ])
                ->assertRedirect(route('proposal.show', $proposal))
                ->assertSessionHasErrors(['nomor' => "Nomor {$tahap} wajib diisi."]);
        }

        $proposal->refresh();
        $this->assertSame('Verifikasi Berkas', $proposal->progres);
        $this->assertNull($proposal->tanggal_survey_lokasi);
    }

    public function test_proposal_detail_exposes_select_buttons_for_progress_steps(): void
    {
        $proposal = $this->proposal('PRP-001/KESRA/2026');

        $response = $this->actingAs($this->createAdmin())
            ->get(route('proposal.show', $proposal))
            ->assertOk()
            ->assertSee(route('proposal.progres.update', $proposal), false)
            ->assertSee('name="_method" value="PATCH"', false)
            ->assertSee('id="progressModal"', false)
            ->assertSee('name="tanggal"', false)
            ->assertSee('name="nomor"', false)
            ->assertSee('name="tindak_lanjut_survey"', false)
            ->assertSee('name="alasan_survey_ditolak"', false)
            ->assertSee('aria-label="Ubah progres ke tahap Survey Lokasi"', false)
            ->assertSee('aria-label="Ubah progres ke tahap SP2D"', false)
            ->assertSee('id="nphdModal"', false)
            ->assertSeeInOrder([
                'class="progress-step-action"',
                'aria-label="Ubah progres ke tahap Survey Lokasi"',
                'data-progres="Survey Lokasi"',
                'Pilih',
            ], false)
            ->assertSeeInOrder([
                'data-progres="NPHD"',
                'Pilih',
                'aria-label="Buat NPHD"',
                'aria-controls="nphdModal"',
                'Buat NPHD',
            ], false)
            ->assertDontSee('aria-label="Ubah progres ke tahap Verifikasi Berkas"', false)
            ->assertDontSee('progress-step-button', false);

        $this->assertSame(7, substr_count($response->getContent(), 'class="progress-step-action"'));
    }

    public function test_create_nphd_button_is_hidden_when_nphd_is_the_active_stage(): void
    {
        $admin = $this->createAdmin();
        $proposal = $this->proposal('PRP-001/KESRA/2026');
        $proposal->update(['progres' => 'NPHD']);

        $this->actingAs($admin)
            ->get(route('proposal.show', $proposal))
            ->assertOk()
            ->assertSee('aria-current="step"', false)
            ->assertDontSee('aria-label="Buat NPHD"', false)
            ->assertDontSee('aria-controls="nphdModal"', false);
    }

    public function test_admin_can_save_progress_date_and_document_number(): void
    {
        $admin = $this->createAdmin();
        $proposal = $this->proposal('PRP-001/KESRA/2026');

        $this->actingAs($admin)
            ->patch(route('proposal.progres.update', $proposal), [
                'progres' => 'NPHD',
                'tanggal' => '2027-01-15',
                'nomor' => ' 123/NPHD/2027 ',
                'nilai_realisasi' => 'Rp 87.500.000',
            ])
            ->assertRedirect(route('proposal.show', $proposal))
            ->assertSessionHasNoErrors();

        $proposal->refresh();
        $this->assertSame('NPHD', $proposal->progres);
        $this->assertSame('2027-01-15', $proposal->tanggal_nphd?->toDateString());
        $this->assertSame('123/NPHD/2027', $proposal->nomor_nphd);
        $this->assertSame(87500000, $proposal->nilai_realisasi);
        $this->assertNull($proposal->tanggal_verifikasi_berkas);

        $this->actingAs($admin)
            ->get(route('proposal.show', $proposal))
            ->assertOk()
            ->assertSee('15 Januari 2027')
            ->assertSee('No. NPHD: 123/NPHD/2027');
    }

    public function test_moving_progress_forward_keeps_previous_dates_and_numbers(): void
    {
        $admin = $this->createAdmin();
        $proposal = $this->proposal('PRP-001/KESRA/2026');

        $proposal->update([
            'progres' => 'NPHD',
            'tanggal_nphd' => '2027-01-10',
            'nomor_nphd' => 'NPHD-1',
            'nilai_realisasi' => 65000000,
        ]);

        $this->actingAs($admin)
            ->patch(route('proposal.progres.update', $proposal), [
                'progres' => 'SPP',
                'tanggal' => '2027-01-11',
                'nomor' => 'SPP-1',
                'nilai_realisasi' => 'Rp 65.000.000',
            ])
            ->assertRedirect(route('proposal.show', $proposal))
            ->assertSessionHasNoErrors();

        $proposal->refresh();
        $this->assertSame('SPP', $proposal->progres);
        $this->assertSame('2027-01-10', $proposal->tanggal_nphd?->toDateString());
        $this->assertSame('NPHD-1', $proposal->nomor_nphd);
        $this->assertSame('2027-01-11', $proposal->tanggal_spp?->toDateString());
        $this->assertSame('SPP-1', $proposal->nomor_spp);
        $this->assertSame(65000000, $proposal->nilai_realisasi);
    }

    public function test_moving_progress_backward_clears_later_dates_and_numbers(): void
    {
        $admin = $this->createAdmin();
        $proposal = $this->proposal('PRP-001/KESRA/2026');

        $proposal->update([
            'progres' => 'SP2D',
            'nilai_realisasi' => 72500000,
            'tanggal_berkas_masuk' => '2026-12-01',
            'tanggal_nphd' => '2027-01-10',
            'nomor_nphd' => 'NPHD-1',
            'tanggal_spp' => '2027-01-11',
            'nomor_spp' => 'SPP-1',
            'tanggal_sp2d' => '2027-01-12',
            'nomor_sp2d' => 'SP2D-1',
        ]);

        $this->actingAs($admin)
            ->patch(route('proposal.progres.update', $proposal), [
                'progres' => 'Survey Lokasi',
                'tanggal' => '2027-01-05',
                'tindak_lanjut_survey' => 'lanjut',
            ])
            ->assertRedirect(route('proposal.show', $proposal))
            ->assertSessionHasNoErrors();

        $proposal->refresh();
        $this->assertSame('Survey Lokasi', $proposal->progres);
        $this->assertNull($proposal->nilai_realisasi);
        $this->assertSame('2026-12-01', $proposal->tanggal_berkas_masuk?->toDateString());
        $this->assertSame('2027-01-05', $proposal->tanggal_survey_lokasi?->toDateString());
        $this->assertNull($proposal->tanggal_nphd);
        $this->assertNull($proposal->nomor_nphd);
        $this->assertNull($proposal->tanggal_spp);
        $this->assertNull($proposal->nomor_spp);
        $this->assertNull($proposal->tanggal_sp2d);
        $this->assertNull($proposal->nomor_sp2d);
    }

    public function test_moving_progress_forward_before_diusulkan_keeps_imported_realization_value(): void
    {
        $admin = $this->createAdmin();
        $proposal = $this->proposal('PRP-001/KESRA/2026');

        $proposal->update([
            'progres' => 'Berkas Masuk',
            'nilai_realisasi' => 78000000,
        ]);

        $this->actingAs($admin)
            ->patch(route('proposal.progres.update', $proposal), [
                'progres' => 'Verifikasi Berkas',
                'tanggal' => '2027-01-05',
            ])
            ->assertRedirect(route('proposal.show', $proposal))
            ->assertSessionHasNoErrors();

        $proposal->refresh();
        $this->assertSame('Verifikasi Berkas', $proposal->progres);
        $this->assertSame(78000000, $proposal->nilai_realisasi);
    }

    public function test_admin_can_update_proposal_progress_to_sp2d(): void
    {
        $admin = $this->createAdmin();
        $proposal = $this->proposal('PRP-001/KESRA/2026');

        $this->actingAs($admin)
            ->patch(route('proposal.progres.update', $proposal), [
                'progres' => 'SP2D',
                'tanggal' => '2027-02-01',
                'nomor' => 'SP2D-001',
                'nilai_realisasi' => 'Rp 80.000.000',
            ])
            ->assertRedirect(route('proposal.show', $proposal))
            ->assertSessionHas('status', 'Progres proposal Masjid Al-Hikmah diubah menjadi SP2D.');

        $this->assertDatabaseHas('proposals', [
            'id' => $proposal->id,
            'progres' => 'SP2D',
            'nilai_realisasi' => 80000000,
        ]);

        $this->actingAs($admin)
            ->get(route('proposal.show', $proposal))
            ->assertOk()
            ->assertSee('aria-valuenow="90"', false)
            ->assertSee('No. SP2D: SP2D-001');
    }

    public function test_consecutive_year_award_is_blocked_for_regular_lembaga(): void
    {
        $admin = $this->createAdmin();
        $proposal = $this->proposal('PRP-001/KESRA/2026');
        $tahunIni = (int) now()->year;

        $this->proposalLainUntukLembaga($proposal, 'PRP-901/KESRA/2026', 'Realisasi', [
            'tahun_diusulkan' => $tahunIni,
        ]);

        $this->actingAs($admin)
            ->from(route('proposal.show', $proposal))
            ->patch(route('proposal.progres.update', $proposal), [
                'progres' => 'Diusulkan',
                'tanggal' => '2027-01-05',
                'nilai_realisasi' => 'Rp 80.000.000',
                'tahun_diusulkan' => $tahunIni + 1,
            ])
            ->assertRedirect(route('proposal.show', $proposal))
            ->assertSessionHasErrors([
                'tahun_diusulkan' => "Lembaga ini sudah menerima dana hibah pada tahun {$tahunIni}. Hibah tidak dapat diberikan secara berurutan pada tahun ".($tahunIni + 1).'.',
            ]);

        $this->assertDatabaseHas('proposals', [
            'id' => $proposal->id,
            'progres' => 'Verifikasi Berkas',
            'tahun_diusulkan' => null,
        ]);
    }

    public function test_consecutive_year_award_is_blocked_when_existing_year_is_after_selected_year(): void
    {
        $admin = $this->createAdmin();
        $proposal = $this->proposal('PRP-001/KESRA/2026');
        $tahunIni = (int) now()->year;

        $this->proposalLainUntukLembaga($proposal, 'PRP-902/KESRA/2026', 'NPHD', [
            'tahun_diusulkan' => $tahunIni + 2,
        ]);

        $this->actingAs($admin)
            ->from(route('proposal.show', $proposal))
            ->patch(route('proposal.progres.update', $proposal), [
                'progres' => 'Diusulkan',
                'tanggal' => '2027-01-05',
                'nilai_realisasi' => 'Rp 80.000.000',
                'tahun_diusulkan' => $tahunIni + 1,
            ])
            ->assertRedirect(route('proposal.show', $proposal))
            ->assertSessionHasErrors([
                'tahun_diusulkan' => 'Lembaga ini sudah menerima dana hibah pada tahun '.($tahunIni + 2).'. Hibah tidak dapat diberikan secara berurutan pada tahun '.($tahunIni + 1).'.',
            ]);
    }

    public function test_award_with_gap_year_is_allowed(): void
    {
        $admin = $this->createAdmin();
        $proposal = $this->proposal('PRP-001/KESRA/2026');
        $tahunIni = (int) now()->year;

        $this->proposalLainUntukLembaga($proposal, 'PRP-903/KESRA/2026', 'Realisasi', [
            'tahun_diusulkan' => $tahunIni,
        ]);

        $this->actingAs($admin)
            ->patch(route('proposal.progres.update', $proposal), [
                'progres' => 'Diusulkan',
                'tanggal' => '2027-01-05',
                'nilai_realisasi' => 'Rp 80.000.000',
                'tahun_diusulkan' => $tahunIni + 2,
            ])
            ->assertRedirect(route('proposal.show', $proposal))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('proposals', [
            'id' => $proposal->id,
            'progres' => 'Diusulkan',
            'tahun_diusulkan' => $tahunIni + 2,
        ]);
    }

    public function test_badan_lembaga_can_receive_award_every_year(): void
    {
        $admin = $this->createAdmin();
        $proposal = $this->proposal('PRP-001/KESRA/2026');
        $tahunIni = (int) now()->year;

        Lembaga::query()
            ->whereKey($proposal->nomor_skt_ijop)
            ->update(['jenis' => 'Badan/Lembaga']);

        $this->proposalLainUntukLembaga($proposal, 'PRP-904/KESRA/2026', 'Realisasi', [
            'tahun_diusulkan' => $tahunIni,
        ]);

        $this->actingAs($admin)
            ->patch(route('proposal.progres.update', $proposal), [
                'progres' => 'Diusulkan',
                'tanggal' => '2027-01-05',
                'nilai_realisasi' => 'Rp 80.000.000',
                'tahun_diusulkan' => $tahunIni + 1,
            ])
            ->assertRedirect(route('proposal.show', $proposal))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('proposals', [
            'id' => $proposal->id,
            'progres' => 'Diusulkan',
            'tahun_diusulkan' => $tahunIni + 1,
        ]);
    }

    public function test_other_lembaga_award_does_not_block_consecutive_year_choice(): void
    {
        $admin = $this->createAdmin();
        $proposal = $this->proposal('PRP-001/KESRA/2026');
        $lembagaLain = $this->proposal('PRP-002/KESRA/2026');
        $tahunIni = (int) now()->year;

        $this->proposalLainUntukLembaga($lembagaLain, 'PRP-907/KESRA/2026', 'Realisasi', [
            'tahun_diusulkan' => $tahunIni,
        ]);

        $this->actingAs($admin)
            ->patch(route('proposal.progres.update', $proposal), [
                'progres' => 'Diusulkan',
                'tanggal' => '2027-01-05',
                'nilai_realisasi' => 'Rp 80.000.000',
                'tahun_diusulkan' => $tahunIni + 1,
            ])
            ->assertRedirect(route('proposal.show', $proposal))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('proposals', [
            'id' => $proposal->id,
            'progres' => 'Diusulkan',
            'tahun_diusulkan' => $tahunIni + 1,
        ]);
    }

    public function test_unprocessed_adjacent_proposal_does_not_block_award(): void
    {
        $admin = $this->createAdmin();
        $proposal = $this->proposal('PRP-001/KESRA/2026');
        $tahunIni = (int) now()->year;

        $this->proposalLainUntukLembaga($proposal, 'PRP-905/KESRA/2026', 'Survey Lokasi', [
            'tanggal_proposal' => $tahunIni.'-05-10',
        ]);

        $this->actingAs($admin)
            ->patch(route('proposal.progres.update', $proposal), [
                'progres' => 'Diusulkan',
                'tanggal' => '2027-01-05',
                'nilai_realisasi' => 'Rp 80.000.000',
                'tahun_diusulkan' => $tahunIni + 1,
            ])
            ->assertRedirect(route('proposal.show', $proposal))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('proposals', [
            'id' => $proposal->id,
            'progres' => 'Diusulkan',
            'tahun_diusulkan' => $tahunIni + 1,
        ]);
    }

    public function test_changing_diusulkan_year_ignores_own_proposal_and_checks_others(): void
    {
        $admin = $this->createAdmin();
        $proposal = $this->proposal('PRP-001/KESRA/2026');
        $tahunIni = (int) now()->year;

        $this->actingAs($admin)
            ->patch(route('proposal.progres.update', $proposal), [
                'progres' => 'Diusulkan',
                'tanggal' => '2027-01-05',
                'nilai_realisasi' => 'Rp 80.000.000',
                'tahun_diusulkan' => $tahunIni + 1,
            ])
            ->assertRedirect(route('proposal.show', $proposal))
            ->assertSessionHasNoErrors();

        $this->actingAs($admin)
            ->patch(route('proposal.progres.update', $proposal), [
                'progres' => 'Diusulkan',
                'tanggal' => '2027-01-05',
                'nilai_realisasi' => 'Rp 80.000.000',
                'tahun_diusulkan' => $tahunIni + 2,
            ])
            ->assertRedirect(route('proposal.show', $proposal))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('proposals', [
            'id' => $proposal->id,
            'tahun_diusulkan' => $tahunIni + 2,
        ]);

        $this->proposalLainUntukLembaga($proposal, 'PRP-906/KESRA/2026', 'Realisasi', [
            'tahun_diusulkan' => $tahunIni,
        ]);

        $this->actingAs($admin)
            ->from(route('proposal.show', $proposal))
            ->patch(route('proposal.progres.update', $proposal), [
                'progres' => 'Diusulkan',
                'tanggal' => '2027-01-05',
                'nilai_realisasi' => 'Rp 80.000.000',
                'tahun_diusulkan' => $tahunIni + 1,
            ])
            ->assertRedirect(route('proposal.show', $proposal))
            ->assertSessionHasErrors([
                'tahun_diusulkan' => "Lembaga ini sudah menerima dana hibah pada tahun {$tahunIni}. Hibah tidak dapat diberikan secara berurutan pada tahun ".($tahunIni + 1).'.',
            ]);
    }

    public function test_moving_progress_to_diusulkan_requires_valid_placement_year(): void
    {
        $admin = $this->createAdmin();
        $proposal = $this->proposal('PRP-001/KESRA/2026');
        $tahunIni = (int) now()->year;

        $this->actingAs($admin)
            ->get(route('proposal.show', $proposal))
            ->assertOk()
            ->assertSee('Tempatkan Proposal di Tahun')
            ->assertSee('Tahun '.($tahunIni + 1))
            ->assertSee('Tahun '.($tahunIni + 2));

        $this->actingAs($admin)
            ->from(route('proposal.show', $proposal))
            ->patch(route('proposal.progres.update', $proposal), [
                'progres' => 'Diusulkan',
                'tanggal' => '2027-01-05',
                'nilai_realisasi' => 'Rp 80.000.000',
            ])
            ->assertRedirect(route('proposal.show', $proposal))
            ->assertSessionHasErrors([
                'tahun_diusulkan' => 'Tahun penempatan proposal wajib dipilih.',
            ]);

        foreach ([$tahunIni, $tahunIni + 3, 'tidak-valid'] as $tahun) {
            $this->actingAs($admin)
                ->from(route('proposal.show', $proposal))
                ->patch(route('proposal.progres.update', $proposal), [
                    'progres' => 'Diusulkan',
                    'tanggal' => '2027-01-05',
                    'nilai_realisasi' => 'Rp 80.000.000',
                    'tahun_diusulkan' => $tahun,
                ])
                ->assertRedirect(route('proposal.show', $proposal))
                ->assertSessionHasErrors([
                    'tahun_diusulkan' => 'Tahun penempatan proposal tidak valid.',
                ]);
        }

        $this->assertDatabaseHas('proposals', [
            'id' => $proposal->id,
            'progres' => 'Verifikasi Berkas',
            'tahun_diusulkan' => null,
        ]);
    }

    public function test_diusulkan_placement_year_is_stored_shown_retained_and_cleared(): void
    {
        $admin = $this->createAdmin();
        $proposal = $this->proposal('PRP-001/KESRA/2026');
        $tahunDipilih = (int) now()->year + 1;

        $this->actingAs($admin)
            ->patch(route('proposal.progres.update', $proposal), [
                'progres' => 'Diusulkan',
                'tanggal' => '2027-01-05',
                'nilai_realisasi' => 'Rp 80.000.000',
                'tahun_diusulkan' => $tahunDipilih,
            ])
            ->assertRedirect(route('proposal.show', $proposal))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('proposals', [
            'id' => $proposal->id,
            'progres' => 'Diusulkan',
            'tahun_diusulkan' => $tahunDipilih,
            'nilai_realisasi' => 80000000,
        ]);

        $this->actingAs($admin)
            ->get(route('proposal.show', $proposal))
            ->assertOk()
            ->assertSee('Tahun Penempatan: '.$tahunDipilih)
            ->assertSee('Ubah Tahun');

        $this->actingAs($admin)
            ->patch(route('proposal.progres.update', $proposal), [
                'progres' => 'Diusulkan',
                'tanggal' => '2027-01-05',
                'nilai_realisasi' => 'Rp 80.000.000',
                'tahun_diusulkan' => $tahunDipilih + 1,
            ])
            ->assertRedirect(route('proposal.show', $proposal))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('proposals', [
            'id' => $proposal->id,
            'tahun_diusulkan' => $tahunDipilih + 1,
        ]);

        $this->actingAs($admin)
            ->patch(route('proposal.progres.update', $proposal), [
                'progres' => 'NPHD',
                'tanggal' => '2027-02-01',
                'nomor' => 'NPHD-001',
                'nilai_realisasi' => 'Rp 80.000.000',
            ])
            ->assertRedirect(route('proposal.show', $proposal))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('proposals', [
            'id' => $proposal->id,
            'progres' => 'NPHD',
            'tahun_diusulkan' => $tahunDipilih + 1,
        ]);

        $this->actingAs($admin)
            ->patch(route('proposal.progres.update', $proposal), [
                'progres' => 'Survey Lokasi',
                'tanggal' => '2027-01-03',
                'tindak_lanjut_survey' => 'lanjut',
            ])
            ->assertRedirect(route('proposal.show', $proposal))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('proposals', [
            'id' => $proposal->id,
            'progres' => 'Survey Lokasi',
            'tahun_diusulkan' => null,
        ]);
    }

    public function test_moving_progress_to_diusulkan_requires_realization_value(): void
    {
        $admin = $this->createAdmin();
        $proposal = $this->proposal('PRP-001/KESRA/2026');

        $this->actingAs($admin)
            ->from(route('proposal.show', $proposal))
            ->patch(route('proposal.progres.update', $proposal), [
                'progres' => 'Diusulkan',
                'tanggal' => '2027-01-05',
                'tahun_diusulkan' => now()->year + 1,
            ])
            ->assertRedirect(route('proposal.show', $proposal))
            ->assertSessionHasErrors([
                'nilai_realisasi' => 'Nilai hibah/realisasi wajib diisi.',
            ]);

        $this->actingAs($admin)
            ->from(route('proposal.show', $proposal))
            ->patch(route('proposal.progres.update', $proposal), [
                'progres' => 'Diusulkan',
                'tanggal' => '2027-01-05',
                'nilai_realisasi' => '0',
                'tahun_diusulkan' => now()->year + 1,
            ])
            ->assertRedirect(route('proposal.show', $proposal))
            ->assertSessionHasErrors([
                'nilai_realisasi' => 'Nilai hibah/realisasi harus lebih dari nol.',
            ]);

        $this->assertDatabaseHas('proposals', [
            'id' => $proposal->id,
            'progres' => 'Verifikasi Berkas',
            'nilai_realisasi' => null,
        ]);
    }

    public function test_admin_can_set_realization_value_different_from_rab_when_moving_to_diusulkan(): void
    {
        $admin = $this->createAdmin();
        $proposal = $this->proposal('PRP-001/KESRA/2026');

        $this->actingAs($admin)
            ->patch(route('proposal.progres.update', $proposal), [
                'progres' => 'Diusulkan',
                'tanggal' => '2027-01-05',
                'nilai_realisasi' => 'Rp 87.500.000',
                'tahun_diusulkan' => now()->year + 1,
            ])
            ->assertRedirect(route('proposal.show', $proposal))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('proposals', [
            'id' => $proposal->id,
            'progres' => 'Diusulkan',
            'nilai_rab' => 95000000,
            'nilai_realisasi' => 87500000,
            'tahun_diusulkan' => now()->year + 1,
        ]);

        $this->actingAs($admin)
            ->get(route('proposal.show', $proposal))
            ->assertOk()
            ->assertSee('Nilai RAB')
            ->assertSee('Rp 95.000.000')
            ->assertSee('Nilai Realisasi')
            ->assertSee('Rp 87.500.000')
            ->assertSee('Nilai Hibah: Rp 87.500.000');
    }

    public function test_realization_value_is_used_on_proposal_list_and_dashboard(): void
    {
        $admin = $this->createAdmin();
        $proposal = $this->proposal('PRP-013/KESRA/2025');

        $proposal->update(['nilai_realisasi' => 80000000]);

        $this->actingAs($admin)
            ->get(route('proposal.show', $proposal))
            ->assertOk()
            ->assertSee('Rp 85.000.000')
            ->assertSee('Nilai Realisasi')
            ->assertSee('Rp 80.000.000');

        $this->actingAs($admin)
            ->get('/proposal')
            ->assertOk()
            ->assertSee('Nilai Realisasi')
            ->assertSee('Rp 80.000.000')
            ->assertSee('Rp 120.000.000');

        $this->actingAs($admin)
            ->get('/dashboard')
            ->assertOk()
            ->assertSee('Rp 2.185.000.000');
    }
}
