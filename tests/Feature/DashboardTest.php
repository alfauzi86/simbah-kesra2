<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\ProposalSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardTest extends TestCase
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
        $this->get('/dashboard')->assertRedirect('/login');
    }

    public function test_dashboard_shows_summary_and_panels(): void
    {
        $this->actingAs($this->createAdmin())
            ->get('/dashboard')
            ->assertOk()
            ->assertSee('Dasbor Hibah')
            ->assertSee('Penerima Terdaftar')
            ->assertSee('Total Dana Hibah')
            ->assertSee('Calon Penerima')
            ->assertSee('Progres Penyaluran')
            ->assertSee('Rencana 2 Tahun ke Depan')
            ->assertSee('Komposisi Jenis Lembaga')
            ->assertSee('Sebaran per Kecamatan')
            ->assertSee('id="chartRencana"', false)
            ->assertSee('"rencana"', false)
            ->assertSee('id="chartJenis"', false)
            ->assertSee('"jenisLabels"', false)
            ->assertSee('"jenisData"', false);
    }

    public function test_year_filter_shows_only_the_selected_year(): void
    {
        $this->actingAs($this->createAdmin())
            ->get('/dashboard?tahun=2024')
            ->assertOk()
            ->assertSee('<option value="2024" selected', false)
            ->assertSee('tahun 2024')
            // Seluruh penyaluran 2024 berstatus tersalurkan.
            ->assertSee('100%')
            ->assertSee('0 kegiatan');
    }

    public function test_current_year_shows_recipients_in_progress(): void
    {
        $this->actingAs($this->createAdmin())
            ->get('/dashboard?tahun='.now()->year)
            ->assertOk()
            ->assertSee('tahun '.now()->year)
            ->assertSee('Proses Pencairan')
            ->assertDontSee('0 kegiatan');
    }

    public function test_invalid_year_falls_back_to_current_year(): void
    {
        $this->actingAs($this->createAdmin())
            ->get('/dashboard?tahun=1999')
            ->assertOk()
            ->assertSee('tahun '.now()->year)
            ->assertDontSee('tahun 1999');
    }

    public function test_recipient_table_and_candidates_section_are_removed(): void
    {
        $this->actingAs($this->createAdmin())
            ->get('/dashboard')
            ->assertOk()
            ->assertDontSee('Daftar Penerima Hibah')
            ->assertDontSee('id="tabel-penerima"', false)
            ->assertDontSee('id="pencarianPenerima"', false)
            ->assertDontSee('Calon Penerima Hibah '.(now()->year + 1))
            ->assertDontSee('Tahap usulan');
    }

    public function test_dashboard_uses_rupiah_format_and_proposal_note(): void
    {
        $this->actingAs($this->createAdmin())
            ->get('/dashboard')
            ->assertOk()
            ->assertSee('Rp ')
            ->assertSee('diambil dari data proposal')
            ->assertDontSee('placeholder (ilustrasi)');
    }

    public function test_dashboard_summary_and_chart_use_proposal_data(): void
    {
        $this->actingAs($this->createAdmin())
            ->get('/dashboard')
            ->assertOk()
            ->assertSee('15<span class="stat-unit">Lembaga</span>', false)
            ->assertSee('22<span class="stat-unit">Kegiatan</span>', false)
            ->assertSee('Rp 2.190.000.000')
            ->assertSee('4<span class="stat-unit">Usulan</span>', false);
    }

    public function test_year_filter_is_a_dropdown_defaulting_to_current_year(): void
    {
        $html = $this->actingAs($this->createAdmin())
            ->get('/dashboard')
            ->assertOk()
            ->getContent();

        $this->assertStringContainsString('<select id="tahun" name="tahun"', $html);
        $this->assertStringContainsString('data-auto-submit', $html);
        $this->assertStringContainsString('<option value="2021"', $html);
        $this->assertMatchesRegularExpression(
            '/<option value="'.now()->year.'"\s+selected>/',
            $html,
        );
        $this->assertStringNotContainsString('class="year-tab', $html);
    }

    public function test_year_dropdown_marks_the_selected_year(): void
    {
        $html = $this->actingAs($this->createAdmin())
            ->get('/dashboard?tahun=2024')
            ->assertOk()
            ->getContent();

        $this->assertMatchesRegularExpression('/<option value="2024"\s+selected>/', $html);
        $this->assertDoesNotMatchRegularExpression(
            '/<option value="'.now()->year.'"\s+selected>/',
            $html,
        );
    }

    public function test_progress_panel_renders_status_and_progress_bar(): void
    {
        $this->actingAs($this->createAdmin())
            ->get('/dashboard')
            ->assertOk()
            ->assertSee('role="progressbar"', false)
            ->assertSee('Tersalurkan')
            ->assertSee('Proses Pencairan')
            ->assertSee('kegiatan');
    }

    public function test_analysis_panels_expose_grouped_data(): void
    {
        $this->actingAs($this->createAdmin())
            ->get('/dashboard')
            ->assertOk()
            ->assertSee('Masjid')
            ->assertSee('Organisasi')
            ->assertSee('Ngasem')
            ->assertSee('Lembaga')
            ->assertSee('"proposal"', false)
            ->assertSee('"rab"', false);
    }

    public function test_candidate_card_shows_two_year_plan_total(): void
    {
        $this->actingAs($this->createAdmin())
            ->get('/dashboard')
            ->assertOk()
            ->assertSee('4<span class="stat-unit">Usulan</span>', false)
            ->assertSee('Rencana '.(now()->year + 1).' &amp; '.(now()->year + 2), false);
    }
}
