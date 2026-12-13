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
}
