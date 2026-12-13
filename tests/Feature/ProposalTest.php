<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProposalTest extends TestCase
{
    use RefreshDatabase;

    private function createAdmin(): User
    {
        return User::create([
            'name' => 'Administrator',
            'username' => 'admin@kesra',
            'password' => 'hibah@kesra86',
        ]);
    }

    public function test_guests_are_redirected_from_proposal_page(): void
    {
        $this->get('/proposal')->assertRedirect('/login');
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

    public function test_page_shows_total_rab_and_placeholder_note(): void
    {
        $this->actingAs($this->createAdmin())
            ->get('/proposal')
            ->assertOk()
            ->assertSee('12 proposal')
            ->assertSee('Total RAB Rp 1.320.000.000')
            ->assertSee('placeholder (ilustrasi)');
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

    public function test_rows_expose_ids_for_future_detail_page(): void
    {
        $this->actingAs($this->createAdmin())
            ->get('/proposal')
            ->assertOk()
            ->assertSee('data-proposal-id="1"', false)
            ->assertSee('data-proposal-id="12"', false);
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
            ->get('/proposal?q=ABDUL+MOJOROTO')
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
