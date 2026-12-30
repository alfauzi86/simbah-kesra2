<?php

namespace Tests\Feature;

use App\Models\Bendahara;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BendaharaTest extends TestCase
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
    private function dataBendahara(array $overrides = []): array
    {
        return [
            'nama' => 'Siti Aminah, S.E.',
            'nip' => '198504122010012003',
            ...$overrides,
        ];
    }

    public function test_guests_are_redirected_from_bendahara_actions(): void
    {
        $bendahara = Bendahara::query()->create($this->dataBendahara());

        $this->post(route('nphd.bendahara.store'), $this->dataBendahara())
            ->assertRedirect('/login');

        $this->patch(route('nphd.bendahara.update', $bendahara), $this->dataBendahara([
            'nama' => 'Nama Lain',
        ]))->assertRedirect('/login');

        $this->assertSame(1, Bendahara::query()->count());
        $this->assertSame('Siti Aminah, S.E.', $bendahara->fresh()->nama);
    }

    public function test_admin_sees_bendahara_section_below_pptk_with_empty_form(): void
    {
        $html = $this->actingAs($this->createAdmin())
            ->get(route('nphd.index'))
            ->assertOk()
            ->assertSee('Bendahara Pengeluaran Pembantu')
            ->assertSee('id="bendahara-nama"', false)
            ->assertSee('id="bendahara-nip"', false)
            ->assertSee('Simpan')
            ->getContent();

        $this->assertLessThan(
            strpos($html, 'id="bendahara"'),
            strpos($html, 'id="pptk"'),
        );
        $this->assertLessThan(
            strpos($html, 'id="kode-rekening"'),
            strpos($html, 'id="bendahara"'),
        );
    }

    public function test_admin_can_save_bendahara(): void
    {
        $admin = $this->createAdmin();

        $response = $this->actingAs($admin)
            ->post(route('nphd.bendahara.store'), $this->dataBendahara());

        $response->assertRedirect(route('nphd.index').'#bendahara');
        $response->assertSessionHas('status', 'Data bendahara pengeluaran pembantu berhasil disimpan.');
        $this->assertDatabaseHas('bendahara_pengeluaran_pembantu', [
            'nama' => 'Siti Aminah, S.E.',
            'nip' => '198504122010012003',
        ]);

        $this->actingAs($admin)
            ->get(route('nphd.index'))
            ->assertOk()
            ->assertSee('Siti Aminah, S.E.')
            ->assertSee('198504122010012003')
            ->assertSee(route('nphd.index', ['edit' => 'bendahara']), false)
            ->assertSee('Edit')
            ->assertDontSee('id="bendahara-nama"', false);
    }

    public function test_saving_bendahara_requires_nama_and_nip(): void
    {
        $this->actingAs($this->createAdmin())
            ->from(route('nphd.index'))
            ->post(route('nphd.bendahara.store'), [])
            ->assertRedirect(route('nphd.index'))
            ->assertSessionHasErrors([
                'nama' => 'Nama wajib diisi.',
                'nip' => 'NIP wajib diisi.',
            ], null, 'bendahara');

        $this->assertSame(0, Bendahara::query()->count());
    }

    public function test_edit_mode_shows_prefilled_bendahara_form(): void
    {
        $bendahara = Bendahara::query()->create($this->dataBendahara());

        $this->actingAs($this->createAdmin())
            ->get(route('nphd.index', ['edit' => 'bendahara']))
            ->assertOk()
            ->assertSee('value="Siti Aminah, S.E."', false)
            ->assertSee('value="198504122010012003"', false)
            ->assertSee('action="'.route('nphd.bendahara.update', $bendahara).'"', false)
            ->assertSee('name="_method" value="PATCH"', false)
            ->assertSee('Simpan')
            ->assertSee('Batal');
    }

    public function test_admin_can_update_bendahara(): void
    {
        $admin = $this->createAdmin();
        $bendahara = Bendahara::query()->create($this->dataBendahara());

        $response = $this->actingAs($admin)
            ->patch(route('nphd.bendahara.update', $bendahara), $this->dataBendahara([
                'nama' => 'Rina Wati, S.E.',
                'nip' => '198805102012012004',
            ]));

        $response->assertRedirect(route('nphd.index').'#bendahara');
        $response->assertSessionHas('status', 'Data bendahara pengeluaran pembantu berhasil diperbarui.');
        $this->assertDatabaseHas('bendahara_pengeluaran_pembantu', [
            'id' => $bendahara->id,
            'nama' => 'Rina Wati, S.E.',
            'nip' => '198805102012012004',
        ]);
        $this->assertSame(1, Bendahara::query()->count());
    }

    public function test_admin_cannot_store_second_bendahara(): void
    {
        $bendahara = Bendahara::query()->create($this->dataBendahara());

        $response = $this->actingAs($this->createAdmin())
            ->post(route('nphd.bendahara.store'), $this->dataBendahara([
                'nama' => 'Nama Lain',
            ]));

        $response->assertRedirect(route('nphd.index').'#bendahara');
        $response->assertSessionHas('galat');
        $this->assertSame(1, Bendahara::query()->count());
        $this->assertSame('Siti Aminah, S.E.', $bendahara->fresh()->nama);
    }

    public function test_non_admin_can_view_bendahara_without_save_or_edit_controls(): void
    {
        Bendahara::query()->create($this->dataBendahara());

        $this->actingAs($this->createPengguna())
            ->get(route('nphd.index'))
            ->assertOk()
            ->assertSee('Siti Aminah, S.E.')
            ->assertSee('198504122010012003')
            ->assertDontSee('id="bendahara-nama"', false)
            ->assertDontSee('Simpan')
            ->assertDontSee('Edit')
            ->assertDontSee(route('nphd.index', ['edit' => 'bendahara']), false);
    }

    public function test_non_admin_sees_empty_state_when_no_bendahara_exists(): void
    {
        $this->actingAs($this->createPengguna())
            ->get(route('nphd.index'))
            ->assertOk()
            ->assertSee('Belum ada data bendahara pengeluaran pembantu.')
            ->assertDontSee('id="bendahara-nama"', false)
            ->assertDontSee('Simpan');
    }

    public function test_non_admin_is_forbidden_from_bendahara_actions(): void
    {
        $pengguna = $this->createPengguna();
        $bendahara = Bendahara::query()->create($this->dataBendahara());

        $this->actingAs($pengguna)
            ->post(route('nphd.bendahara.store'), $this->dataBendahara([
                'nama' => 'Nama Lain',
            ]))->assertForbidden();

        $this->actingAs($pengguna)
            ->patch(route('nphd.bendahara.update', $bendahara), $this->dataBendahara([
                'nama' => 'Nama Lain',
            ]))->assertForbidden();

        $this->assertSame(1, Bendahara::query()->count());
        $this->assertSame('Siti Aminah, S.E.', $bendahara->fresh()->nama);
    }
}
