<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class WilayahTest extends TestCase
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

    public function test_guests_cannot_access_village_endpoint(): void
    {
        $this->getJson('/wilayah/desa/3506201')->assertUnauthorized();
    }

    public function test_admin_can_fetch_villages_for_a_district(): void
    {
        Http::fake([
            '*villages/3506201.json' => Http::response([
                ['id' => '3506201001', 'district_id' => '3506201', 'name' => 'NGASEM'],
                ['id' => '3506201002', 'district_id' => '3506201', 'name' => 'JONO'],
            ], 200),
        ]);

        $this->actingAs($this->createAdmin())
            ->getJson('/wilayah/desa/3506201')
            ->assertOk()
            ->assertJson([
                'data' => [
                    ['kode' => '3506201001', 'nama' => 'Ngasem'],
                    ['kode' => '3506201002', 'nama' => 'Jono'],
                ],
            ]);
    }

    public function test_invalid_district_code_is_rejected(): void
    {
        $this->actingAs($this->createAdmin())
            ->getJson('/wilayah/desa/9999999')
            ->assertNotFound();
    }

    public function test_village_response_is_cached_between_requests(): void
    {
        Http::fake([
            '*villages/3506201.json' => Http::response([
                ['id' => '3506201001', 'district_id' => '3506201', 'name' => 'NGASEM'],
            ], 200),
        ]);

        $admin = $this->createAdmin();

        $this->actingAs($admin)->getJson('/wilayah/desa/3506201')->assertOk();
        $this->actingAs($admin)->getJson('/wilayah/desa/3506201')->assertOk();

        Http::assertSentCount(1);
    }

    public function test_village_endpoint_returns_empty_list_when_api_fails(): void
    {
        Http::fake([
            '*villages/3506201.json' => Http::response('Gagal', 500),
        ]);

        $this->actingAs($this->createAdmin())
            ->getJson('/wilayah/desa/3506201')
            ->assertOk()
            ->assertJson(['data' => []]);
    }
}
