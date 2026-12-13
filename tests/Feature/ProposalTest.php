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

    public function test_guests_are_redirected_from_proposal_detail(): void
    {
        $this->get('/proposal/1')->assertRedirect('/login');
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

    public function test_rows_expose_proposal_ids(): void
    {
        $this->actingAs($this->createAdmin())
            ->get('/proposal')
            ->assertOk()
            ->assertSee('data-proposal-id="1"', false)
            ->assertSee('data-proposal-id="12"', false);
    }

    public function test_each_proposal_has_a_detail_link(): void
    {
        $this->actingAs($this->createAdmin())
            ->get('/proposal')
            ->assertOk()
            ->assertSee('href="'.route('proposal.show', 1).'"', false)
            ->assertSee('href="'.route('proposal.show', 12).'"', false)
            ->assertSee('Lihat detail')
            ->assertSee('aria-label="Lihat detail proposal Masjid Al-Hikmah"', false);
    }

    public function test_admin_can_see_proposal_detail_with_all_fields(): void
    {
        $this->actingAs($this->createAdmin())
            ->get('/proposal/1')
            ->assertOk()
            ->assertSee('Masjid Al-Hikmah')
            ->assertSee('Identitas Proposal')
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
            ->get('/proposal/1')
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
            ->get('/proposal/999')
            ->assertNotFound();
    }
}
