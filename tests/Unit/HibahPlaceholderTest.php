<?php

namespace Tests\Unit;

use App\Support\HibahPlaceholder;
use Tests\TestCase;

class HibahPlaceholderTest extends TestCase
{
    private HibahPlaceholder $hibah;

    protected function setUp(): void
    {
        parent::setUp();

        $this->hibah = new HibahPlaceholder;
    }

    public function test_available_years_start_in_2021_and_end_this_year(): void
    {
        $tahun = $this->hibah->tahunTersedia();

        $this->assertSame(HibahPlaceholder::TAHUN_AWAL, $tahun[0]);
        $this->assertSame(now()->year, end($tahun));
        $this->assertCount(now()->year - HibahPlaceholder::TAHUN_AWAL + 1, $tahun);
    }

    public function test_plan_covers_next_two_years_with_proposal_and_rab(): void
    {
        $rencana = $this->hibah->rencanaDuaTahun();

        $this->assertSame([now()->year + 1, now()->year + 2], $this->hibah->tahunRencana());
        $this->assertSame($this->hibah->tahunRencana(), array_keys($rencana));
        $this->assertSame(18, $this->hibah->totalCalon());

        foreach ($rencana as $tahun => $item) {
            $this->assertSame(9, $item['proposal']);
            $this->assertSame((int) $this->hibah->calon($tahun)->sum('dana'), $item['rab']);
        }

        $this->assertGreaterThan(
            $rencana[now()->year + 1]['rab'],
            $rencana[now()->year + 2]['rab'],
        );
    }

    public function test_yearly_totals_match_recipient_rows(): void
    {
        $perTahun = $this->hibah->danaPerTahun();

        $this->assertCount(count($this->hibah->tahunTersedia()), $perTahun);

        foreach ($perTahun as $tahun => $dana) {
            $this->assertSame($this->hibah->penyaluran($tahun)->sum('dana'), $dana);
        }

        $this->assertSame($this->hibah->penyaluran()->sum('dana'), $this->hibah->totalDana());
    }

    public function test_progress_splits_distribution_statuses(): void
    {
        $tahun = now()->year;
        $progres = $this->hibah->progresPenyaluran($tahun);

        $this->assertSame($this->hibah->penyaluran($tahun)->count(), $progres['totalKegiatan']);
        $this->assertSame($this->hibah->totalDana($tahun), $progres['totalDana']);
        $this->assertSame(
            $progres['totalDana'],
            $progres['tersalurkan']['dana'] + $progres['proses']['dana'],
        );
        $this->assertSame(
            $progres['totalKegiatan'],
            $progres['tersalurkan']['kegiatan'] + $progres['proses']['kegiatan'],
        );
        $this->assertEqualsWithDelta(100, $progres['tersalurkan']['persen'] + $progres['proses']['persen'], 1);
    }

    public function test_jenis_and_kecamatan_breakdown_cover_every_row(): void
    {
        $tahun = now()->year;

        $jenis = $this->hibah->komposisiJenis($tahun);
        $kecamatan = $this->hibah->sebaranKecamatan($tahun);

        $this->assertSame($this->hibah->penyaluran($tahun)->count(), array_sum(array_column($jenis, 'jumlah')));
        $this->assertSame($this->hibah->totalDana($tahun), array_sum(array_column($jenis, 'dana')));
        $this->assertSame($this->hibah->totalDana($tahun), array_sum(array_column($kecamatan, 'dana')));
        $this->assertArrayHasKey('Masjid', $jenis);
        $this->assertArrayHasKey('Kota Kediri', $kecamatan);
        $this->assertSame(
            max(array_column($jenis, 'dana')),
            $jenis[array_key_first($jenis)]['dana'],
        );
    }
}
