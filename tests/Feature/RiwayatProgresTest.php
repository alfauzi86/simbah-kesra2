<?php

namespace Tests\Feature;

use App\Models\Lembaga;
use App\Models\Proposal;
use App\Models\RiwayatProgres;
use App\Models\User;
use App\Support\AturanProposal;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class RiwayatProgresTest extends TestCase
{
    use RefreshDatabase;

    private function buatPengguna(string $nama, string $username, string $peran): User
    {
        return User::create([
            'name' => $nama,
            'username' => $username,
            'password' => 'rahasia123',
            'role' => $peran,
        ]);
    }

    private function buatProposal(string $progres = 'Berkas Masuk'): Proposal
    {
        Lembaga::query()->create([
            'nomor_skt_ijop' => 'SKT-001/KESRA/2026',
            'nama_lembaga' => 'Masjid Al-Hikmah',
            'jenis' => 'Masjid',
            'ketua' => 'H. Ahmad Fauzi',
            'alamat' => 'Jl. Raya Kediri No. 10',
            'kecamatan' => 'Ngasem',
            'desa' => 'Ngasem',
        ]);

        return Proposal::query()->create([
            'nomor_skt_ijop' => 'SKT-001/KESRA/2026',
            'nomor_proposal' => 'PRP-001/KESRA/2026',
            'tanggal_proposal' => '2026-12-01',
            'tanggal_masuk' => '2026-12-02',
            'nilai_rab' => 10_000_000,
            'peruntukan' => 'Kegiatan uji riwayat',
            'progres' => $progres,
        ]);
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function dataProposalBaru(array $overrides = []): array
    {
        return [
            'nomor_skt_ijop' => 'SKT-099/KESRA/2026',
            'nomor_proposal' => 'PRP-099/KESRA/2026',
            'tanggal_proposal' => '2026-12-01',
            'tanggal_masuk' => '2026-12-03',
            'rekomendasi' => 'Drs. H. Mulyono, M.M.',
            'nama_lembaga' => 'Masjid Al-Ikhlas',
            'jenis' => 'Masjid',
            'ketua' => 'H. Ahmad Fauzi',
            'nomor_hp' => '081234567890',
            'alamat' => 'Jl. Raya Kediri No. 10',
            'kecamatan' => 'Ngasem',
            'desa' => 'Ngasem',
            'nilai_rab' => 'Rp 12.500.000',
            'peruntukan' => 'Renovasi ruang utama',
            'pengirim' => 'Ahmad Fauzi',
            'penerima' => 'Rina Kusumawardani',
            'nomor_rekening_bank_jatim' => '001234567890',
            ...$overrides,
        ];
    }

    public function test_storing_proposal_records_initial_history_with_creator_name(): void
    {
        $admin = $this->buatPengguna('Budi Santoso', 'budi', User::ROLE_ADMIN);

        $response = $this->actingAs($admin)->post('/proposal', $this->dataProposalBaru());

        $proposal = Proposal::query()->where('nomor_proposal', 'PRP-099/KESRA/2026')->sole();
        $response->assertRedirect(route('proposal.show', $proposal));

        $riwayat = RiwayatProgres::query()->sole();
        $this->assertSame($proposal->id, $riwayat->proposal_id);
        $this->assertSame($admin->id, $riwayat->user_id);
        $this->assertSame('Budi Santoso', $riwayat->nama_pengguna);
        $this->assertSame('Berkas Masuk', $riwayat->tahap);
        $this->assertNull($riwayat->tahap_sebelumnya);
        $this->assertSame('2026-12-03', $riwayat->tanggal->toDateString());
    }

    public function test_updating_progress_records_history_and_shows_actor_in_detail(): void
    {
        $admin = $this->buatPengguna('Siti Admin', 'siti', User::ROLE_ADMIN);
        $proposal = $this->buatProposal('Verifikasi Berkas');

        $response = $this->actingAs($admin)
            ->patch(route('proposal.progres.update', $proposal), [
                'progres' => 'Survey Lokasi',
                'tanggal' => '2026-12-21',
                'tindak_lanjut_survey' => 'lanjut',
            ]);

        $response->assertRedirect(route('proposal.show', $proposal));

        $riwayat = RiwayatProgres::query()->sole();
        $this->assertSame($proposal->id, $riwayat->proposal_id);
        $this->assertSame($admin->id, $riwayat->user_id);
        $this->assertSame('Siti Admin', $riwayat->nama_pengguna);
        $this->assertSame('Survey Lokasi', $riwayat->tahap);
        $this->assertSame('Verifikasi Berkas', $riwayat->tahap_sebelumnya);
        $this->assertSame('2026-12-21', $riwayat->tanggal->toDateString());

        $this->actingAs($admin)
            ->get(route('proposal.show', $proposal))
            ->assertOk()
            ->assertSee('Riwayat Progres')
            ->assertSee('Oleh: Siti Admin')
            ->assertSee('Keterangan: Diubah dari Verifikasi Berkas oleh')
            ->assertSee('Siti Admin');
    }

    public function test_progress_history_records_each_user_who_changes_the_stage(): void
    {
        $operator = $this->buatPengguna('Rina Operator', 'rina', User::ROLE_USER);
        $admin = $this->buatPengguna('Budi Admin', 'budi', User::ROLE_ADMIN);
        $proposal = $this->buatProposal('Berkas Masuk');

        $this->actingAs($operator)
            ->patch(route('proposal.progres.update', $proposal), [
                'progres' => 'Verifikasi Berkas',
                'tanggal' => '2026-12-10',
            ])
            ->assertRedirect(route('proposal.show', $proposal));

        $this->actingAs($admin)
            ->patch(route('proposal.progres.update', $proposal), [
                'progres' => 'Survey Lokasi',
                'tanggal' => '2026-12-12',
                'tindak_lanjut_survey' => 'lanjut',
            ])
            ->assertRedirect(route('proposal.show', $proposal));

        $riwayat = RiwayatProgres::query()->orderBy('id')->get();

        $this->assertCount(2, $riwayat);
        $this->assertSame(['Rina Operator', 'Budi Admin'], $riwayat->pluck('nama_pengguna')->all());
        $this->assertSame([$operator->id, $admin->id], $riwayat->pluck('user_id')->all());
        $this->assertSame(['Verifikasi Berkas', 'Survey Lokasi'], $riwayat->pluck('tahap')->all());
        $this->assertSame(['Berkas Masuk', 'Verifikasi Berkas'], $riwayat->pluck('tahap_sebelumnya')->all());
    }

    public function test_proposal_without_history_shows_empty_history_state(): void
    {
        $admin = $this->buatPengguna('Administrator', 'admin', User::ROLE_ADMIN);
        $proposal = $this->buatProposal('Verifikasi Berkas');

        $this->actingAs($admin)
            ->get(route('proposal.show', $proposal))
            ->assertOk()
            ->assertSee('Belum ada riwayat progres.')
            ->assertDontSee('Oleh:');
    }

    public function test_moving_progress_backward_keeps_history_and_hides_actor_on_cleared_stages(): void
    {
        $adminSatu = $this->buatPengguna('Admin Satu', 'admin1', User::ROLE_ADMIN);
        $adminDua = $this->buatPengguna('Admin Dua', 'admin2', User::ROLE_ADMIN);
        $proposal = $this->buatProposal('Berkas Masuk');

        $this->actingAs($adminSatu)
            ->patch(route('proposal.progres.update', $proposal), [
                'progres' => 'Verifikasi Berkas',
                'tanggal' => '2026-12-10',
            ])
            ->assertRedirect(route('proposal.show', $proposal));

        $this->actingAs($adminSatu)
            ->patch(route('proposal.progres.update', $proposal), [
                'progres' => 'Survey Lokasi',
                'tanggal' => '2026-12-12',
                'tindak_lanjut_survey' => 'lanjut',
            ])
            ->assertRedirect(route('proposal.show', $proposal));

        $this->actingAs($adminDua)
            ->patch(route('proposal.progres.update', $proposal), [
                'progres' => 'Verifikasi Berkas',
                'tanggal' => '2026-12-15',
            ])
            ->assertRedirect(route('proposal.show', $proposal));

        $this->assertSame('Verifikasi Berkas', $proposal->fresh()->progres);
        $this->assertSame(3, RiwayatProgres::query()->count());

        $this->actingAs($adminDua)
            ->get(route('proposal.show', $proposal))
            ->assertOk()
            ->assertSee('Oleh: Admin Dua')
            ->assertDontSee('Oleh: Admin Satu')
            ->assertSee('Admin Satu')
            ->assertSee('Diubah dari Survey Lokasi oleh');
    }

    public function test_history_keeps_creator_name_after_user_is_deleted(): void
    {
        $adminLama = $this->buatPengguna('Admin Lama', 'lama', User::ROLE_ADMIN);
        $adminBaru = $this->buatPengguna('Admin Baru', 'baru', User::ROLE_ADMIN);
        $proposal = $this->buatProposal('Berkas Masuk');

        $this->actingAs($adminLama)
            ->patch(route('proposal.progres.update', $proposal), [
                'progres' => 'Verifikasi Berkas',
                'tanggal' => '2026-12-10',
            ])
            ->assertRedirect(route('proposal.show', $proposal));

        $adminLama->delete();

        $riwayat = RiwayatProgres::query()->sole();
        $this->assertNull($riwayat->user_id);
        $this->assertSame('Admin Lama', $riwayat->nama_pengguna);

        $this->actingAs($adminBaru)
            ->get(route('proposal.show', $proposal))
            ->assertOk()
            ->assertSee('Oleh: Admin Lama')
            ->assertSee('Keterangan: Diubah dari Berkas Masuk oleh');
    }

    public function test_import_records_initial_history_with_importing_user_name(): void
    {
        $admin = $this->buatPengguna('Admin Impor', 'impor', User::ROLE_ADMIN);
        $data = $this->dataProposalBaru([
            'nomor_skt_ijop' => 'SKT-777/KESRA/2026',
            'nomor_proposal' => 'PRP-777/KESRA/2026',
            'tanggal_proposal' => '01/12/2026',
            'tanggal_masuk' => '03/12/2026',
        ]);
        $fields = array_keys(AturanProposal::LABEL_KOLOM);
        $content = "\xEF\xBB\xBF";
        $lines = [array_values(AturanProposal::LABEL_KOLOM)];

        $baris = [];

        foreach ($fields as $field) {
            $baris[] = $data[$field] ?? '';
        }

        $lines[] = $baris;

        foreach ($lines as $line) {
            $handle = fopen('php://temp', 'r+');
            fputcsv($handle, $line, ';', '"', '', "\r\n");
            rewind($handle);
            $content .= stream_get_contents($handle);
            fclose($handle);
        }

        $path = tempnam(sys_get_temp_dir(), 'import-csv-');
        file_put_contents($path, $content);
        $berkas = new UploadedFile($path, 'proposal.csv', 'text/csv', null, true);

        $response = $this->actingAs($admin)->post('/proposal/import', [
            'tahun' => 2026,
            'file' => $berkas,
        ]);

        $response->assertRedirect(route('proposal.index'));
        $response->assertSessionHas('status', 'Berhasil mengimpor 1 proposal untuk tahun 2026.');

        $riwayat = RiwayatProgres::query()->sole();
        $this->assertSame($admin->id, $riwayat->user_id);
        $this->assertSame('Admin Impor', $riwayat->nama_pengguna);
        $this->assertSame('Berkas Masuk', $riwayat->tahap);
        $this->assertSame('2026-12-03', $riwayat->tanggal->toDateString());
    }
}
