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

    public function test_candidates_cover_the_next_two_years(): void
    {
        $this->assertSame([now()->year + 1, now()->year + 2], $this->hibah->tahunCalon());
        $this->assertSame(9, $this->hibah->calon(now()->year + 1)->count());
        $this->assertSame(9, $this->hibah->calon(now()->year + 2)->count());
        $this->assertSame(18, $this->hibah->totalCalon());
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

    public function test_category_composition_counts_every_distribution(): void
    {
        $komposisi = $this->hibah->komposisiKategori();

        $this->assertSame($this->hibah->totalPenyaluran(), array_sum($komposisi));
        $this->assertArrayHasKey('Tempat Ibadah', $komposisi);
        $this->assertArrayHasKey('Keolahragaan', $komposisi);
    }
}
