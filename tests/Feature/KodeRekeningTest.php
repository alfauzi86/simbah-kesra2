<?php

namespace Tests\Feature;

use App\Models\KodeRekening;
use App\Models\SubKegiatan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class KodeRekeningTest extends TestCase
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
    private function dataSubKegiatan(array $overrides = []): array
    {
        return [
            'kode' => '2.16.02.2.01',
            'nama' => 'Kegiatan Pembinaan Kesejahteraan Sosial',
            ...$overrides,
        ];
    }

    public function test_guests_are_redirected_from_kode_rekening_actions(): void
    {
        $this->patch(route('nphd.kode-rekening.perangkat-daerah.update'), [
            'kode_perangkat_daerah' => '2.16',
        ])->assertRedirect('/login');

        $this->patch(route('nphd.kode-rekening.belanja.update'), [
            'kode_rekening_belanja' => '5.2.02.01.01.0024',
        ])->assertRedirect('/login');

        $this->post(route('nphd.sub-kegiatan.store'), $this->dataSubKegiatan())
            ->assertRedirect('/login');

        $this->assertSame(0, KodeRekening::query()->count());
        $this->assertSame(0, SubKegiatan::query()->count());
    }

    public function test_guests_are_redirected_from_updating_and_deleting_sub_kegiatan(): void
    {
        $subKegiatan = SubKegiatan::query()->create($this->dataSubKegiatan());

        $this->patch(route('nphd.sub-kegiatan.update', $subKegiatan), $this->dataSubKegiatan([
            'nama' => 'Nama Lain',
        ]))->assertRedirect('/login');

        $this->delete(route('nphd.sub-kegiatan.destroy', $subKegiatan))->assertRedirect('/login');

        $this->assertDatabaseHas('sub_kegiatan', [
            'id' => $subKegiatan->id,
            'nama' => 'Kegiatan Pembinaan Kesejahteraan Sosial',
        ]);
    }

    public function test_admin_sees_kode_rekening_forms_and_empty_sub_kegiatan_state(): void
    {
        $this->actingAs($this->createAdmin())
            ->get(route('nphd.index'))
            ->assertOk()
            ->assertSee('Kode Rekening')
            ->assertSee('Kode Perangkat Daerah')
            ->assertSee('Kode Rekening Belanja')
            ->assertSee('name="kode_perangkat_daerah"', false)
            ->assertSee('name="kode_rekening_belanja"', false)
            ->assertSee('Tambah Sub Kegiatan')
            ->assertSee('data-bs-target="#modalTambahSubKegiatan"', false)
            ->assertSee('id="sub-kegiatan-tambah-kode"', false)
            ->assertSee('id="sub-kegiatan-tambah-nama"', false)
            ->assertSee('Belum ada data sub kegiatan.');
    }

    public function test_admin_can_save_kode_perangkat_daerah(): void
    {
        $admin = $this->createAdmin();

        $response = $this->actingAs($admin)
            ->patch(route('nphd.kode-rekening.perangkat-daerah.update'), [
                'kode_perangkat_daerah' => ' 2.16 ',
            ]);

        $response->assertRedirect(route('nphd.index').'#kode-rekening');
        $response->assertSessionHas('status', 'Kode perangkat daerah berhasil disimpan.');

        $this->assertDatabaseHas('kode_rekening', [
            'kode_perangkat_daerah' => '2.16',
            'kode_rekening_belanja' => null,
        ]);

        $this->actingAs($admin)
            ->get(route('nphd.index'))
            ->assertOk()
            ->assertSee('2.16')
            ->assertSee(route('nphd.index', ['edit' => 'perangkat-daerah']), false)
            ->assertDontSee('name="kode_perangkat_daerah"', false)
            ->assertSee('action="'.route('nphd.kode-rekening.belanja.update').'"', false)
            ->assertSee('name="kode_rekening_belanja"', false);
    }

    public function test_saving_kode_rekening_belanja_does_not_affect_kode_perangkat_daerah(): void
    {
        $admin = $this->createAdmin();

        $response = $this->actingAs($admin)
            ->patch(route('nphd.kode-rekening.belanja.update'), [
                'kode_rekening_belanja' => '5.2.02.01.01.0024',
            ]);

        $response->assertRedirect(route('nphd.index').'#kode-rekening');
        $response->assertSessionHas('status', 'Kode rekening belanja berhasil disimpan.');

        $this->assertDatabaseHas('kode_rekening', [
            'kode_perangkat_daerah' => null,
            'kode_rekening_belanja' => '5.2.02.01.01.0024',
        ]);

        $this->actingAs($admin)
            ->get(route('nphd.index'))
            ->assertOk()
            ->assertSee('5.2.02.01.01.0024')
            ->assertSee(route('nphd.index', ['edit' => 'belanja']), false)
            ->assertDontSee('name="kode_rekening_belanja"', false)
            ->assertSee('action="'.route('nphd.kode-rekening.perangkat-daerah.update').'"', false)
            ->assertSee('name="kode_perangkat_daerah"', false);
    }

    public function test_saving_kode_perangkat_daerah_requires_value(): void
    {
        $this->actingAs($this->createAdmin())
            ->from(route('nphd.index'))
            ->patch(route('nphd.kode-rekening.perangkat-daerah.update'), [
                'kode_perangkat_daerah' => '   ',
            ])
            ->assertRedirect(route('nphd.index'))
            ->assertSessionHasErrors([
                'kode_perangkat_daerah' => 'Kode perangkat daerah wajib diisi.',
            ], null, 'kodePerangkatDaerah');

        $this->assertSame(0, KodeRekening::query()->count());
    }

    public function test_admin_can_save_kode_rekening_belanja_without_overwriting_perangkat_daerah(): void
    {
        $admin = $this->createAdmin();

        $this->actingAs($admin)
            ->patch(route('nphd.kode-rekening.perangkat-daerah.update'), [
                'kode_perangkat_daerah' => '2.16',
            ]);

        $response = $this->actingAs($admin)
            ->patch(route('nphd.kode-rekening.belanja.update'), [
                'kode_rekening_belanja' => '5.2.02.01.01.0024',
            ]);

        $response->assertRedirect(route('nphd.index').'#kode-rekening');
        $response->assertSessionHas('status', 'Kode rekening belanja berhasil disimpan.');
        $this->assertSame(1, KodeRekening::query()->count());
        $this->assertDatabaseHas('kode_rekening', [
            'kode_perangkat_daerah' => '2.16',
            'kode_rekening_belanja' => '5.2.02.01.01.0024',
        ]);

        $this->actingAs($admin)
            ->get(route('nphd.index'))
            ->assertOk()
            ->assertSee('2.16')
            ->assertSee('5.2.02.01.01.0024')
            ->assertSee(route('nphd.index', ['edit' => 'perangkat-daerah']), false)
            ->assertSee(route('nphd.index', ['edit' => 'belanja']), false)
            ->assertDontSee('name="kode_perangkat_daerah"', false)
            ->assertDontSee('name="kode_rekening_belanja"', false);
    }

    public function test_saving_kode_rekening_belanja_requires_value(): void
    {
        $this->actingAs($this->createAdmin())
            ->from(route('nphd.index'))
            ->patch(route('nphd.kode-rekening.belanja.update'), [
                'kode_rekening_belanja' => '',
            ])
            ->assertRedirect(route('nphd.index'))
            ->assertSessionHasErrors([
                'kode_rekening_belanja' => 'Kode rekening belanja wajib diisi.',
            ], null, 'kodeRekeningBelanja');

        $this->assertSame(0, KodeRekening::query()->count());
    }

    public function test_edit_mode_shows_prefilled_kode_rekening_forms(): void
    {
        KodeRekening::query()->create([
            'kode_perangkat_daerah' => '2.16',
            'kode_rekening_belanja' => '5.2.02.01.01.0024',
        ]);

        $admin = $this->createAdmin();

        $this->actingAs($admin)
            ->get(route('nphd.index', ['edit' => 'perangkat-daerah']))
            ->assertOk()
            ->assertSee('id="kode-perangkat-daerah"', false)
            ->assertSee('value="2.16"', false)
            ->assertSee('5.2.02.01.01.0024')
            ->assertDontSee('id="kode-rekening-belanja"', false);

        $this->actingAs($admin)
            ->get(route('nphd.index', ['edit' => 'belanja']))
            ->assertOk()
            ->assertSee('id="kode-rekening-belanja"', false)
            ->assertSee('value="5.2.02.01.01.0024"', false)
            ->assertSee('2.16')
            ->assertDontSee('id="kode-perangkat-daerah"', false);
    }

    public function test_admin_can_update_kode_perangkat_daerah(): void
    {
        KodeRekening::query()->create([
            'kode_perangkat_daerah' => '2.16',
            'kode_rekening_belanja' => '5.2.02.01.01.0024',
        ]);

        $this->actingAs($this->createAdmin())
            ->patch(route('nphd.kode-rekening.perangkat-daerah.update'), [
                'kode_perangkat_daerah' => '2.17',
            ])
            ->assertRedirect(route('nphd.index').'#kode-rekening');

        $this->assertSame(1, KodeRekening::query()->count());
        $this->assertDatabaseHas('kode_rekening', [
            'kode_perangkat_daerah' => '2.17',
            'kode_rekening_belanja' => '5.2.02.01.01.0024',
        ]);
    }

    public function test_admin_can_store_sub_kegiatan(): void
    {
        $admin = $this->createAdmin();

        $response = $this->actingAs($admin)
            ->post(route('nphd.sub-kegiatan.store'), $this->dataSubKegiatan());

        $response->assertRedirect(route('nphd.index').'#sub-kegiatan');
        $response->assertSessionHas(
            'status',
            'Sub kegiatan "Kegiatan Pembinaan Kesejahteraan Sosial" berhasil ditambahkan.'
        );

        $subKegiatan = SubKegiatan::query()->sole();
        $this->assertSame('2.16.02.2.01', $subKegiatan->kode);
        $this->assertSame('Kegiatan Pembinaan Kesejahteraan Sosial', $subKegiatan->nama);

        $this->actingAs($admin)
            ->get(route('nphd.index'))
            ->assertOk()
            ->assertSee('2.16.02.2.01')
            ->assertSee('Kegiatan Pembinaan Kesejahteraan Sosial')
            ->assertSee('data-bs-target="#modalUbahSubKegiatan'.$subKegiatan->id.'"', false)
            ->assertSee('action="'.route('nphd.sub-kegiatan.destroy', $subKegiatan).'"', false)
            ->assertSee('Edit')
            ->assertSee('Hapus');
    }

    public function test_storing_sub_kegiatan_requires_kode_and_nama(): void
    {
        $this->actingAs($this->createAdmin())
            ->from(route('nphd.index'))
            ->post(route('nphd.sub-kegiatan.store'), [])
            ->assertRedirect(route('nphd.index'))
            ->assertSessionHasErrors([
                'kode' => 'Kode sub kegiatan wajib diisi.',
                'nama' => 'Nama sub kegiatan wajib diisi.',
            ], null, 'subKegiatanTambah');

        $this->assertSame(0, SubKegiatan::query()->count());
    }

    public function test_storing_sub_kegiatan_rejects_duplicate_kode(): void
    {
        SubKegiatan::query()->create($this->dataSubKegiatan());

        $this->actingAs($this->createAdmin())
            ->from(route('nphd.index'))
            ->post(route('nphd.sub-kegiatan.store'), $this->dataSubKegiatan([
                'nama' => 'Nama Lain',
            ]))
            ->assertSessionHasErrors([
                'kode' => 'Kode sub kegiatan sudah terdaftar.',
            ], null, 'subKegiatanTambah');

        $this->assertSame(1, SubKegiatan::query()->count());
    }

    public function test_admin_can_update_sub_kegiatan(): void
    {
        $subKegiatan = SubKegiatan::query()->create($this->dataSubKegiatan());

        $response = $this->actingAs($this->createAdmin())
            ->patch(route('nphd.sub-kegiatan.update', $subKegiatan), $this->dataSubKegiatan([
                'kode' => '2.16.02.2.02',
                'nama' => 'Kegiatan Pemberdayaan Sosial',
            ]));

        $response->assertRedirect(route('nphd.index').'#sub-kegiatan');
        $response->assertSessionHas(
            'status',
            'Sub kegiatan "Kegiatan Pemberdayaan Sosial" berhasil diperbarui.'
        );
        $this->assertDatabaseHas('sub_kegiatan', [
            'id' => $subKegiatan->id,
            'kode' => '2.16.02.2.02',
            'nama' => 'Kegiatan Pemberdayaan Sosial',
        ]);
    }

    public function test_updating_sub_kegiatan_keeps_own_kode_and_rejects_kode_owned_by_another(): void
    {
        $subKegiatan = SubKegiatan::query()->create($this->dataSubKegiatan());
        SubKegiatan::query()->create($this->dataSubKegiatan([
            'kode' => '2.16.02.2.02',
            'nama' => 'Kegiatan Lain',
        ]));

        $admin = $this->createAdmin();

        $this->actingAs($admin)
            ->patch(route('nphd.sub-kegiatan.update', $subKegiatan), $this->dataSubKegiatan([
                'nama' => 'Nama Baru',
            ]))
            ->assertRedirect(route('nphd.index').'#sub-kegiatan');

        $this->assertSame('Nama Baru', $subKegiatan->fresh()->nama);

        $this->actingAs($admin)
            ->from(route('nphd.index'))
            ->patch(route('nphd.sub-kegiatan.update', $subKegiatan), $this->dataSubKegiatan([
                'kode' => '2.16.02.2.02',
            ]))
            ->assertSessionHasErrors([
                'kode' => 'Kode sub kegiatan sudah terdaftar.',
            ], null, 'subKegiatanUbah');

        $this->assertSame('2.16.02.2.01', $subKegiatan->fresh()->kode);
    }

    public function test_admin_can_delete_sub_kegiatan(): void
    {
        $subKegiatan = SubKegiatan::query()->create($this->dataSubKegiatan());

        $response = $this->actingAs($this->createAdmin())
            ->delete(route('nphd.sub-kegiatan.destroy', $subKegiatan));

        $response->assertRedirect(route('nphd.index').'#sub-kegiatan');
        $response->assertSessionHas(
            'status',
            'Sub kegiatan "Kegiatan Pembinaan Kesejahteraan Sosial" berhasil dihapus.'
        );
        $this->assertDatabaseMissing('sub_kegiatan', ['id' => $subKegiatan->id]);
    }

    public function test_non_admin_can_view_kode_rekening_without_management_controls(): void
    {
        KodeRekening::query()->create([
            'kode_perangkat_daerah' => '2.16',
            'kode_rekening_belanja' => '5.2.02.01.01.0024',
        ]);
        SubKegiatan::query()->create($this->dataSubKegiatan());

        $this->actingAs($this->createPengguna())
            ->get(route('nphd.index'))
            ->assertOk()
            ->assertSee('2.16')
            ->assertSee('5.2.02.01.01.0024')
            ->assertSee('2.16.02.2.01')
            ->assertSee('Kegiatan Pembinaan Kesejahteraan Sosial')
            ->assertDontSee('name="kode_perangkat_daerah"', false)
            ->assertDontSee('name="kode_rekening_belanja"', false)
            ->assertDontSee('Tambah Sub Kegiatan')
            ->assertDontSee('Edit')
            ->assertDontSee('Hapus')
            ->assertDontSee('id="sub-kegiatan-tambah-kode"', false);
    }

    public function test_non_admin_is_forbidden_from_kode_rekening_actions(): void
    {
        $pengguna = $this->createPengguna();
        $subKegiatan = SubKegiatan::query()->create($this->dataSubKegiatan());

        $this->actingAs($pengguna)
            ->patch(route('nphd.kode-rekening.perangkat-daerah.update'), [
                'kode_perangkat_daerah' => '2.16',
            ])->assertForbidden();

        $this->actingAs($pengguna)
            ->patch(route('nphd.kode-rekening.belanja.update'), [
                'kode_rekening_belanja' => '5.2.02.01.01.0024',
            ])->assertForbidden();

        $this->actingAs($pengguna)
            ->post(route('nphd.sub-kegiatan.store'), $this->dataSubKegiatan([
                'kode' => '2.16.02.2.02',
            ]))->assertForbidden();

        $this->actingAs($pengguna)
            ->patch(route('nphd.sub-kegiatan.update', $subKegiatan), $this->dataSubKegiatan([
                'nama' => 'Nama Lain',
            ]))->assertForbidden();

        $this->actingAs($pengguna)
            ->delete(route('nphd.sub-kegiatan.destroy', $subKegiatan))
            ->assertForbidden();

        $this->assertSame(0, KodeRekening::query()->count());
        $this->assertSame(1, SubKegiatan::query()->count());
        $this->assertSame('Kegiatan Pembinaan Kesejahteraan Sosial', $subKegiatan->fresh()->nama);
    }
}
