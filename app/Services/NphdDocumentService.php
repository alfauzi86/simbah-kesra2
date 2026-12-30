<?php

namespace App\Services;

use App\Models\Bendahara;
use App\Models\DataSk;
use App\Models\KepalaBagian;
use App\Models\KodeRekening;
use App\Models\Pptk;
use App\Models\Proposal;
use App\Models\SubKegiatan;
use App\Support\Terbilang;
use DOMDocument;
use DOMElement;
use DOMXPath;
use Illuminate\Support\Str;
use RuntimeException;
use ZipArchive;

class NphdDocumentService
{
    /**
     * Nama bagian dokumen Word yang dapat memuat placeholder.
     *
     * @var string
     */
    private const POLA_BAGIAN_DOKUMEN = '/^word\/(document|header\d*|footer\d*)\.xml$/';

    public function __construct(private NphdPdfConverter $pdfConverter) {}

    /**
     * Daftar data yang belum lengkap untuk menyusun NPHD.
     *
     * @return array<int, string>
     */
    public function kekuranganData(Proposal $proposal): array
    {
        $kekurangan = [];
        $kepalaBagian = KepalaBagian::query()->first();
        $dataSk = DataSk::query()->first();
        $bendahara = Bendahara::query()->first();
        $kodeRekening = KodeRekening::query()->first();

        if ($kepalaBagian === null) {
            $kekurangan[] = 'Data kepala bagian di Master NPHD';
        }

        if ($dataSk === null) {
            $kekurangan[] = 'Data SK di Master NPHD';
        }

        if ($bendahara === null) {
            $kekurangan[] = 'Data bendahara pengeluaran pembantu di Master NPHD';
        }

        if (blank($kodeRekening?->kode_perangkat_daerah)) {
            $kekurangan[] = 'Kode perangkat daerah di Master NPHD';
        }

        if (blank($kodeRekening?->kode_rekening_belanja)) {
            $kekurangan[] = 'Kode rekening belanja di Master NPHD';
        }

        if (! Pptk::query()->exists()) {
            $kekurangan[] = 'Data PPTK di Master NPHD';
        }

        if (! SubKegiatan::query()->exists()) {
            $kekurangan[] = 'Data sub kegiatan di Master NPHD';
        }

        $lembaga = $proposal->lembaga;

        if ($lembaga === null) {
            $kekurangan[] = 'Data lembaga pada detail proposal';

            return $kekurangan;
        }

        $fieldLembaga = [
            'nama_lembaga' => 'Nama lembaga pada detail proposal',
            'desa' => 'Desa pada detail proposal',
            'kecamatan' => 'Kecamatan pada detail proposal',
            'ketua' => 'Nama ketua lembaga pada detail proposal',
            'nik_ketua' => 'NIK ketua lembaga pada detail proposal',
            'alamat' => 'Alamat lembaga pada detail proposal',
            'nomor_hp' => 'Nomor HP ketua pada detail proposal',
        ];

        foreach ($fieldLembaga as $field => $label) {
            $nilai = $lembaga->getAttribute($field);

            if (blank($nilai) || trim((string) $nilai) === '-') {
                $kekurangan[] = $label;
            }
        }

        if (blank($proposal->peruntukan)) {
            $kekurangan[] = 'Peruntukan pada detail proposal';
        }

        return $kekurangan;
    }

    /**
     * Susun isi berkas DOCX NPHD yang placeholder-nya sudah terisi.
     */
    public function buatDocx(Proposal $proposal, Pptk $pptk, SubKegiatan $subKegiatan): string
    {
        $template = resource_path('templates/nphd/template_nphd.docx');

        if (! is_file($template)) {
            throw new RuntimeException('Template NPHD tidak ditemukan.');
        }

        $berkasSementara = tempnam(sys_get_temp_dir(), 'nphd-');

        if ($berkasSementara === false || ! copy($template, $berkasSementara)) {
            throw new RuntimeException('Gagal menyalin template NPHD.');
        }

        $nilai = $this->nilaiPlaceholder($proposal, $pptk, $subKegiatan);
        $zip = new ZipArchive;

        try {
            if ($zip->open($berkasSementara) !== true) {
                throw new RuntimeException('Template NPHD tidak dapat dibuka.');
            }

            for ($i = 0; $i < $zip->numFiles; $i++) {
                $nama = $zip->getNameIndex($i);

                if ($nama === false || preg_match(self::POLA_BAGIAN_DOKUMEN, $nama) !== 1) {
                    continue;
                }

                $xml = $zip->getFromIndex($i);

                if ($xml === false) {
                    continue;
                }

                $zip->addFromString($nama, $this->gantiPlaceholder($xml, $nilai));
            }

            $zip->close();
            $isi = file_get_contents($berkasSementara);
        } finally {
            if (is_file($berkasSementara)) {
                unlink($berkasSementara);
            }
        }

        if ($isi === false) {
            throw new RuntimeException('Gagal menyusun dokumen NPHD.');
        }

        return $isi;
    }

