<?php

namespace App\Services;

use App\Models\Proposal;
use App\Support\AturanProposal;
use Illuminate\Support\Collection;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx as XlsxWriter;

class ProposalExportService
{
    /**
     * Unduh data proposal sebagai CSV.
     *
     * @param  Collection<int, Proposal>  $daftar
     */
    public function csv(Collection $daftar): string
    {
        $handle = fopen('php://temp', 'r+');

        if ($handle === false) {
            return '';
        }

        fwrite($handle, "\xEF\xBB\xBF");
        fputcsv($handle, array_values($this->kolom()), ';', '"', '', "\r\n");

        foreach ($this->baris($daftar) as $baris) {
            fputcsv($handle, $baris, ';', '"', '', "\r\n");
        }

        rewind($handle);

        $isi = stream_get_contents($handle);
        fclose($handle);

        return $isi === false ? '' : $isi;
    }

    /**
     * Unduh data proposal sebagai XLSX yang sudah diformat.
     *
     * @param  Collection<int, Proposal>  $daftar
     */
    public function xlsx(Collection $daftar, string $judul = 'Proposal'): string
    {
        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle($this->judulSheet($judul));

        $kolom = $this->kolom();
        $sheet->fromArray(array_values($kolom), null, 'A1');

        $baris = $this->baris($daftar);

        if ($baris !== []) {
            $sheet->fromArray($baris, null, 'A2');
        }

        $terakhir = Coordinate::stringFromColumnIndex(count($kolom));
        $gayaHeader = [
            'font' => [
                'bold' => true,
                'color' => ['argb' => 'FFFFFFFF'],
            ],
            'fill' => [
                'fillType' => Fill::FILL_SOLID,
                'startColor' => ['argb' => 'FF146C94'],
            ],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_CENTER,
                'vertical' => Alignment::VERTICAL_CENTER,
            ],
        ];

        $sheet->getStyle("A1:{$terakhir}1")->applyFromArray($gayaHeader);
        $sheet->getRowDimension(1)->setRowHeight(24);

        foreach (range(1, count($kolom)) as $index) {
            $sheet->getColumnDimension(Coordinate::stringFromColumnIndex($index))->setAutoSize(true);
        }

        if ($baris !== []) {
            $barisTerakhir = count($baris) + 1;

            foreach (['nilai_rab', 'nilai_realisasi'] as $fieldNominal) {
                $kolomNominal = Coordinate::stringFromColumnIndex(
                    (int) array_search($fieldNominal, array_keys($kolom), true) + 1,
                );

                $sheet->getStyle("{$kolomNominal}2:{$kolomNominal}{$barisTerakhir}")
                    ->getNumberFormat()
                    ->setFormatCode('#,##0');
            }
        }

        $sheet->freezePane('A2');

        $path = tempnam(sys_get_temp_dir(), 'export-proposal-');

        if ($path === false) {
            $spreadsheet->disconnectWorksheets();

            return '';
        }

        try {
            (new XlsxWriter($spreadsheet))->save($path);
            $isi = file_get_contents($path);
        } finally {
            if (is_file($path)) {
                unlink($path);
            }

            $spreadsheet->disconnectWorksheets();
        }

        return $isi === false ? '' : $isi;
    }

    /**
     * Nama berkas unduhan proposal.
     */
    public function namaBerkas(string $kategori, ?int $tahun, string $format): string
    {
        $bagian = array_filter(
            ['proposal', $kategori, $tahun !== null ? (string) $tahun : null, now()->format('Ymd')],
            fn (?string $nilai): bool => $nilai !== null && $nilai !== '',
        );

        return implode('-', $bagian).'.'.$format;
    }

    /**
     * Kolom yang diekspor beserta labelnya.
     *
     * @return array<string, string>
     */
    private function kolom(): array
    {
        return [
            ...AturanProposal::LABEL_KOLOM,
            'progres' => 'Progres',
        ];
    }

    /**
     * Susun baris data sesuai urutan kolom.
     *
     * @param  Collection<int, Proposal>  $daftar
     * @return array<int, array<int, mixed>>
     */
    private function baris(Collection $daftar): array
    {
        return $daftar->map(fn (Proposal $proposal): array => [
            $proposal->nomor_skt_ijop ?? '',
            $proposal->nomor_proposal ?? '',
            $proposal->tanggal_proposal?->format('Y-m-d') ?? '',
            $proposal->tanggal_masuk?->format('Y-m-d') ?? '',
            $proposal->rekomendasi ?? '',
            $proposal->nama_lembaga ?? '',
            $proposal->jenis ?? '',
            $proposal->ketua ?? '',
            $proposal->nomor_hp ?? '',
            $proposal->alamat ?? '',
            $proposal->kecamatan ?? '',
            $proposal->desa ?? '',
            (int) $proposal->nilai_rab,
            $proposal->nilaiRealisasiEfektif(),
            $proposal->peruntukan ?? '',
            $proposal->pengirim ?? '',
            $proposal->penerima ?? '',
            $proposal->nomor_rekening_bank_jatim ?? '',
            $proposal->tanggal_nphd?->format('Y-m-d') ?? '',
            $proposal->nomor_nphd ?? '',
            $proposal->tanggal_spp?->format('Y-m-d') ?? '',
            $proposal->nomor_spp ?? '',
            $proposal->tanggal_sp2d?->format('Y-m-d') ?? '',
            $proposal->nomor_sp2d ?? '',
            $proposal->progres ?? '',
        ])->all();
    }

    /**
     * Nama sheet Excel yang valid dan tidak melebihi 31 karakter.
     */
    private function judulSheet(string $judul): string
    {
        $bersih = trim(preg_replace('/[\\\\\/?*\[\]:]/', ' ', $judul) ?? $judul);
        $bersih = mb_substr($bersih, 0, 31);

        return $bersih !== '' ? $bersih : 'Proposal';
    }
}
