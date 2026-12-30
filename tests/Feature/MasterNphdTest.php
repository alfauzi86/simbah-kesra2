<?php

namespace Tests\Feature;

use App\Models\KepalaBagian;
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
    private function dataKepalaBagian(array $overrides = []): array
    {
        return [
            'nama' => 'Drs. H. Mulyono, M.M.',
            'nip' => '196501011990031001',
            'golongan_pangkat' => 'Pembina / IV/a',
            'jabatan' => 'Kepala Bagian Kesejahteraan Rakyat',
            ...$overrides,
        ];
    }

    public function test_guests_are_redirected_from_master_nphd_page(): void
    {
        $this->get(route('nphd.index'))->assertRedirect('/login');
    }

    public function test_guests_are_redirected_from_storing_kepala_bagian(): void
    {
        $this->post(route('nphd.kepala-bagian.store'), $this->dataKepalaBagian())
            ->assertRedirect('/login');

        $this->assertSame(0, KepalaBagian::query()->count());
    }

    public function test_admin_sees_empty_kepala_bagian_form_with_save_button(): void
    {
        $this->actingAs($this->createAdmin())
            ->get(route('nphd.index'))
            ->assertOk()
            ->assertSee('Master NPHD')
            ->assertSee('Kepala Bagian')
            ->assertSee('name="nama"', false)
            ->assertSee('name="nip"', false)
            ->assertSee('name="golongan_pangkat"', false)
            ->assertSee('name="jabatan"', false)
            ->assertSee('Simpan');
    }

    public function test_admin_can_save_kepala_bagian(): void
    {
        $admin = $this->createAdmin();

        $response = $this->actingAs($admin)
            ->post(route('nphd.kepala-bagian.store'), $this->dataKepalaBagian());

        $response->assertRedirect(route('nphd.index'));
        $response->assertSessionHas('status', 'Data kepala bagian berhasil disimpan.');
        $this->assertDatabaseHas('kepala_bagian', [
            'nama' => 'Drs. H. Mulyono, M.M.',
            'nip' => '196501011990031001',
            'golongan_pangkat' => 'Pembina / IV/a',
            'jabatan' => 'Kepala Bagian Kesejahteraan Rakyat',
        ]);

        $this->actingAs($admin)
            ->get(route('nphd.index'))
            ->assertOk()
            ->assertSee('Drs. H. Mulyono, M.M.')
            ->assertSee('196501011990031001')
            ->assertSee('Pembina / IV/a')
            ->assertSee('Kepala Bagian Kesejahteraan Rakyat')
            ->assertSee('Edit')
            ->assertSee(route('nphd.index', ['edit' => 1]), false);
    }

    public function test_saving_kepala_bagian_requires_all_fields(): void
    {
        $this->actingAs($this->createAdmin())
            ->from(route('nphd.index'))
            ->post(route('nphd.kepala-bagian.store'), [])
            ->assertRedirect(route('nphd.index'))
            ->assertSessionHasErrors([
                'nama' => 'Nama wajib diisi.',
                'nip' => 'NIP wajib diisi.',
                'golongan_pangkat' => 'Golongan/Pangkat wajib diisi.',
                'jabatan' => 'Jabatan wajib diisi.',
            ]);

        $this->assertSame(0, KepalaBagian::query()->count());
    }

    public function test_edit_mode_shows_prefilled_kepala_bagian_form(): void
    {
        $kepalaBagian = KepalaBagian::query()->create($this->dataKepalaBagian());

        $this->actingAs($this->createAdmin())
            ->get(route('nphd.index', ['edit' => 1]))
            ->assertOk()
            ->assertSee('value="Drs. H. Mulyono, M.M."', false)
            ->assertSee('value="196501011990031001"', false)
            ->assertSee('value="Pembina / IV/a"', false)
            ->assertSee('value="Kepala Bagian Kesejahteraan Rakyat"', false)
            ->assertSee('action="'.route('nphd.kepala-bagian.update', $kepalaBagian).'"', false)
            ->assertSee('name="_method" value="PATCH"', false)
            ->assertSee('Simpan')
            ->assertSee('Batal');
    }

    public function test_admin_can_update_kepala_bagian(): void
    {
        $admin = $this->createAdmin();
        $kepalaBagian = KepalaBagian::query()->create($this->dataKepalaBagian());

        $response = $this->actingAs($admin)
            ->patch(route('nphd.kepala-bagian.update', $kepalaBagian), $this->dataKepalaBagian([
                'nama' => 'Drs. Bambang Sutrisno',
                'nip' => '197001012000031002',
                'golongan_pangkat' => 'Pembina Utama Muda / IV/c',
                'jabatan' => 'Kepala Bagian Kesejahteraan Rakyat',
            ]));

        $response->assertRedirect(route('nphd.index'));
        $response->assertSessionHas('status', 'Data kepala bagian berhasil diperbarui.');
        $this->assertDatabaseHas('kepala_bagian', [
            'id' => $kepalaBagian->id,
            'nama' => 'Drs. Bambang Sutrisno',
            'nip' => '197001012000031002',
            'golongan_pangkat' => 'Pembina Utama Muda / IV/c',
            'jabatan' => 'Kepala Bagian Kesejahteraan Rakyat',
        ]);
        $this->assertSame(1, KepalaBagian::query()->count());
    }

    public function test_admin_cannot_store_second_kepala_bagian(): void
    {
        $kepalaBagian = KepalaBagian::query()->create($this->dataKepalaBagian());

        $response = $this->actingAs($this->createAdmin())
            ->post(route('nphd.kepala-bagian.store'), $this->dataKepalaBagian([
                'nama' => 'Nama Lain',
            ]));

        $response->assertRedirect(route('nphd.index'));
        $response->assertSessionHas('galat');
        $this->assertSame(1, KepalaBagian::query()->count());
        $this->assertSame('Drs. H. Mulyono, M.M.', $kepalaBagian->fresh()->nama);
    }

    public function test_non_admin_can_view_kepala_bagian_without_save_or_edit_controls(): void
    {
        KepalaBagian::query()->create($this->dataKepalaBagian());

        $this->actingAs($this->createPengguna())
            ->get(route('nphd.index'))
            ->assertOk()
            ->assertSee('Drs. H. Mulyono, M.M.')
            ->assertSee('196501011990031001')
            ->assertDontSee('name="nama"', false)
            ->assertDontSee('Simpan')
            ->assertDontSee('Edit')
            ->assertDontSee(route('nphd.index', ['edit' => 1]), false);
    }

    public function test_non_admin_sees_empty_state_when_no_kepala_bagian_exists(): void
    {
        $this->actingAs($this->createPengguna())
            ->get(route('nphd.index'))
            ->assertOk()
            ->assertSee('Belum ada data kepala bagian.')
            ->assertDontSee('name="nama"', false)
            ->assertDontSee('Simpan');
    }

    public function test_non_admin_is_forbidden_from_storing_kepala_bagian(): void
    {
        $this->actingAs($this->createPengguna())
            ->post(route('nphd.kepala-bagian.store'), $this->dataKepalaBagian())
            ->assertForbidden();

        $this->assertSame(0, KepalaBagian::query()->count());
    }

    public function test_non_admin_is_forbidden_from_updating_kepala_bagian(): void
    {
        $kepalaBagian = KepalaBagian::query()->create($this->dataKepalaBagian());

        $this->actingAs($this->createPengguna())
            ->patch(route('nphd.kepala-bagian.update', $kepalaBagian), $this->dataKepalaBagian([
                'nama' => 'Nama Lain',
            ]))
            ->assertForbidden();

        $this->assertSame('Drs. H. Mulyono, M.M.', $kepalaBagian->fresh()->nama);
    }
}