    /**
     * Susun NPHD lalu konversi menjadi PDF.
     */
    public function buatPdf(Proposal $proposal, Pptk $pptk, SubKegiatan $subKegiatan): string
    {
        $docx = $this->buatDocx($proposal, $pptk, $subKegiatan);
        $folder = sys_get_temp_dir().DIRECTORY_SEPARATOR.'nphd-'.Str::uuid();
        $pathDocx = $folder.DIRECTORY_SEPARATOR.'nphd.docx';
        $pathPdf = $folder.DIRECTORY_SEPARATOR.'nphd.pdf';

        if (! mkdir($folder, 0755, true) && ! is_dir($folder)) {
            throw new RuntimeException('Folder sementara NPHD tidak dapat dibuat.');
        }

        try {
            file_put_contents($pathDocx, $docx);
            $this->pdfConverter->konversi($pathDocx, $pathPdf);
            $pdf = file_get_contents($pathPdf);

            if ($pdf === false) {
                throw new RuntimeException('Berkas PDF NPHD tidak dapat dibaca.');
            }

            return $pdf;
        } finally {
            foreach (glob($folder.DIRECTORY_SEPARATOR.'*') ?: [] as $berkas) {
                if (is_file($berkas)) {
                    unlink($berkas);
                }
            }

            if (is_dir($folder)) {
                rmdir($folder);
            }
        }
    }

    /**
     * Nama berkas PDF NPHD yang aman diunduh.
     */
    public function namaBerkas(Proposal $proposal): string
    {
        $nomor = str_replace(['/', '\\'], '-', (string) $proposal->nomor_proposal);
        $dasar = Str::slug($nomor !== '' ? $nomor : (string) ($proposal->nama_lembaga ?: 'proposal'));

        return 'NPHD-'.($dasar !== '' ? $dasar : 'proposal').'.pdf';
    }

    /**
     * Nilai pengganti untuk seluruh placeholder template NPHD.
     *
     * @return array<string, string>
     */
    public function nilaiPlaceholder(Proposal $proposal, Pptk $pptk, SubKegiatan $subKegiatan): array
    {
        $lembaga = $proposal->lembaga;
        $kepalaBagian = KepalaBagian::query()->first();
        $dataSk = DataSk::query()->first();
        $bendahara = Bendahara::query()->first();
        $kodeRekening = KodeRekening::query()->first();
        $tanggalNphd = ($proposal->tanggal_nphd ?? now())->copy()->locale('id');
        $nilaiRab = (int) $proposal->nilai_rab;
        $nilaiRealisasi = $proposal->nilaiRealisasiEfektif();
        $tahunProgres = $proposal->tahunProposal();
        $tanggalSk = $dataSk?->tanggal_sk?->copy()->locale('id')->translatedFormat('j F Y') ?? '';
        $namaLembaga = (string) $lembaga?->nama_lembaga;
        $desa = (string) $lembaga?->desa;
        $kecamatan = (string) $lembaga?->kecamatan;

        return [
            'nama_lembaga' => $namaLembaga,
            'nama_lembaga_uppercase' => mb_strtoupper($namaLembaga),
            'desa' => $desa,
            'desa_uppercase' => mb_strtoupper($desa),
            'kecamatan' => $kecamatan,
            'kecamatan_uppercase' => mb_strtoupper($kecamatan),
            'nama_ketua' => (string) $lembaga?->ketua,
            'nik_ketua' => (string) $lembaga?->nik_ketua,
            'alamat_lembaga' => (string) $lembaga?->alamat,
            'nomor_telepon_ketua' => (string) $lembaga?->nomor_hp,
            'peruntukan' => (string) $proposal->peruntukan,
            'nilai_rab' => number_format($nilaiRab, 0, ',', '.'),
            'nilai_rab_terbilang_kapital' => Terbilang::kapitalSetiapKata($nilaiRab),
            'nilai_realisasi_rupiah' => 'Rp '.number_format($nilaiRealisasi, 0, ',', '.'),
            'nilai_realisasi_terbilang' => Terbilang::kalimat($nilaiRealisasi),
            'tahun_progres' => (string) $tahunProgres,
            'tahun_progres_terbilang' => Terbilang::kata($tahunProgres),
            'hari_nphd' => $tanggalNphd->translatedFormat('l'),
            'tanggal_nphd' => $tanggalNphd->translatedFormat('j'),
            'bulan_nphd' => $tanggalNphd->translatedFormat('F'),
            'tanggal_nphd_lengkap' => $tanggalNphd->translatedFormat('j F Y'),
            'nama_kepala_bagian' => (string) $kepalaBagian?->nama,
            'nip_kepala_bagian' => (string) $kepalaBagian?->nip,
            'golongan_pangkat_kepala_bagian' => (string) $kepalaBagian?->golongan_pangkat,
            'jabatan_kepala_bagian' => (string) $kepalaBagian?->jabatan,
            'nomor_sk' => (string) $dataSk?->nomor_sk,
            'tanggal_sk' => $tanggalSk,
            'tentang_sk' => (string) $dataSk?->tentang_sk,
            'nama_bendahara' => (string) $bendahara?->nama,
            'nip_bendahara' => (string) $bendahara?->nip,
            'kode_perangkat_daerah' => (string) $kodeRekening?->kode_perangkat_daerah,
            'kode_rekening_belanja' => (string) $kodeRekening?->kode_rekening_belanja,
            'kode_sub_kegiatan' => (string) $subKegiatan->kode,
            'nama_sub_kegiatan' => (string) $subKegiatan->nama,
            'nama_pptk' => (string) $pptk->nama,
            'nip_pptk' => (string) $pptk->nip,
        ];
    }

