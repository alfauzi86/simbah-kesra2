<?php

namespace Tests\Unit;

use App\Models\Proposal;
use App\Support\RingkasanProposal;
use Tests\TestCase;

class RingkasanProposalTest extends TestCase
{
    private int $tahun;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tahun = (int) now()->year;
    }

    public function test_available_years_start_in_2021_and_end_this_year(): void
    {
        $ringkasan = $this->ringkasan();

        $tahun = $ringkasan->tahunTersedia();

        $this->assertSame(RingkasanProposal::TAHUN_AWAL, $tahun[0]);
        $this->assertSame($this->tahun, end($tahun));
        $this->assertCount($this->tahun - RingkasanProposal::TAHUN_AWAL + 1, $tahun);
    }

    public function test_penyaluran_and_calon_filter_proposals_by_year_range(): void
    {
        $ringkasan = $this->ringkasan();

        $this->assertCount(4, $ringkasan->penyaluran());
        $this->assertCount(2, $ringkasan->calon());
        $this->assertSame(2, $ringkasan->totalPenerima());
        $this->assertSame(4, $ringkasan->totalPenyaluran());
        $this->assertSame(500_000_000, $ringkasan->totalDana());
    }

    public function test_plan_covers_next_two_years_with_proposal_and_rab(): void
    {
        $ringkasan = $this->ringkasan();
        $rencana = $ringkasan->rencanaDuaTahun();

        $this->assertSame([$this->tahun + 1, $this->tahun + 2], $ringkasan->tahunRencana());
        $this->assertSame($ringkasan->tahunRencana(), array_keys($rencana));
        $this->assertSame(2, $ringkasan->totalCalon());
        $this->assertSame(1, $rencana[$this->tahun + 1]['proposal']);
        $this->assertSame(150_000_000, $rencana[$this->tahun + 1]['rab']);
        $this->assertSame(1, $rencana[$this->tahun + 2]['proposal']);
        $this->assertSame(250_000_000, $rencana[$this->tahun + 2]['rab']);
    }

    public function test_yearly_totals_cover_every_available_year(): void
    {
        $ringkasan = $this->ringkasan();
        $perTahun = $ringkasan->danaPerTahun();

        $this->assertCount(count($ringkasan->tahunTersedia()), $perTahun);
        $this->assertSame(100_000_000, $perTahun[$this->tahun - 1]);
        $this->assertSame(400_000_000, $perTahun[$this->tahun]);
        $this->assertSame($ringkasan->totalDana(), array_sum($perTahun));
    }

    public function test_progress_splits_approved_and_in_progress_proposals(): void
    {
        $ringkasan = $this->ringkasan();
        $progres = $ringkasan->progresPenyaluran($this->tahun);

        $this->assertSame(400_000_000, $progres['totalDana']);
        $this->assertSame(3, $progres['totalKegiatan']);
        $this->assertSame(1, $progres['tersalurkan']['kegiatan']);
        $this->assertSame(1, $progres['tersalurkan']['lembaga']);
        $this->assertSame(200_000_000, $progres['tersalurkan']['dana']);
        $this->assertSame(50, $progres['tersalurkan']['persen']);
        $this->assertSame(2, $progres['proses']['kegiatan']);
        $this->assertSame(1, $progres['proses']['lembaga']);
        $this->assertSame(200_000_000, $progres['proses']['dana']);
        $this->assertSame(50, $progres['proses']['persen']);
        $this->assertSame($progres['totalDana'], $progres['tersalurkan']['dana'] + $progres['proses']['dana']);
    }

    public function test_jenis_and_kecamatan_breakdown_cover_every_row(): void
    {
        $ringkasan = $this->ringkasan();
        $jenis = $ringkasan->komposisiJenis($this->tahun);
        $kecamatan = $ringkasan->sebaranKecamatan($this->tahun);

        $this->assertSame(3, array_sum(array_column($jenis, 'jumlah')));
        $this->assertSame(400_000_000, array_sum(array_column($jenis, 'dana')));
        $this->assertArrayHasKey('Masjid', $jenis);
        $this->assertArrayHasKey('Lembaga', $jenis);
        $this->assertSame(3, array_sum(array_column($kecamatan, 'jumlah')));
        $this->assertSame(400_000_000, array_sum(array_column($kecamatan, 'dana')));
        $this->assertArrayHasKey('Ngasem', $kecamatan);
        $this->assertArrayHasKey('Pare', $kecamatan);
    }

    public function test_proposals_without_tanggal_proposal_use_fallback_year(): void
    {
        $proposal = new Proposal;
        $proposal->nomor_skt_ijop = 'SKT-999/KESRA/'.$this->tahun;
        $proposal->tanggal_masuk = sprintf('%d-02-10', $this->tahun);
        $proposal->progres = 'Berkas Masuk';
        $proposal->nilai_rab = 50_000_000;
        $proposal->nama_lembaga = 'Lembaga Tanpa Tanggal';
        $proposal->jenis = 'Masjid';
        $proposal->kecamatan = 'Ngasem';

        $ringkasan = new RingkasanProposal(collect([$proposal]));

        $this->assertSame(1, $ringkasan->totalPenyaluran());
        $this->assertSame(50_000_000, $ringkasan->totalDana());
        $this->assertSame(50_000_000, $ringkasan->danaPerTahun()[$this->tahun]);
    }

    public function test_realization_value_overrides_rab_in_disbursement_metrics(): void
    {
        $proposal = new Proposal;
        $proposal->nomor_skt_ijop = 'SKT-999/KESRA/'.$this->tahun;
        $proposal->tanggal_proposal = sprintf('%d-02-10', $this->tahun);
        $proposal->progres = 'Realisasi';
        $proposal->nilai_rab = 200_000_000;
        $proposal->nilai_realisasi = 175_000_000;
        $proposal->nama_lembaga = 'Lembaga Realisasi';
        $proposal->jenis = 'Masjid';
        $proposal->kecamatan = 'Ngasem';

        $ringkasan = new RingkasanProposal(collect([$proposal]));
        $progres = $ringkasan->progresPenyaluran($this->tahun);

        $this->assertSame(175_000_000, $ringkasan->totalDana());
        $this->assertSame(175_000_000, $ringkasan->danaPerTahun()[$this->tahun]);
        $this->assertSame(175_000_000, $progres['totalDana']);
        $this->assertSame(175_000_000, $progres['tersalurkan']['dana']);
        $this->assertSame(175_000_000, $ringkasan->komposisiJenis($this->tahun)['Masjid']['dana']);
        $this->assertSame(175_000_000, $ringkasan->sebaranKecamatan($this->tahun)['Ngasem']['dana']);
    }

    private function ringkasan(): RingkasanProposal
    {
        return new RingkasanProposal(collect([
            $this->proposal($this->tahun - 1, 'Realisasi', 100_000_000, 'Masjid Al-Hikmah', 'Masjid', 'Ngasem'),
            $this->proposal($this->tahun, 'Realisasi', 200_000_000, 'Masjid Al-Hikmah', 'Masjid', 'Ngasem'),
            $this->proposal($this->tahun, 'Verifikasi Berkas', 100_000_000, 'PMI Kab. Kediri', 'Lembaga', 'Pare'),
            $this->proposal($this->tahun, 'Berkas Masuk', 100_000_000, 'PMI Kab. Kediri', 'Lembaga', 'Pare'),
            $this->proposal($this->tahun + 1, 'Verifikasi Berkas', 150_000_000, 'BAZNAS Kab. Kediri', 'Lembaga', 'Kota'),
            $this->proposal($this->tahun + 2, 'Survey Lokasi', 250_000_000, 'BAZNAS Kab. Kediri', 'Lembaga', 'Kota'),
            $this->proposal(2020, 'Realisasi', 999_000_000, 'Luar Rentang', 'Lembaga', 'Kota'),
            $this->proposal($this->tahun + 3, 'Realisasi', 999_000_000, 'Luar Rencana', 'Lembaga', 'Kota'),
        ]));
    }

    private function proposal(
        int $tahun,
        string $progres,
        int $nilaiRab,
        string $namaLembaga,
        string $jenis,
        string $kecamatan,
    ): Proposal {
        $proposal = new Proposal;
        $proposal->nomor_skt_ijop = match ($namaLembaga) {
            'Masjid Al-Hikmah' => 'SKT-040/KESRA/2027',
            'PMI Kab. Kediri' => 'IJOP-021/2028',
            'BAZNAS Kab. Kediri' => 'IJOP-020/2028',
            default => 'NOMOR-'.md5($namaLembaga),
        };
        $proposal->tanggal_proposal = sprintf('%d-01-15', $tahun);
        $proposal->progres = $progres;
        $proposal->nilai_rab = $nilaiRab;
        $proposal->nama_lembaga = $namaLembaga;
        $proposal->jenis = $jenis;
        $proposal->kecamatan = $kecamatan;

        return $proposal;
    }
}
