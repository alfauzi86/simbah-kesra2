<?php

namespace Tests\Feature;

use App\Models\Lembaga;
use App\Models\Proposal;
use App\Models\User;
use Database\Seeders\ProposalSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LembagaTest extends TestCase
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

    public function test_guests_are_redirected_to_login(): void
    {
        $this->get('/lembaga')->assertRedirect('/login');
    }

    public function test_guests_are_redirected_from_lembaga_detail(): void
    {
        $lembaga = Lembaga::query()->findOrFail('SKT-040/KESRA/2027');

        $this->get(route('lembaga.show', $lembaga))->assertRedirect('/login');
    }

    public function test_admin_can_open_lembaga_page(): void
    {
        $this->actingAs($this->createAdmin())
            ->get('/lembaga')
            ->assertOk()
            ->assertSee('Data Lembaga')
            ->assertSee('Total Lembaga')
            ->assertSee('15<span>lembaga</span>', false)
            ->assertSee('26<span>proposal</span>', false)
            ->assertSee('Daftar Lembaga')
            ->assertSee('15 lembaga', false)
            ->assertSee('26 proposal', false);
    }

    public function test_lembaga_table_shows_institution_data_and_proposal_count(): void
    {
        $masjid = Lembaga::query()->findOrFail('SKT-040/KESRA/2027');

        $this->actingAs($this->createAdmin())
            ->get('/lembaga')
            ->assertOk()
            ->assertSee('data-lembaga="SKT-040/KESRA/2027"', false)
            ->assertSee('Masjid Al-Hikmah')
            ->assertSee('H. Fauzan')
            ->assertSee('Jl. Ahmad Yani No. 12')
            ->assertSee('3 proposal')
            ->assertSee('data-lembaga="IJOP-015/2023"', false)
            ->assertSee('Panti Asuhan Muhammadiyah')
            ->assertSee('2 proposal')
            ->assertSee('0012 3456 7825')
            ->assertSee('href="'.route('lembaga.show', $masjid).'"', false)
            ->assertSee('aria-label="Lihat detail lembaga Masjid Al-Hikmah"', false);
    }

    public function test_admin_can_open_lembaga_detail_with_summary(): void
    {
        $masjid = Lembaga::query()->findOrFail('SKT-040/KESRA/2027');

        $this->actingAs($this->createAdmin())
            ->get(route('lembaga.show', $masjid))
            ->assertOk()
            ->assertSee('Detail Lembaga')
            ->assertSee('Masjid Al-Hikmah')
            ->assertSee('SKT-040/KESRA/2027')
            ->assertSee('H. Fauzan')
            ->assertSee('Jl. Ahmad Yani No. 12')
            ->assertSee('Ngasem')
            ->assertSee('Bank Jatim 0012 3456 7823')
            ->assertSee('Total Nilai RAB')
            ->assertSee('Rp 275.000.000')
            ->assertSee('Realisasi')
            ->assertSee('1 proposal')
            ->assertSee('Rp 80.000.000')
            ->assertSee('Masih Diproses')
            ->assertSee('2 proposal')
            ->assertSee('PRP-023/KESRA/2027');
    }

    public function test_lembaga_detail_shows_only_its_proposals_with_detail_buttons(): void
    {
        $masjid = Lembaga::query()->findOrFail('SKT-040/KESRA/2027');

        $response = $this->actingAs($this->createAdmin())
            ->get(route('lembaga.show', $masjid))
            ->assertOk()
            ->assertSee('Riwayat Proposal')
            ->assertSee('PRP-023/KESRA/2027')
            ->assertSee('PRP-001/KESRA/2026')
            ->assertSee('PRP-020/KESRA/2022')
            ->assertDontSee('PRP-002/KESRA/2026');

        foreach (['PRP-023/KESRA/2027', 'PRP-001/KESRA/2026', 'PRP-020/KESRA/2022'] as $nomor) {
            $proposal = Proposal::query()->where('nomor_proposal', $nomor)->firstOrFail();

            $response
                ->assertSee('href="'.route('proposal.show', $proposal).'"', false)
                ->assertSee('aria-label="Lihat detail proposal '.$nomor.'"', false);
        }

        $proposal = Proposal::query()->where('nomor_proposal', 'PRP-023/KESRA/2027')->firstOrFail();

        $this->get(route('proposal.show', $proposal))
            ->assertOk()
            ->assertSee('PRP-023/KESRA/2027');
    }

    public function test_lembaga_detail_uses_realization_value_different_from_rab(): void
    {
        $masjid = Lembaga::query()->findOrFail('SKT-040/KESRA/2027');
        $proposal = Proposal::query()
            ->where('nomor_proposal', 'PRP-020/KESRA/2022')
            ->firstOrFail();

        $proposal->update(['nilai_realisasi' => 78000000]);

        $this->actingAs($this->createAdmin())
            ->get(route('lembaga.show', $masjid))
            ->assertOk()
            ->assertSee('Rp 275.000.000')
            ->assertSee('1 proposal &middot; Rp 78.000.000', false)
            ->assertSee('Nilai Realisasi')
            ->assertSee('Rp 80.000.000')
            ->assertSee('Rp 78.000.000');
    }

    public function test_unknown_lembaga_slug_returns_not_found(): void
    {
        $this->actingAs($this->createAdmin())
            ->get('/lembaga/tidak-ada-123')
            ->assertNotFound();
    }

    public function test_search_filters_lembaga_by_name_case_insensitively(): void
    {
        $this->actingAs($this->createAdmin())
            ->get('/lembaga?q=MASJID')
            ->assertOk()
            ->assertSee('3 dari 15 lembaga')
            ->assertSee('Masjid Al-Hikmah')
            ->assertSee('Masjid Ar-Rahman')
            ->assertSee('Masjid Baitul Muttaqin')
            ->assertDontSee('Panti Asuhan Muhammadiyah')
            ->assertDontSee('Gereja GKJW Kediri');
    }

    public function test_search_filters_lembaga_by_document_number(): void
    {
        $this->actingAs($this->createAdmin())
            ->get('/lembaga?q=IJOP-015')
            ->assertOk()
            ->assertSee('1 dari 15 lembaga')
            ->assertSee('Panti Asuhan Muhammadiyah')
            ->assertDontSee('Masjid Al-Hikmah');
    }

    public function test_search_without_matches_shows_empty_state(): void
    {
        $this->actingAs($this->createAdmin())
            ->get('/lembaga?q=zzz-tidak-ada')
            ->assertOk()
            ->assertSee('0 dari 15 lembaga')
            ->assertSee('Tidak ada lembaga yang cocok dengan pencarian')
            ->assertSee('Reset pencarian');
    }
}