    /**
     * Ganti placeholder ${...} di dalam XML Word, termasuk yang terpecah
     * menjadi beberapa node teks/run.
     *
     * @param  array<string, string>  $nilai
     */
    private function gantiPlaceholder(string $xml, array $nilai): string
    {
        $dom = new DOMDocument;
        $dom->preserveWhiteSpace = true;

        if (! @$dom->loadXML($xml, LIBXML_NONET | LIBXML_NOCDATA)) {
            throw new RuntimeException('XML template NPHD tidak valid.');
        }

        $xpath = new DOMXPath($dom);
        $xpath->registerNamespace('w', 'http://schemas.openxmlformats.org/wordprocessingml/2006/main');

        foreach ($xpath->query('//w:p') as $paragraf) {
            if (! $paragraf instanceof DOMElement) {
                continue;
            }

            $simpul = [];

            foreach ($xpath->query('.//w:t', $paragraf) as $node) {
                if ($node instanceof DOMElement) {
                    $simpul[] = $node;
                }
            }

            if ($simpul === []) {
                continue;
            }

            $awalNode = [];
            $teks = '';
            $posisi = 0;

            foreach ($simpul as $node) {
                $awalNode[] = $posisi;
                $isiNode = $node->textContent;
                $teks .= $isiNode;
                $posisi += strlen($isiNode);
            }

            preg_match_all('/\$\{[a-z0-9_]+\}/', $teks, $cocok, PREG_OFFSET_CAPTURE);
            $daftar = $cocok[0] ?? [];

            for ($i = count($daftar) - 1; $i >= 0; $i--) {
                [$placeholder, $mulai] = $daftar[$i];
                $kunci = substr($placeholder, 2, -1);

                if (! array_key_exists($kunci, $nilai)) {
                    continue;
                }

                $akhir = $mulai + strlen($placeholder);
                $indeksAwal = null;
                $indeksAkhir = null;

                foreach ($simpul as $indeks => $node) {
                    $nodeMulai = $awalNode[$indeks];
                    $nodeAkhir = $nodeMulai + strlen($node->textContent);

                    if ($indeksAwal === null && $mulai >= $nodeMulai && $mulai < $nodeAkhir) {
                        $indeksAwal = $indeks;
                    }

                    if ($akhir > $nodeMulai && $akhir <= $nodeAkhir) {
                        $indeksAkhir = $indeks;
                        break;
                    }
                }

                if ($indeksAwal === null || $indeksAkhir === null) {
                    continue;
                }

                $pengganti = $nilai[$kunci];
                $teksAwal = $simpul[$indeksAwal]->textContent;
                $offsetAwal = $mulai - $awalNode[$indeksAwal];

                if ($indeksAwal === $indeksAkhir) {
                    $offsetAkhir = $akhir - $awalNode[$indeksAkhir];
                    $baru = substr($teksAwal, 0, $offsetAwal)
                        .$pengganti
                        .substr($teksAwal, $offsetAkhir);
                    $this->aturTeksNode($simpul[$indeksAwal], $baru);

                    continue;
                }

                $teksAkhir = $simpul[$indeksAkhir]->textContent;
                $offsetAkhir = $akhir - $awalNode[$indeksAkhir];
                $this->aturTeksNode(
                    $simpul[$indeksAwal],
                    substr($teksAwal, 0, $offsetAwal).$pengganti,
                );

                for ($j = $indeksAwal + 1; $j < $indeksAkhir; $j++) {
                    $this->aturTeksNode($simpul[$j], '');
                }

                $this->aturTeksNode($simpul[$indeksAkhir], substr($teksAkhir, $offsetAkhir));
            }
        }

        $hasil = $dom->saveXML();

        if ($hasil === false) {
            throw new RuntimeException('Gagal menyimpan XML NPHD.');
        }

        return $hasil;
    }

    /**
     * Atur isi node teks Word sambil mempertahankan spasi di tepi teks.
     */
    private function aturTeksNode(DOMElement $node, string $teks): void
    {
        $node->textContent = $teks;

        if ($teks !== '' && preg_match('/^\s|\s$/u', $teks) === 1) {
            $node->setAttributeNS('http://www.w3.org/XML/1998/namespace', 'xml:space', 'preserve');
        }
    }
}
