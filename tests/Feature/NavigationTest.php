<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class NavigationTest extends TestCase
{
    use RefreshDatabase;

    private function createAdmin(): User
    {
        return User::create([
            'name' => 'Administrator',
            'username' => 'admin@kesra',
            'password' => 'hibah@kesra86',
            'role' => 'admin',
        ]);
    }

    public function test_guests_are_redirected_from_proposal_page(): void
    {
        $this->get('/proposal')->assertRedirect('/login');
    }

    public function test_admin_can_open_proposal_page(): void
    {
        $this->actingAs($this->createAdmin())
            ->get('/proposal')
            ->assertOk()
            ->assertSee('Data Proposal')
            ->assertSee('Manajemen Hibah')
            ->assertSee('Ringkasan Proposal')
            ->assertSee('Proposal Masuk');
    }

    public function test_navbar_contains_primary_navigation_links(): void
    {
        $response = $this->actingAs($this->createAdmin())->get('/dashboard');

        $response->assertOk()
            ->assertSee('Langsung ke konten')
            ->assertSee('Dasbor')
            ->assertSee('Data Proposal')
            ->assertSee('Data Lembaga')
            ->assertSee('Master NPHD')
            ->assertSee('Input Proposal')
            ->assertSee('aria-label="Navigasi utama"', false)
            ->assertSee('href="'.route('proposal.index').'"', false)
            ->assertSee('href="'.route('lembaga.index').'"', false)
            ->assertSee('href="'.route('nphd.index').'"', false)
            ->assertSee('href="'.route('proposal.create').'"', false)
            ->assertSee('id="main-content"', false);
    }

    public function test_navbar_has_accessible_mobile_toggle(): void
    {
        $this->actingAs($this->createAdmin())
            ->get('/dashboard')
            ->assertOk()
            ->assertSee('data-bs-target="#appNavbar"', false)
            ->assertSee('aria-controls="appNavbar"', false)
            ->assertSee('aria-expanded="false"', false)
            ->assertSee('aria-label="Buka menu navigasi"', false);
    }

    public function test_dashboard_link_is_marked_as_active(): void
    {
        $navbar = $this->navbarHtml(
            $this->actingAs($this->createAdmin())
                ->get('/dashboard')
                ->assertOk()
                ->getContent(),
        );

        $this->assertMatchesRegularExpression(
            '/class="nav-link app-nav-link is-active"\s+href="[^"]*\/dashboard"\s+aria-current="page"/',
            $navbar,
        );
        $this->assertSame(1, substr_count($navbar, 'aria-current="page"'));
    }

    public function test_proposal_link_is_marked_as_active(): void
    {
        $navbar = $this->navbarHtml(
            $this->actingAs($this->createAdmin())
                ->get('/proposal')
                ->assertOk()
                ->getContent(),
        );

        $this->assertMatchesRegularExpression(
            '/class="nav-link app-nav-link is-active"\s+href="[^"]*\/proposal"\s+aria-current="page"/',
            $navbar,
        );
        $this->assertSame(1, substr_count($navbar, 'aria-current="page"'));
    }

    public function test_lembaga_link_is_marked_as_active(): void
    {
        $navbar = $this->navbarHtml(
            $this->actingAs($this->createAdmin())
                ->get('/lembaga')
                ->assertOk()
                ->getContent(),
        );

        $this->assertMatchesRegularExpression(
            '/class="nav-link app-nav-link is-active"\s+href="[^"]*\/lembaga"\s+aria-current="page"/',
            $navbar,
        );
        $this->assertSame(1, substr_count($navbar, 'aria-current="page"'));
    }

    public function test_master_nphd_link_is_marked_as_active(): void
    {
        $navbar = $this->navbarHtml(
            $this->actingAs($this->createAdmin())
                ->get('/nphd')
                ->assertOk()
                ->getContent(),
        );

        $this->assertMatchesRegularExpression(
            '/class="nav-link app-nav-link is-active"\s+href="[^"]*\/nphd"\s+aria-current="page"/',
            $navbar,
        );
        $this->assertSame(1, substr_count($navbar, 'aria-current="page"'));
    }

    public function test_input_proposal_link_is_marked_as_active(): void
    {
        Http::fake([
            '*districts/3506.json' => Http::response([
                ['id' => '3506010', 'regency_id' => '3506', 'name' => 'MOJO'],
            ], 200),
        ]);

        $navbar = $this->navbarHtml(
            $this->actingAs($this->createAdmin())
                ->get('/proposal/create')
                ->assertOk()
                ->getContent(),
        );

        $this->assertMatchesRegularExpression(
            '/class="nav-link app-nav-link is-active"\s+href="[^"]*\/proposal\/create"\s+aria-current="page"/',
            $navbar,
        );
        $this->assertSame(1, substr_count($navbar, 'aria-current="page"'));
    }

    public function test_navbar_uses_kabupaten_kediri_emblem(): void
    {
        $navbar = $this->navbarHtml(
            $this->actingAs($this->createAdmin())
                ->get('/dashboard')
                ->assertOk()
                ->getContent(),
        );

        $this->assertStringContainsString('class="app-brand-mark"', $navbar);
        $this->assertStringContainsString('images/lambang-kabupaten-kediri.png', $navbar);
        $this->assertStringContainsString('alt=""', $navbar);
        $this->assertStringContainsString('aria-hidden="true"', $navbar);
        $this->assertStringNotContainsString('<svg class="app-brand-mark"', $navbar);
        $this->assertFileExists(public_path('images/lambang-kabupaten-kediri.png'));
    }

    /**
     * Ambil hanya bagian <nav> utama, karena elemen lain di halaman
     * (misalnya tab tahun pada dasbor) juga dapat memakai aria-current.
     */
    private function navbarHtml(string $html): string
    {
        $this->assertSame(
            1,
            preg_match('/<nav\b[^>]*aria-label="Navigasi utama".*?<\/nav>/s', $html, $matches),
            'Navigasi utama tidak ditemukan pada halaman.',
        );

        return $matches[0];
    }
}
