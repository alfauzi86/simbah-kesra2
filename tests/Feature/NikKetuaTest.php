<?php

namespace Tests\Feature;

use App\Models\Proposal;
use App\Models\User;
use Database\Seeders\ProposalSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class NikKetuaTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(ProposalSeeder::class);
    }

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

    private function proposal(): Proposal
    {
        return Proposal::query()
            ->where('nomor_proposal', 'PRP-001/KESRA/2026')
            ->firstOrFail();
    }

    public function test_admin_sees_add_nik_button_when_nik_is_empty(): void
    {
        $proposal = $this->proposal();
        $lembaga = $proposal->lembaga;

        $this->actingAs($this->createAdmin())
            ->get(route('proposal.show', $proposal))
            ->assertOk()
            ->assertSee('NIK Ketua Lembaga')
            ->assertSee('Belum diisi')
            ->assertSee('Tambah NIK')
            ->assertSee('data-buka-nik', false)
            ->assertSee('aria-controls="nikModal"', false)
            ->assertSee(route('lembaga.nik-ketua.update', $lembaga), false);
    }

    public function test_admin_sees_edit_nik_button_when_nik_exists(): void
    {
        $proposal = $this->proposal();
        $lembaga = $proposal->lembaga;
        $lembaga->update(['nik_ketua' => '3506012345678901']);

        $this->actingAs($this->createAdmin())
            ->get(route('proposal.show', $proposal))
            ->assertOk()
            ->assertSee('3506012345678901')
            ->assertSee('Ubah NIK')
            ->assertDontSee('Tambah NIK');
    }

    public function test_non_admin_does_not_see_nik_action_controls(): void
    {
        $proposal = $this->proposal();
        $lembaga = $proposal->lembaga;
        $lembaga->update(['nik_ketua' => '3506012345678901']);

        $this->actingAs($this->createPengguna())
            ->get(route('proposal.show', $proposal))
            ->assertOk()
            ->assertSee('NIK Ketua Lembaga')
            ->assertSee('3506012345678901')
            ->assertDontSee('data-buka-nik', false)
            ->assertDontSee('Tambah NIK')
            ->assertDontSee('Ubah NIK')
            ->assertDontSee(route('lembaga.nik-ketua.update', $lembaga), false);
    }

    public function test_admin_can_save_nik_ketua(): void
    {
        $admin = $this->createAdmin();
        $proposal = $this->proposal();
        $lembaga = $proposal->lembaga;

        $this->actingAs($admin)
            ->from(route('proposal.show', $proposal))
            ->patch(route('lembaga.nik-ketua.update', $lembaga), [
                'nik_ketua' => '3506012345678901',
            ])
            ->assertRedirect(route('proposal.show', $proposal))
            ->assertSessionHas('status', 'NIK ketua lembaga berhasil disimpan.');

        $this->assertSame('3506012345678901', $lembaga->fresh()->nik_ketua);
    }

    public function test_admin_can_update_existing_nik_ketua(): void
    {
        $admin = $this->createAdmin();
        $proposal = $this->proposal();
        $lembaga = $proposal->lembaga;
        $lembaga->update(['nik_ketua' => '3506012345678901']);

        $this->actingAs($admin)
            ->from(route('proposal.show', $proposal))
            ->patch(route('lembaga.nik-ketua.update', $lembaga), [
                'nik_ketua' => '3506011111111111',
            ])
            ->assertRedirect(route('proposal.show', $proposal));

        $this->assertSame('3506011111111111', $lembaga->fresh()->nik_ketua);
    }

    /**
     * @return array<string, array{0: string, 1: string}>
     */
    public static function nikTidakValid(): array
    {
        return [
            'kosong' => ['', 'NIK ketua lembaga wajib diisi.'],
            'kurang dari 16 digit' => ['350601234567890', 'NIK ketua lembaga harus terdiri dari 16 digit angka.'],
            'lebih dari 16 digit' => ['35060123456789012', 'NIK ketua lembaga harus terdiri dari 16 digit angka.'],
            'mengandung huruf' => ['350601234567890A', 'NIK ketua lembaga harus terdiri dari 16 digit angka.'],
        ];
    }

    #[DataProvider('nikTidakValid')]
    public function test_admin_cannot_save_invalid_nik(string $nik, string $pesan): void
    {
        $admin = $this->createAdmin();
        $proposal = $this->proposal();
        $lembaga = $proposal->lembaga;

        $resp = $this->actingAs($admin)
            ->from(route('proposal.show', $proposal))
            ->patch(route('lembaga.nik-ketua.update', $lembaga), [
                'nik_ketua' => $nik,
            ])
            ->assertRedirect(route('proposal.show', $proposal))
            ->assertSessionHasErrorsIn('nik', ['nik_ketua' => $pesan]);

        $this->assertFalse($resp->getSession()->get('errors')->getBag('default')->any());
        $this->assertNull($lembaga->fresh()->nik_ketua);
    }

    public function test_invalid_nik_reopens_nik_modal_without_opening_progress_modal(): void
    {
        $admin = $this->createAdmin();
        $proposal = $this->proposal();
        $lembaga = $proposal->lembaga;

        $this->actingAs($admin)
            ->from(route('proposal.show', $proposal))
            ->patch(route('lembaga.nik-ketua.update', $lembaga), [
                'nik_ketua' => '12345',
            ]);

        $halaman = $this->actingAs($admin)
            ->get(route('proposal.show', $proposal))
            ->assertOk()
            ->assertSee('value="12345"', false)
            ->assertSee('NIK ketua lembaga harus terdiri dari 16 digit angka.');

        $isi = $halaman->getContent();

        $this->assertMatchesRegularExpression('/<div class="progress-modal" id="nikModal"\s*>/', $isi);
        $this->assertMatchesRegularExpression('/<div class="progress-modal" id="progressModal"\s+hidden/', $isi);
    }

    public function test_non_admin_cannot_save_nik_ketua(): void
    {
        $proposal = $this->proposal();
        $lembaga = $proposal->lembaga;

        $this->actingAs($this->createPengguna())
            ->patch(route('lembaga.nik-ketua.update', $lembaga), [
                'nik_ketua' => '3506012345678901',
            ])
            ->assertForbidden();

        $this->assertNull($lembaga->fresh()->nik_ketua);
    }

    public function test_guest_cannot_save_nik_ketua(): void
    {
        $proposal = $this->proposal();
        $lembaga = $proposal->lembaga;

        $this->patch(route('lembaga.nik-ketua.update', $lembaga), [
            'nik_ketua' => '3506012345678901',
        ])->assertRedirect('/login');

        $this->assertNull($lembaga->fresh()->nik_ketua);
    }
}
