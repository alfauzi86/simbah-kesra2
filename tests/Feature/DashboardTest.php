<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardTest extends TestCase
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

    public function test_guests_are_redirected_to_login(): void
    {
        $this->get('/dashboard')->assertRedirect('/login');
    }

    public function test_dashboard_shows_summary_and_recipients(): void
    {
        $this->actingAs($this->createAdmin())
            ->get('/dashboard')
            ->assertOk()
            ->assertSee('Dasbor Hibah')
            ->assertSee('Penerima Terdaftar')
            ->assertSee('Total Dana Hibah')
            ->assertSee('Masjid Al-Hikmah')
            ->assertSee('BAZNAS Kab. Kediri')
            ->assertSee('KONI Kab. Kediri');
    }

    public function test_year_filter_shows_only_the_selected_year(): void
    {
        $this->actingAs($this->createAdmin())
            ->get('/dashboard?tahun=2024')
            ->assertOk()
            ->assertSee('Tahun 2024')
            ->assertDontSee('Proses Pencairan');
    }

    public function test_current_year_shows_recipients_in_progress(): void
    {
        $this->actingAs($this->createAdmin())
            ->get('/dashboard?tahun='.now()->year)
            ->assertOk()
            ->assertSee('Tahun '.now()->year)
            ->assertSee('Proses Pencairan');
    }

    public function test_invalid_year_falls_back_to_current_year(): void
    {
        $this->actingAs($this->createAdmin())
            ->get('/dashboard?tahun=1999')
            ->assertOk()
            ->assertSee('Tahun '.now()->year)
            ->assertDontSee('Tahun 1999');
    }

    public function test_next_two_years_are_listed_as_candidates(): void
    {
        $this->actingAs($this->createAdmin())
            ->get('/dashboard')
            ->assertOk()
            ->assertSee('Calon Penerima Hibah '.(now()->year + 1))
            ->assertSee('Tahun '.(now()->year + 2))
            ->assertSee('Diusulkan')
            ->assertSee('Verifikasi')
            ->assertSee('Disetujui');
    }

    public function test_dashboard_uses_rupiah_format_and_placeholder_note(): void
    {
        $this->actingAs($this->createAdmin())
            ->get('/dashboard')
            ->assertOk()
            ->assertSee('Rp ')
            ->assertSee('placeholder (ilustrasi)');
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

    public function test_search_fields_are_available_for_recipients_and_candidates(): void
    {
        $tahunCalon = now()->year + 1;

        $this->actingAs($this->createAdmin())
            ->get('/dashboard')
            ->assertOk()
            ->assertSee('id="pencarianPenerima"', false)
            ->assertSee('data-search-target="tabel-penerima"', false)
            ->assertSee('id="pencarianCalon'.$tahunCalon.'"', false)
            ->assertSee('id="pencarianCalon'.($tahunCalon + 1).'"', false)
            ->assertSee('data-search-target="calon-'.$tahunCalon.'"', false)
            ->assertSee('data-search-target="calon-'.($tahunCalon + 1).'"', false)
            ->assertSee('aria-controls="tabel-penerima"', false)
            ->assertSee('aria-live="polite"', false)
            ->assertSee('data-search="Masjid Al-Hikmah', false)
            ->assertSee('data-search-empty', false);
    }
}
