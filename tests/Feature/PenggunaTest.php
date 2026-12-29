<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PenggunaTest extends TestCase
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

    private function createPengguna(string $name, string $username, string $password): User
    {
        return User::create([
            'name' => $name,
            'username' => $username,
            'password' => $password,
        ]);
    }

    public function test_guests_are_redirected_from_pengguna_page(): void
    {
        $this->get('/pengguna')->assertRedirect('/login');
    }

    public function test_admin_can_open_pengguna_page_and_see_navbar_link(): void
    {
        $admin = $this->createAdmin();

        $this->actingAs($admin)
            ->get('/pengguna')
            ->assertOk()
            ->assertSee('Kelola Pengguna')
            ->assertSee('Akun Saya')
            ->assertSee('Tambah Pengguna')
            ->assertSee('Daftar Pengguna')
            ->assertSee('href="'.route('pengguna.index').'"', false);
    }

    public function test_navbar_user_dropdown_contains_pengguna_link(): void
    {
        $admin = $this->createAdmin();

        $this->actingAs($admin)
            ->get('/dashboard')
            ->assertOk()
            ->assertSee('Kelola Pengguna')
            ->assertSee('href="'.route('pengguna.index').'"', false);
    }

    public function test_admin_can_update_own_username_and_password_with_current_password(): void
    {
        $admin = $this->createAdmin();

        $this->actingAs($admin)
            ->patch(route('pengguna.update', $admin), [
                'name' => 'Administrator Baru',
                'username' => 'admin.baru',
                'password' => 'passwordbaru123',
                'current_password' => 'hibah@kesra86',
            ])
            ->assertRedirect(route('pengguna.index'))
            ->assertSessionHas('status');

        $diperbarui = User::query()->findOrFail($admin->id);

        $this->assertSame('Administrator Baru', $diperbarui->name);
        $this->assertSame('admin.baru', $diperbarui->username);
        $this->assertTrue(Hash::check('passwordbaru123', $diperbarui->password));

        $this->post('/logout');
        $this->post('/login', [
            'username' => 'admin.baru',
            'password' => 'passwordbaru123',
        ])->assertRedirect('/dashboard');
        $this->assertAuthenticated();
    }

    public function test_updating_own_account_requires_current_password(): void
    {
        $admin = $this->createAdmin();

        $this->actingAs($admin)
            ->patch(route('pengguna.update', $admin), [
                'name' => 'Administrator',
                'username' => 'admin.ganti',
                'password' => '',
            ])
            ->assertSessionHasErrorsIn('ubah', 'current_password');

        $this->assertSame('admin@kesra', $admin->fresh()->username);
    }

    public function test_updating_own_account_rejects_wrong_current_password(): void
    {
        $admin = $this->createAdmin();

        $this->actingAs($admin)
            ->patch(route('pengguna.update', $admin), [
                'name' => 'Administrator',
                'username' => 'admin.ganti',
                'password' => '',
                'current_password' => 'password-salah',
            ])
            ->assertSessionHasErrorsIn('ubah', 'current_password');

        $this->assertSame('admin@kesra', $admin->fresh()->username);
    }

    public function test_admin_can_add_new_pengguna_who_can_login(): void
    {
        $admin = $this->createAdmin();

        $this->actingAs($admin)
            ->post(route('pengguna.store'), [
                'name' => 'Operator Hibah',
                'username' => 'operator',
                'password' => 'rahasia123',
            ])
            ->assertRedirect(route('pengguna.index'))
            ->assertSessionHas('status');

        $baru = User::query()
            ->where('username_hash', User::hashUsername('operator'))
            ->firstOrFail();

        $this->assertSame('Operator Hibah', $baru->name);
        $this->assertSame(User::ROLE_USER, $baru->role);
        $this->assertTrue(Hash::check('rahasia123', $baru->password));

        $this->actingAs($admin)
            ->get(route('pengguna.index'))
            ->assertOk()
            ->assertSee('Operator Hibah')
            ->assertSee('operator');

        $this->post('/logout');
        $this->post('/login', [
            'username' => 'operator',
            'password' => 'rahasia123',
        ])->assertRedirect('/dashboard');
        $this->assertAuthenticated();
    }

    public function test_new_pengguna_password_is_not_stored_as_plaintext(): void
    {
        $admin = $this->createAdmin();

        $this->actingAs($admin)->post(route('pengguna.store'), [
            'name' => 'Operator Hibah',
            'username' => 'operator',
            'password' => 'rahasia123',
        ]);

        $row = DB::table('users')
            ->where('username_hash', User::hashUsername('operator'))
            ->first();

        $this->assertNotNull($row);
        $this->assertNotSame('rahasia123', $row->password);
        $this->assertNotSame('operator', $row->username);
    }

    public function test_adding_pengguna_rejects_duplicate_username_case_insensitively(): void
    {
        $admin = $this->createAdmin();

        $this->actingAs($admin)
            ->post(route('pengguna.store'), [
                'name' => 'Duplikat',
                'username' => '  ADMIN@KESRA ',
                'password' => 'rahasia123',
            ])
            ->assertSessionHasErrorsIn('tambah', 'username');

        $this->assertSame(1, User::query()->count());
    }

    public function test_adding_pengguna_validates_required_fields_and_password_length(): void
    {
        $admin = $this->createAdmin();

        $this->actingAs($admin)
            ->post(route('pengguna.store'), [
                'name' => '',
                'username' => '',
                'password' => 'pendek',
            ])
            ->assertSessionHasErrorsIn('tambah', ['name', 'username', 'password']);
    }

    public function test_admin_can_update_other_pengguna_without_current_password(): void
    {
        $admin = $this->createAdmin();
        $lain = $this->createPengguna('Operator Lama', 'operator', 'rahasia123');

        $this->actingAs($admin)
            ->patch(route('pengguna.update', $lain), [
                'name' => 'Operator Baru',
                'username' => 'operator.baru',
                'password' => '',
            ])
            ->assertRedirect(route('pengguna.index'))
            ->assertSessionHas('status');

        $diperbarui = $lain->fresh();

        $this->assertSame('Operator Baru', $diperbarui->name);
        $this->assertSame('operator.baru', $diperbarui->username);
        $this->assertTrue(Hash::check('rahasia123', $diperbarui->password));

        $this->post('/logout');
        $this->post('/login', [
            'username' => 'operator.baru',
            'password' => 'rahasia123',
        ])->assertRedirect('/dashboard');
        $this->assertAuthenticated();
    }

    public function test_admin_can_change_password_of_other_pengguna(): void
    {
        $admin = $this->createAdmin();
        $lain = $this->createPengguna('Operator Lama', 'operator', 'rahasia123');

        $this->actingAs($admin)
            ->patch(route('pengguna.update', $lain), [
                'name' => 'Operator Lama',
                'username' => 'operator',
                'password' => 'passwordbaru123',
            ])
            ->assertRedirect(route('pengguna.index'));

        $this->assertTrue(Hash::check('passwordbaru123', $lain->fresh()->password));
    }

    public function test_updating_other_pengguna_rejects_username_used_by_someone_else(): void
    {
        $admin = $this->createAdmin();
        $lain = $this->createPengguna('Operator Lama', 'operator', 'rahasia123');

        $this->actingAs($admin)
            ->patch(route('pengguna.update', $lain), [
                'name' => 'Operator Lama',
                'username' => 'admin@kesra',
                'password' => '',
            ])
            ->assertSessionHasErrorsIn('ubah', 'username');

        $this->assertSame('operator', $lain->fresh()->username);
    }

    public function test_pengguna_page_shows_validation_errors_for_own_account_form(): void
    {
        $admin = $this->createAdmin();

        $this->actingAs($admin)
            ->from(route('pengguna.index'))
            ->followingRedirects()
            ->patch(route('pengguna.update', $admin), [
                '_form' => 'akun-saya',
                'name' => 'Administrator',
                'username' => 'admin@kesra',
                'password' => '',
                'current_password' => 'password-salah',
            ])
            ->assertOk()
            ->assertSee('Password saat ini tidak sesuai.');
    }

    public function test_pengguna_page_shows_validation_errors_for_other_pengguna_modal(): void
    {
        $admin = $this->createAdmin();
        $lain = $this->createPengguna('Operator Lama', 'operator', 'rahasia123');

        $this->actingAs($admin)
            ->from(route('pengguna.index'))
            ->followingRedirects()
            ->patch(route('pengguna.update', $lain), [
                '_form' => 'ubah-pengguna',
                '_target_id' => $lain->id,
                'name' => 'Operator Lama',
                'username' => 'admin@kesra',
                'password' => '',
            ])
            ->assertOk()
            ->assertSee('Username sudah digunakan.')
            ->assertSee('id="modalUbah'.$lain->id.'"', false)
            ->assertSee('value="admin@kesra"', false);
    }

    public function test_pengguna_page_stays_accessible_when_a_username_cannot_be_decrypted(): void
    {
        $admin = $this->createAdmin();

        DB::table('users')->insert([
            'name' => 'Akun Lama',
            'username' => 'bukan-ciphertext-yang-valid',
            'username_hash' => hash('sha256', 'akun-lama-rusak'),
            'password' => Hash::make('rahasia123'),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->actingAs($admin)
            ->get(route('pengguna.index'))
            ->assertOk()
            ->assertSee('Akun Lama')
            ->assertSee('Username tidak dapat dibaca');
    }

    public function test_pages_stay_accessible_when_logged_in_username_cannot_be_decrypted(): void
    {
        $admin = $this->createAdmin();

        DB::table('users')
            ->where('id', $admin->id)
            ->update(['username' => 'bukan-ciphertext-yang-valid']);

        $admin->refresh();

        $this->actingAs($admin)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Administrator');

        $this->actingAs($admin)
            ->get(route('pengguna.index'))
            ->assertOk()
            ->assertSee('Username lama tidak dapat dibaca');
    }

    public function test_admin_can_delete_other_pengguna(): void
    {
        $admin = $this->createAdmin();
        $lain = $this->createPengguna('Operator Lama', 'operator', 'rahasia123');

        $this->actingAs($admin)
            ->delete(route('pengguna.destroy', $lain))
            ->assertRedirect(route('pengguna.index'))
            ->assertSessionHas('status');

        $this->assertDatabaseMissing('users', ['id' => $lain->id]);
        $this->assertDatabaseHas('users', ['id' => $admin->id]);
    }

    public function test_admin_cannot_delete_own_account(): void
    {
        $admin = $this->createAdmin();

        $this->actingAs($admin)
            ->delete(route('pengguna.destroy', $admin))
            ->assertRedirect(route('pengguna.index'))
            ->assertSessionHas('galat');

        $this->assertDatabaseHas('users', ['id' => $admin->id]);
    }
}
