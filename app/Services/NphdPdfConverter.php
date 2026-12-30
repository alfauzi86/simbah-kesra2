<?php

namespace App\Services;

use Illuminate\Support\Facades\Process;
use RuntimeException;
use Throwable;

/**
 * Mengubah dokumen NPHD (.docx) menjadi PDF menggunakan aplikasi yang
 * tersedia di server: Microsoft Word di Windows atau LibreOffice.
 */
class NphdPdfConverter
{
    /**
     * Konversi dokumen DOCX menjadi PDF pada lokasi yang ditentukan.
     */
    public function konversi(string $docxPath, string $pdfPath): void
    {
        if (! is_file($docxPath)) {
            throw new RuntimeException('Berkas DOCX NPHD tidak ditemukan.');
        }

        if (is_file($pdfPath)) {
            unlink($pdfPath);
        }

        $berhasil = PHP_OS_FAMILY === 'Windows'
            ? ($this->denganWord($docxPath, $pdfPath) || $this->denganLibreOffice($docxPath, $pdfPath))
            : $this->denganLibreOffice($docxPath, $pdfPath);

        if (! $berhasil || ! is_file($pdfPath) || filesize($pdfPath) === 0) {
            throw new RuntimeException(
                'Gagal membuat PDF NPHD. Pastikan Microsoft Word atau LibreOffice terpasang di server.',
            );
        }
    }

    /**
     * Konversi memakai Microsoft Word lewat PowerShell COM.
     */
    private function denganWord(string $docxPath, string $pdfPath): bool
    {
        $docx = $this->kutipPowerShell($docxPath);
        $pdf = $this->kutipPowerShell($pdfPath);

        $skrip = <<<PS
\$ErrorActionPreference = 'Stop'
\$word = New-Object -ComObject Word.Application
\$word.Visible = \$false
try {
    \$dokumen = \$word.Documents.Open('{$docx}', \$false, \$true)
    \$dokumen.ExportAsFixedFormat('{$pdf}', 17)
    \$dokumen.Close(\$false)
} finally {
    \$word.Quit()
}
PS;

        $terenkode = base64_encode(mb_convert_encoding($skrip, 'UTF-16LE', 'UTF-8'));

        try {
            $hasil = Process::timeout(120)
                ->env($this->lingkunganSistem())
                ->run([
                    'powershell.exe',
                    '-NoProfile',
                    '-NonInteractive',
                    '-EncodedCommand',
                    $terenkode,
                ]);

            return $hasil->successful() && is_file($pdfPath) && filesize($pdfPath) > 0;
        } catch (Throwable) {
            return false;
        }
    }

    /**
     * Konversi memakai LibreOffice headless.
     */
    private function denganLibreOffice(string $docxPath, string $pdfPath): bool
    {
        $biner = PHP_OS_FAMILY === 'Windows' ? 'soffice.exe' : 'soffice';
        $folderKeluaran = dirname($pdfPath);
        $pdfHasil = $folderKeluaran.DIRECTORY_SEPARATOR.pathinfo($docxPath, PATHINFO_FILENAME).'.pdf';

        try {
            $hasil = Process::timeout(120)
                ->env($this->lingkunganSistem())
                ->run([
                    $biner,
                    '--headless',
                    '--convert-to',
                    'pdf',
                    '--outdir',
                    $folderKeluaran,
                    $docxPath,
                ]);
        } catch (Throwable) {
            return false;
        }

        if (! $hasil->successful() || ! is_file($pdfHasil)) {
            return false;
        }

        if ($pdfHasil !== $pdfPath) {
            rename($pdfHasil, $pdfPath);
        }

        return is_file($pdfPath) && filesize($pdfPath) > 0;
    }

    /**
     * Environment sistem yang diwariskan ke proses konversi.
     *
     * Pada SAPI web, Symfony Process menyaring environment bawaan sistem
     * (misalnya SystemRoot di Windows). Tanpa itu PowerShell gagal dimuat.
     *
     * @return array<string, string>
     */
    private function lingkunganSistem(): array
    {
        $lingkungan = getenv();

        if (! is_array($lingkungan)) {
            return [];
        }

        return array_filter(
            $lingkungan,
            static fn (mixed $nilai): bool => is_string($nilai),
        );
    }

    /**
     * Escape path untuk string literal PowerShell berkutip tunggal.
     */
    private function kutipPowerShell(string $path): string
    {
        return str_replace("'", "''", $path);
    }
}
