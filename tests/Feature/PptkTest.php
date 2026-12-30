<?php

namespace Tests\Feature;

use App\Models\Pptk;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PptkTest extends TestCase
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
    private function dataPptk(array $overrides = []): array
    {
        return [
            'nama' => 'Drs. H. Mulyono, M.M.',
            'nip' => '196501011990031001',
            ...$overrides,
        ];
    }

    public function test_guests_are_redirected_from_storing_pptk(): void
    {
        $this->post(route('nphd.pptk.store'), $this->dataPptk())->assertRedirect('/login');

        $this->assertSame(0, Pptk::query()->count());
    }

    public function test_guests_are_redirected_from_updating_pptk(): void
    {
        $pptk = Pptk::query()->create($this->dataPptk());

        $this->patch(route('nphd.pptk.update', $pptk), $this->dataPptk(['nama' => 'Nama Lain']))
            ->assertRedirect('/login');

        $this->assertSame('Drs. H. Mulyono, M.M.', $pptk->fresh()->nama);
    }

    public function test_guests_are_redirected_from_deleting_pptk(): void
    {
        $pptk = Pptk::query()->create($this->dataPptk());

        $this->delete(route('nphd.pptk.destroy', $pptk))->assertRedirect('/login');

        $this->assertDatabaseHas('pptk', ['id' => $pptk->id]);
    }

    public function test_admin_sees_tambah_pptk_button_and_empty_state(): void
    {
        $this->actingAs($this->createAdmin())
            ->get(route('nphd.index'))
            ->assertOk()
            ->assertSee('PPTK')
            ->assertSee('Tambah PPTK')
            ->assertSee('data-bs-target="#modalTambahPptk"', false)
            ->assertSee('id="pptk-tambah-nama"', false)
            ->assertSee('id="pptk-tambah-nip"', false)
            ->assertSee('Belum ada data PPTK.');
    }

    public function test_admin_can_store_pptk(): void
    {
        $admin = $this->createAdmin();

        $response = $this->actingAs($admin)
            ->post(route('nphd.pptk.store'), $this->dataPptk());

        $response->assertRedirect(route('nphd.index').'#pptk');
        $response->assertSessionHas('status', 'Data PPTK "Drs. H. Mulyono, M.M." berhasil ditambahkan.');

        $pptk = Pptk::query()->sole();
        $this->assertSame('Drs. H. Mulyono, M.M.', $pptk->nama);
        $this->assertSame('196501011990031001', $pptk->nip);

        $this->actingAs($admin)
            ->get(route('nphd.index'))
            ->assertOk()
            ->assertSee('Drs. H. Mulyono, M.M.')
            ->assertSee('196501011990031001')
            ->assertSee('data-bs-target="#modalUbahPptk'.$pptk->id.'"', false)
            ->assertSee('action="'.route('nphd.pptk.destroy', $pptk).'"', false)
            ->assertSee('Edit')
            ->assertSee('Hapus');
    }

    public function test_storing_pptk_requires_name_and_nip(): void
    {
        $this->actingAs($this->createAdmin())
            ->from(route('nphd.index'))
            ->post(route('nphd.pptk.store'), [])
            ->assertRedirect(route('nphd.index'))
            ->assertSessionHasErrors([
                'nama' => 'Nama wajib diisi.',
                'nip' => 'NIP wajib diisi.',
            ], null, 'pptkTambah');

        $this->assertSame(0, Pptk::query()->count());
    }

    public function test_storing_pptk_rejects_duplicate_nip(): void
    {
        Pptk::query()->create($this->dataPptk());

        $this->actingAs($this->createAdmin())
            ->from(route('nphd.index'))
            ->post(route('nphd.pptk.store'), $this->dataPptk(['nama' => 'Nama Lain']))
            ->assertSessionHasErrors([
                'nip' => 'NIP sudah terdaftar.',
            ], null, 'pptkTambah');

        $this->assertSame(1, Pptk::query()->count());
    }

    public function test_admin_can_update_pptk(): void
    {
        $admin = $this->createAdmin();
        $pptk = Pptk::query()->create($this->dataPptk());

        $response = $this->actingAs($admin)
            ->patch(route('nphd.pptk.update', $pptk), $this->dataPptk([
                'nama' => 'Drs. Bambang Sutrisno',
            ]));

        $response->assertRedirect(route('nphd.index').'#pptk');
        $response->assertSessionHas('status', 'Data PPTK "Drs. Bambang Sutrisno" berhasil diperbarui.');
        $this->assertDatabaseHas('pptk', [
            'id' => $pptk->id,
            'nama' => 'Drs. Bambang Sutrisno',
            'nip' => '196501011990031001',
        ]);
        $this->assertSame(1, Pptk::query()->count());
    }

    public function test_updating_pptk_rejects_nip_owned_by_another_pptk(): void
    {
        $pptk = Pptk::query()->create($this->dataPptk());
        Pptk::query()->create($this->dataPptk([
            'nama' => 'Drs. Bambang Sutrisno',
            'nip' => '197001012000031002',
        ]));

        $this->actingAs($this->createAdmin())
            ->from(route('nphd.index'))
            ->patch(route('nphd.pptk.update', $pptk), $this->dataPptk([
                'nip' => '197001012000031002',
            ]))
            ->assertSessionHasErrors([
                'nip' => 'NIP sudah terdaftar.',
            ], null, 'pptkUbah');

        $this->assertSame('196501011990031001', $pptk->fresh()->nip);
    }

    public function test_admin_can_delete_pptk(): void
    {
        $pptk = Pptk::query()->create($this->dataPptk());

        $response = $this->actingAs($this->createAdmin())
            ->delete(route('nphd.pptk.destroy', $pptk));

        $response->assertRedirect(route('nphd.index').'#pptk');
        $response->assertSessionHas('status', 'Data PPTK "Drs. H. Mulyono, M.M." berhasil dihapus.');
        $this->assertDatabaseMissing('pptk', ['id' => $pptk->id]);
    }

    public function test_non_admin_can_view_pptk_list_without_management_controls(): void
    {
        Pptk::query()->create($this->dataPptk());

        $this->actingAs($this->createPengguna())
            ->get(route('nphd.index'))
            ->assertOk()
            ->assertSee('Drs. H. Mulyono, M.M.')
            ->assertSee('196501011990031001')
            ->assertDontSee('Tambah PPTK')
            ->assertDontSee('Edit')
            ->assertDontSee('Hapus')
            ->assertDontSee('id="pptk-tambah-nama"', false);
    }

    public function test_non_admin_is_forbidden_from_storing_pptk(): void
    {
        $this->actingAs($this->createPengguna())
            ->post(route('nphd.pptk.store'), $this->dataPptk())
            ->assertForbidden();

        $this->assertSame(0, Pptk::query()->count());
    }

    public function test_non_admin_is_forbidden_from_updating_pptk(): void
    {
        $pptk = Pptk::query()->create($this->dataPptk());

        $this->actingAs($this->createPengguna())
            ->patch(route('nphd.pptk.update', $pptk), $this->dataPptk(['nama' => 'Nama Lain']))
            ->assertForbidden();

        $this->assertSame('Drs. H. Mulyono, M.M.', $pptk->fresh()->nama);
    }

    public function test_non_admin_is_forbidden_from_deleting_pptk(): void
    {
        $pptk = Pptk::query()->create($this->dataPptk());

        $this->actingAs($this->createPengguna())
            ->delete(route('nphd.pptk.destroy', $pptk))
            ->assertForbidden();

        $this->assertDatabaseHas('pptk', ['id' => $pptk->id]);
    }
}
