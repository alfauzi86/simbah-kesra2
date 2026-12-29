<?php

namespace Tests\Feature;

use App\Models\Lembaga;
use App\Models\Proposal;
use App\Models\User;
use Database\Seeders\ProposalSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class HakAksesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(ProposalSeeder::class);

        Http::fake([
            '*districts/3506.json' => Http::response([
                ['id' => '3506010', 'regency_id' => '3506', 'name' => 'MOJO'],
            ], 200),
            '*villages/*' => Http::response([
                ['id' => '3506010001', 'district_id' => '3506010', 'name' => 'MOJO'],
            ], 200),
        ]);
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

    private function proposal(string $nomor): Proposal
    {
        return Proposal::query()
            ->where('nomor_proposal', $nomor)
            ->orWhere('nomor_skt_ijop', $nomor)
            ->orderBy('id')
            ->firstOrFail();
    }

    private function proposalLewatSurvey(): Proposal
    {
        return Proposal::query()
            ->whereNotIn('progres', ['Berkas Masuk', 'Verifikasi Berkas', 'Survey Lokasi'])
            ->orderBy('id')
            ->firstOrFail();
    }

    public function test_non_admin_can_access_allowed_pages(): void
    {
        $pengguna = $this->createPengguna();
        $proposal = $this->proposal('PRP-001/KESRA/2026');
        $lembaga = Lembaga::query()->firstOrFail();

        $this->actingAs($pengguna)->get(route('dashboard'))->assertOk();
        $this->actingAs($pengguna)->get(route('proposal.index'))->assertOk();
        $this->actingAs($pengguna)->get(route('proposal.create'))->assertOk();
        $this->actingAs($pengguna)->get(route('proposal.show', $proposal))->assertOk();
        $this->actingAs($pengguna)->get(route('lembaga.index'))->assertOk();
        $this->actingAs($pengguna)->get(route('lembaga.show', $lembaga))->assertOk();
    }

    public function test_non_admin_does_not_see_admin_controls(): void
    {
        $pengguna = $this->createPengguna();

        $this->actingAs($pengguna)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertDontSee('Kelola Pengguna')
            ->assertDontSee(route('pengguna.index'), false);

        $this->actingAs($pengguna)
            ->get(route('proposal.index'))
            ->assertOk()
            ->assertDontSee('id="tombolExport"', false)
            ->assertDontSee(route('proposal.export', ['format' => 'xlsx', 'kategori' => 'masuk']), false);

        $this->actingAs($pengguna)
            ->get(route('proposal.create'))
            ->assertOk()
            ->assertDontSee('Input Massal')
            ->assertDontSee('id="importModal"', false)
            ->assertDontSee(route('proposal.import'), false);
    }

    public function test_admin_still_sees_admin_controls(): void
    {
        $admin = $this->createAdmin();

        $this->actingAs($admin)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Kelola Pengguna')
            ->assertSee(route('pengguna.index'), false);

        $this->actingAs($admin)
            ->get(route('proposal.index'))
            ->assertOk()
            ->assertSee('data-export', false);

        $this->actingAs($admin)
            ->get(route('proposal.create'))
            ->assertOk()
            ->assertSee('Input Massal')
            ->assertSee('id="importModal"', false);
    }

    public function test_non_admin_is_forbidden_from_admin_routes(): void
    {
        $pengguna = $this->createPengguna();
        $admin = $this->createAdmin();

        $this->actingAs($pengguna)->get(route('pengguna.index'))->assertForbidden();
        $this->actingAs($pengguna)->post(route('pengguna.store'), [
            'name' => 'Baru',
            'username' => 'baru',
            'password' => 'rahasia123',
        ])->assertForbidden();

        $this->actingAs($pengguna)->patch(route('pengguna.update', $admin), [
            'name' => 'Administrator',
            'username' => 'admin@kesra',
        ])->assertForbidden();

        $this->actingAs($pengguna)->delete(route('pengguna.destroy', $admin))->assertForbidden();

        $this->actingAs($pengguna)
            ->get(route('proposal.export', ['format' => 'csv', 'kategori' => 'masuk']))
            ->assertForbidden();

        $this->actingAs($pengguna)
            ->get(route('proposal.import.template', ['format' => 'csv']))
            ->assertForbidden();

        $this->actingAs($pengguna)
            ->post(route('proposal.import'))
            ->assertForbidden();

        $this->assertSame($admin->fresh()->username, 'admin@kesra');
    }

    public function test_non_admin_can_update_progress_up_to_survey_lokasi(): void
    {
        $pengguna = $this->createPengguna();
        $proposal = $this->proposal('PRP-001/KESRA/2026');

        $this->actingAs($pengguna)
            ->patch(route('proposal.progres.update', $proposal), [
                'progres' => 'Verifikasi Berkas',
                'tanggal' => '2026-12-21',
            ])
            ->assertRedirect(route('proposal.show', $proposal))
            ->assertSessionHasNoErrors();

        $this->assertSame('Verifikasi Berkas', $proposal->fresh()->progres);

        $this->actingAs($pengguna)
            ->patch(route('proposal.progres.update', $proposal), [
                'progres' => 'Survey Lokasi',
                'tanggal' => '2026-12-22',
                'tindak_lanjut_survey' => 'lanjut',
            ])
            ->assertRedirect(route('proposal.show', $proposal))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('proposals', [
            'id' => $proposal->id,
            'progres' => 'Survey Lokasi',
            'tindak_lanjut_survey' => 'lanjut',
        ]);
    }

    public function test_non_admin_cannot_update_progress_beyond_survey_lokasi(): void
    {
        $pengguna = $this->createPengguna();
        $proposal = $this->proposal('PRP-001/KESRA/2026');

        $this->actingAs($pengguna)
            ->patch(route('proposal.progres.update', $proposal), [
                'progres' => 'Diusulkan',
                'tanggal' => '2026-12-22',
                'tahun_diusulkan' => (string) ((int) now()->year + 1),
                'nilai_realisasi' => '50000000',
            ])
            ->assertSessionHasErrors('progres');

        $this->assertNotSame('Diusulkan', $proposal->fresh()->progres);
    }

    public function test_non_admin_cannot_update_proposal_already_past_survey_lokasi(): void
    {
        $pengguna = $this->createPengguna();
        $proposal = $this->proposalLewatSurvey();
        $progresAwal = $proposal->progres;

        $this->actingAs($pengguna)
            ->patch(route('proposal.progres.update', $proposal), [
                'progres' => 'Survey Lokasi',
                'tanggal' => '2026-12-22',
                'tindak_lanjut_survey' => 'lanjut',
            ])
            ->assertSessionHasErrors('progres');

        $this->assertSame($progresAwal, $proposal->fresh()->progres);
    }

    public function test_non_admin_progress_ui_marks_stages_after_survey_as_admin_only(): void
    {
        $pengguna = $this->createPengguna();
        $proposal = $this->proposal('PRP-001/KESRA/2026');

        $this->actingAs($pengguna)
            ->get(route('proposal.show', $proposal))
            ->assertOk()
            ->assertSee('Anda dapat mengubah progres hingga tahap Survey Lokasi.')
            ->assertSee('aria-label="Progres ke tahap Diusulkan hanya dapat diubah oleh admin"', false)
            ->assertDontSee('aria-label="Ubah progres ke tahap Diusulkan"', false)
            ->assertDontSee('aria-label="Buat NPHD"', false);
    }

    public function test_non_admin_progress_ui_is_locked_when_proposal_already_past_survey(): void
    {
        $pengguna = $this->createPengguna();
        $proposal = $this->proposalLewatSurvey();

        $this->actingAs($pengguna)
            ->get(route('proposal.show', $proposal))
            ->assertOk()
            ->assertSee('Progres proposal ini sudah melewati tahap Survey Lokasi dan hanya dapat diubah oleh admin.')
            ->assertDontSee('class="progress-step-action"'."\n", false)
            ->assertDontSee('data-progres="Verifikasi Berkas"', false)
            ->assertDontSee('data-progres="Survey Lokasi"', false);
    }
}
