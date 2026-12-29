<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class LoginTest extends TestCase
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

    public function test_login_page_is_accessible_for_guests(): void
    {
        $this->get('/login')
            ->assertOk()
            ->assertSee('Masuk ke akun Anda')
            ->assertSee('SIMBAH');
    }

    public function test_login_page_uses_kabupaten_kediri_emblem(): void
    {
        $this->get('/login')
            ->assertOk()
            ->assertSee('images/lambang-kabupaten-kediri.png', false)
            ->assertSee('alt="Lambang Kabupaten Kediri"', false)
            ->assertSee('images/favicon-32x32.png', false);

        $this->assertFileExists(public_path('images/lambang-kabupaten-kediri.png'));
        $this->assertFileExists(public_path('images/favicon-32x32.png'));
    }

    public function test_guests_are_redirected_from_dashboard(): void
    {
        $this->get('/dashboard')->assertRedirect('/login');
    }

    public function test_admin_can_login_with_valid_credentials(): void
    {
        $this->createAdmin();

        $response = $this->post('/login', [
            'username' => 'admin@kesra',
            'password' => 'hibah@kesra86',
            'role' => 'admin',
        ]);

        $response->assertRedirect('/dashboard');
        $this->assertAuthenticated();
    }

    public function test_login_fails_with_wrong_password(): void
    {
        $this->createAdmin();

        $this->post('/login', [
            'username' => 'admin@kesra',
            'password' => 'password-salah',
        ])->assertSessionHasErrors('username');

        $this->assertGuest();
    }

    public function test_login_fails_with_unknown_username(): void
    {
        $this->createAdmin();

        $this->post('/login', [
            'username' => 'tidak-dikenal',
            'password' => 'hibah@kesra86',
        ])->assertSessionHasErrors('username');

        $this->assertGuest();
    }

    public function test_login_is_throttled_after_five_failed_attempts(): void
    {
        $this->createAdmin();

        foreach (range(1, 5) as $attempt) {
            $this->post('/login', [
                'username' => 'admin@kesra',
                'password' => 'password-salah',
            ]);
        }

        $response = $this->post('/login', [
            'username' => 'admin@kesra',
            'password' => 'hibah@kesra86',
            'role' => 'admin',
        ]);

        $response->assertSessionHasErrors('username');
        $this->assertStringContainsString('Terlalu banyak percobaan', session('errors')->first('username'));
        $this->assertGuest();
    }

    public function test_credentials_are_stored_encrypted_and_hashed(): void
    {
        $this->createAdmin();

        $row = DB::table('users')->first();

        $this->assertNotSame('admin@kesra', $row->username);
        $this->assertNotSame('hibah@kesra86', $row->password);
        $this->assertSame(User::hashUsername('admin@kesra'), $row->username_hash);
    }

    public function test_authenticated_admin_is_redirected_away_from_login_page(): void
    {
        $this->actingAs($this->createAdmin());

        $this->get('/login')->assertRedirect('/dashboard');
    }

    public function test_authenticated_admin_can_logout(): void
    {
        $this->actingAs($this->createAdmin());

        $this->post('/logout')->assertRedirect('/login');

        $this->assertGuest();
    }
}
