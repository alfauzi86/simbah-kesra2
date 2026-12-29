<?php

namespace Tests\Feature;

use App\Models\DataSk;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DataSkTest extends TestCase
{
    use RefreshDatabase;

    private function createAdmin(): User
    {
        return User::create([
            'name' => 'Administrator',
            'username' => 'admin@kesra',
            'password' => 'hibah@kesra86',
            'role' => User::ROLE_ADMIN,
        ]);
    }

    private function createPengguna(): User
    {
        return User::create([
            'name' => 'Operator Hibah',
            'username' => 'operator',
            'password' => 'rahasia123',
            'role' => User::ROLE_USER,
        ]);
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function dataSk(array $overrides = []): array
    {
        return [
            'nomor_sk' => '188/123/418.21/2026',
            'tanggal_sk' => '2026-03-10',
            'tentang_sk' => 'Penetapan Penerima Hibah',
            ...$overrides,
        ];
    }

    public function test_guests_are_redirected_from_data_sk_actions(): void
    {
        $dataSk = DataSk::query()->create($this->dataSk());

        $this->post(route('nphd.sk.store'), $this->dataSk())
            ->assertRedirect('/login');

        $this->patch(route('nphd.sk.update', $dataSk), $this->dataSk([
            'nomor_sk' => 'Nomor Lain',
        ]))->assertRedirect('/login');

        $this->assertSame(1, DataSk::query()->count());
        $this->assertSame('188/123/418.21/2026', $dataSk->fresh()->nomor_sk);
    }

    public function test_admin_sees_data_sk_section_with_empty_form(): void
    {
        $this->actingAs($this->createAdmin())
            ->get(route('nphd.index'))
            ->assertOk()
            ->assertSee('Data SK')
            ->assertSee('id="data-sk-nomor"', false)
            ->assertSee('id="data-sk-tanggal"', false)
            ->assertSee('id="data-sk-tentang"', false)
            ->assertSee('name="nomor_sk"', false)
            ->assertSee('name="tanggal_sk"', false)
            ->assertSee('name="tentang_sk"', false)
            ->assertSee('Simpan');
    }

    public function test_admin_can_save_data_sk(): void
    {
        $admin = $this->createAdmin();

        $response = $this->actingAs($admin)
            ->post(route('nphd.sk.store'), $this->dataSk([
                'nomor_sk' => ' 188/123/418.21/2026 ',
                'tentang_sk' => ' Penetapan Penerima Hibah ',
            ]));

        $response->assertRedirect(route('nphd.index').'#data-sk');
        $response->assertSessionHas('status', 'Data SK berhasil disimpan.');

        $dataSk = DataSk::query()->sole();
        $this->assertSame('188/123/418.21/2026', $dataSk->nomor_sk);
        $this->assertSame('2026-03-10', $dataSk->tanggal_sk?->toDateString());
        $this->assertSame('Penetapan Penerima Hibah', $dataSk->tentang_sk);

        $this->actingAs($admin)
            ->get(route('nphd.index'))
            ->assertOk()
            ->assertSee('188/123/418.21/2026')
            ->assertSee('10 Maret 2026')
            ->assertSee('Penetapan Penerima Hibah')
            ->assertSee(route('nphd.index', ['edit' => 'sk']), false)
            ->assertSee('Edit')
            ->assertDontSee('id="data-sk-nomor"', false);
    }

    public function test_saving_data_sk_requires_all_fields(): void
    {
        $this->actingAs($this->createAdmin())
            ->from(route('nphd.index'))
            ->post(route('nphd.sk.store'), [])
            ->assertRedirect(route('nphd.index'))
            ->assertSessionHasErrors([
                'nomor_sk' => 'Nomor SK wajib diisi.',
                'tanggal_sk' => 'Tanggal SK wajib diisi.',
                'tentang_sk' => 'Tentang SK wajib diisi.',
            ], null, 'dataSk');

        $this->assertSame(0, DataSk::query()->count());
    }

    public function test_saving_data_sk_rejects_invalid_date(): void
    {
        $this->actingAs($this->createAdmin())
            ->from(route('nphd.index'))
            ->post(route('nphd.sk.store'), $this->dataSk([
                'tanggal_sk' => 'bukan-tanggal',
            ]))
            ->assertSessionHasErrors([
                'tanggal_sk' => 'Tanggal SK tidak valid. Gunakan format dd/mm/yyyy.',
            ], null, 'dataSk');

        $this->assertSame(0, DataSk::query()->count());
    }

    public function test_edit_mode_shows_prefilled_data_sk_form(): void
    {
        $dataSk = DataSk::query()->create($this->dataSk());

        $this->actingAs($this->createAdmin())
            ->get(route('nphd.index', ['edit' => 'sk']))
            ->assertOk()
            ->assertSee('value="188/123/418.21/2026"', false)
            ->assertSee('value="2026-03-10"', false)
            ->assertSee('value="Penetapan Penerima Hibah"', false)
            ->assertSee('action="'.route('nphd.sk.update', $dataSk).'"', false)
            ->assertSee('name="_method" value="PATCH"', false)
            ->assertSee('Simpan')
            ->assertSee('Batal');
    }

    public function test_admin_can_update_data_sk(): void
    {
        $admin = $this->createAdmin();
        $dataSk = DataSk::query()->create($this->dataSk());

        $response = $this->actingAs($admin)
            ->patch(route('nphd.sk.update', $dataSk), $this->dataSk([
                'nomor_sk' => '188/456/418.21/2027',
                'tanggal_sk' => '2027-01-15',
                'tentang_sk' => 'Perubahan Penetapan Penerima Hibah',
            ]));

        $response->assertRedirect(route('nphd.index').'#data-sk');
        $response->assertSessionHas('status', 'Data SK berhasil diperbarui.');

        $dataSk->refresh();
        $this->assertSame('188/456/418.21/2027', $dataSk->nomor_sk);
        $this->assertSame('2027-01-15', $dataSk->tanggal_sk?->toDateString());
        $this->assertSame('Perubahan Penetapan Penerima Hibah', $dataSk->tentang_sk);
        $this->assertSame(1, DataSk::query()->count());
    }

    public function test_admin_cannot_store_second_data_sk(): void
    {
        $dataSk = DataSk::query()->create($this->dataSk());

        $response = $this->actingAs($this->createAdmin())
            ->post(route('nphd.sk.store'), $this->dataSk([
                'nomor_sk' => 'Nomor Lain',
            ]));

        $response->assertRedirect(route('nphd.index').'#data-sk');
        $response->assertSessionHas('galat');
        $this->assertSame(1, DataSk::query()->count());
        $this->assertSame('188/123/418.21/2026', $dataSk->fresh()->nomor_sk);
    }

    public function test_non_admin_can_view_data_sk_without_save_or_edit_controls(): void
    {
        DataSk::query()->create($this->dataSk());

        $this->actingAs($this->createPengguna())
            ->get(route('nphd.index'))
            ->assertOk()
            ->assertSee('188/123/418.21/2026')
            ->assertSee('10 Maret 2026')
            ->assertSee('Penetapan Penerima Hibah')
            ->assertDontSee('id="data-sk-nomor"', false)
            ->assertDontSee('Simpan')
            ->assertDontSee('Edit')
            ->assertDontSee(route('nphd.index', ['edit' => 'sk']), false);
    }

    public function test_non_admin_sees_empty_state_when_no_data_sk_exists(): void
    {
        $this->actingAs($this->createPengguna())
            ->get(route('nphd.index'))
            ->assertOk()
            ->assertSee('Belum ada data SK.')
            ->assertDontSee('id="data-sk-nomor"', false)
            ->assertDontSee('Simpan');
    }

    public function test_non_admin_is_forbidden_from_data_sk_actions(): void
    {
        $pengguna = $this->createPengguna();
        $dataSk = DataSk::query()->create($this->dataSk());

        $this->actingAs($pengguna)
            ->post(route('nphd.sk.store'), $this->dataSk([
                'nomor_sk' => 'Nomor Lain',
            ]))->assertForbidden();

        $this->actingAs($pengguna)
            ->patch(route('nphd.sk.update', $dataSk), $this->dataSk([
                'nomor_sk' => 'Nomor Lain',
            ]))->assertForbidden();

        $this->assertSame(1, DataSk::query()->count());
        $this->assertSame('188/123/418.21/2026', $dataSk->fresh()->nomor_sk);
    }
}
