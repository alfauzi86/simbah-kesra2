<?php

namespace Tests\Feature;

use App\Services\NphdPdfConverter;
use Illuminate\Process\PendingProcess;
use Illuminate\Support\Facades\Process;
use Tests\TestCase;

class NphdPdfConverterTest extends TestCase
{
    public function test_word_conversion_passes_windows_system_environment_to_process(): void
    {
        if (PHP_OS_FAMILY !== 'Windows') {
            $this->markTestSkipped('Konversi Word COM hanya tersedia di Windows.');
        }

        $folder = sys_get_temp_dir().DIRECTORY_SEPARATOR.'nphd-test-'.uniqid();
        mkdir($folder, 0755, true);

        $docxPath = $folder.DIRECTORY_SEPARATOR.'nphd.docx';
        $pdfPath = $folder.DIRECTORY_SEPARATOR.'nphd.pdf';
        file_put_contents($docxPath, 'dokumen uji');

        $lingkungan = null;

        Process::fake(function (PendingProcess $proses) use ($pdfPath, &$lingkungan) {
            if (($proses->command[0] ?? null) === 'powershell.exe') {
                $lingkungan = $proses->environment;
                file_put_contents($pdfPath, "%PDF-1.4\nisi uji");
            }

            return Process::result();
        });

        try {
            app(NphdPdfConverter::class)->konversi($docxPath, $pdfPath);
        } finally {
            @unlink($docxPath);
            @unlink($pdfPath);
            @rmdir($folder);
        }

        $this->assertIsArray($lingkungan);

        $kunciLingkungan = array_change_key_case($lingkungan, CASE_UPPER);

        $this->assertArrayHasKey('SYSTEMROOT', $kunciLingkungan);
        $this->assertSame(getenv('SystemRoot'), $kunciLingkungan['SYSTEMROOT']);
        $this->assertArrayHasKey('PATH', $kunciLingkungan);
    }
}
