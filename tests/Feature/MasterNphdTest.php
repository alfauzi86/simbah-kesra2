<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MasterNphdTest extends TestCase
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

    public function test_guests_are_redirected_from_master_nphd_page(): void
    {
        $this->get(route('nphd.index'))->assertRedirect('/login');
    }

    public function test_authenticated_user_can_open_empty_master_nphd_page(): void
    {
        $this->actingAs($this->createAdmin())
            ->get(route('nphd.index'))
            ->assertOk()
            ->assertSee('Master NPHD')
            ->assertSee('Belum ada data NPHD.');
    }
}
