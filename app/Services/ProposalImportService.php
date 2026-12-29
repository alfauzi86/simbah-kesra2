<?php

namespace App\Services;

use App\Exceptions\ProposalImportException;
use App\Models\Lembaga;
use App\Models\Proposal;
use App\Support\AturanProposal;
use Carbon\Carbon;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataValidation;
use PhpOffice\PhpSpreadsheet\Reader\Csv as CsvReader;
use PhpOffice\PhpSpreadsheet\Reader\Xlsx as XlsxReader;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx as XlsxWriter;
use Throwable;

class ProposalImportService
{
    private const MAX_BARIS = 1000;

    private const MAX_ERROR = 50;

    /**
     * Kolom tanggal pada template impor yang wajib menggunakan format dd/mm/yyyy.
     *
     * @var array<int, string>
     */
    private const FIELD_TANGGAL = [
        'tanggal_proposal',
        'tanggal_masuk',
        'tanggal_nphd',
        'tanggal_spp',
        'tanggal_sp2d',
    ];

    public function __construct(private readonly WilayahKediriService $wilayah) {}

    /**
     * Kolom wajib yang harus ada pada header berkas impor.
     *
     * @var array<int, string>
     */
    private const KOLOM_WAJIB = [
        'nomor_skt_ijop',
        'nama_lembaga',
        'jenis',
        'ketua',
        'nomor_hp',
        'alamat',
        'kecamatan',
        'desa',
        'nomor_rekening_bank_jatim',
        'nomor_proposal',
        'tanggal_proposal',
        'tanggal_masuk',
        'rekomendasi',
        'nilai_rab',
        'peruntukan',
        'pengirim',
        'penerima',
    ];

    /**
     * Alias header tambahan yang diterima selain label dan nama field baku.
     *
     * @var array<string, string>
     */
    private const ALIAS_HEADER = [
        'nomorskt' => 'nomor_skt_ijop',
        'sktijop' => 'nomor_skt_ijop',
        'nama' => 'nama_lembaga',
        'namalembaga' => 'nama_lembaga',
        'jenislembaga' => 'jenis',
        'jenis' => 'jenis',
        'ketua' => 'ketua',
        'ketualembaga' => 'ketua',
        'nohp' => 'nomor_hp',
        'nomorhp' => 'nomor_hp',
        'rab' => 'nilai_rab',
        'nilairab' => 'nilai_rab',
        'realisasi' => 'nilai_realisasi',
        'nilairealisasi' => 'nilai_realisasi',
        'nomorrekening' => 'nomor_rekening_bank_jatim',
        'rekening' => 'nomor_rekening_bank_jatim',
        'nomorrekeningbankjatim' => 'nomor_rekening_bank_jatim',
    ];

    /**
     * Impor proposal dari berkas CSV/XLSX untuk tahun yang dipilih.
     *
     * Seluruh baris divalidasi terlebih dahulu; bila ada satu saja kesalahan,
     * tidak ada proposal yang disimpan. Lembaga baru didaftarkan otomatis,
     * sedangkan SKT/IJOP yang sudah terdaftar memakai data lembaga yang ada.
     *
     * @return array{jumlah: int, tahun: int}
     */
    public function impor(UploadedFile $berkas, int $tahun): array
    {
        $baris = $this->bacaBaris($berkas);
        [$petaKolom, $headerIndex] = $this->petakanHeader($baris);

        $pesan = AturanProposal::messages();
        $atribut = AturanProposal::attributes();

        $daftar = [];
        $kesalahan = [];
        $nomorProposalTerpakai = [];
        $lembagaDb = [];
        $lembagaBaru = [];
        $jumlahBaris = 0;

        foreach ($baris as $index => $row) {
            if ($index <= $headerIndex || $this->barisKosong($row)) {
                continue;
            }

            $jumlahBaris++;

            if ($jumlahBaris > self::MAX_BARIS) {
                throw new ProposalImportException([
                    'Jumlah baris data melebihi batas maksimal '.number_format(self::MAX_BARIS, 0, ',', '.').' baris.',
                ]);
            }

            $nomorBaris = $index + 1;
            $mentah = array_fill_keys(array_keys(AturanProposal::LABEL_KOLOM), null);

            foreach ($petaKolom as $kolomIndex => $field) {
                $mentah[$field] = $row[$kolomIndex] ?? null;
            }

            foreach (self::FIELD_TANGGAL as $field) {
                $mentah[$field] = $this->normalisasiTanggal($mentah[$field] ?? null, $tahun);
            }

            $data = AturanProposal::normalisasi($mentah);
            $nomorSkt = (string) ($data['nomor_skt_ijop'] ?? '');
            $nomorProposal = mb_strtolower(trim((string) ($data['nomor_proposal'] ?? '')));

            if ($nomorProposal !== '' && isset($nomorProposalTerpakai[$nomorProposal])) {
                $kesalahan[] = "Baris {$nomorBaris} (Nomor Proposal): Nomor proposal duplikat dengan baris {$nomorProposalTerpakai[$nomorProposal]} di dalam berkas.";

                continue;
            }

            if ($nomorProposal !== '') {
                $nomorProposalTerpakai[$nomorProposal] = $nomorBaris;
            }

            $wajibLembaga = false;

            if ($nomorSkt !== '') {
                if (! array_key_exists($nomorSkt, $lembagaDb)) {
                    $lembagaDb[$nomorSkt] = Lembaga::query()->find($nomorSkt);
                }

                $terdaftar = $lembagaDb[$nomorSkt];

                if ($terdaftar !== null) {
                    $beda = $this->fieldLembagaBerbeda(
                        $data,
                        $terdaftar->only(AturanProposal::FIELD_LEMBAGA),
                    );

                    if ($beda !== []) {
                        $kesalahan[] = "Baris {$nomorBaris} (Nomor SKT/IJOP): Data lembaga untuk nomor SKT/IJOP {$nomorSkt} berbeda dengan data lembaga yang sudah terdaftar (".implode(', ', $beda).').';

                        continue;
                    }
                } elseif (! isset($lembagaBaru[$nomorSkt])) {
                    $wajibLembaga = true;
                    $lembagaBaru[$nomorSkt] = [
                        'baris' => $nomorBaris,
                        'data' => array_intersect_key($data, array_flip(AturanProposal::FIELD_LEMBAGA)),
                    ];
                } else {
                    $beda = $this->fieldLembagaBerbeda($data, $lembagaBaru[$nomorSkt]['data']);

                    if ($beda !== []) {
                        $kesalahan[] = "Baris {$nomorBaris} (Nomor SKT/IJOP): Data lembaga untuk nomor SKT/IJOP {$nomorSkt} berbeda dengan baris {$lembagaBaru[$nomorSkt]['baris']} di dalam berkas (".implode(', ', $beda).').';

                        continue;
                    }
                }
            }

            $validator = Validator::make($data, AturanProposal::rules($wajibLembaga, false), $pesan, $atribut);

            if ($validator->fails()) {
                foreach ($validator->errors()->messages() as $field => $messages) {
                    foreach ($messages as $message) {
                        $label = AturanProposal::label((string) $field);
                        $kesalahan[] = "Baris {$nomorBaris} ({$label}): {$message}";
                    }
                }
            } else {
                $daftar[] = $data;
            }
        }

        if ($kesalahan !== []) {
            $tampil = array_slice($kesalahan, 0, self::MAX_ERROR);

            if (count($kesalahan) > self::MAX_ERROR) {
                $sisa = count($kesalahan) - self::MAX_ERROR;
                $tampil[] = "Dan {$sisa} kesalahan lainnya.";
            }

            throw new ProposalImportException($tampil);
        }

        if ($daftar === []) {
            throw new ProposalImportException([
                'Berkas tidak memiliki baris data proposal yang dapat diimpor.',
            ]);
        }

        DB::transaction(function () use ($daftar, $lembagaBaru): void {
            foreach ($lembagaBaru as $nomorSkt => $lembaga) {
                Lembaga::query()->create([
                    'nomor_skt_ijop' => $nomorSkt,
                    ...$lembaga['data'],
                ]);
            }

            foreach ($daftar as $data) {
                $proposal = Proposal::query()->create([
                    'nomor_skt_ijop' => $data['nomor_skt_ijop'],
                    'nomor_proposal' => $data['nomor_proposal'],
                    'tanggal_proposal' => $data['tanggal_proposal'],
                    'tanggal_masuk' => $data['tanggal_masuk'],
                    'rekomendasi' => $data['rekomendasi'],
                    'nilai_rab' => $data['nilai_rab'],
                    'nilai_realisasi' => $data['nilai_realisasi'],
                    'peruntukan' => $data['peruntukan'],
                    'pengirim' => $data['pengirim'],
                    'penerima' => $data['penerima'],
                    'tanggal_nphd' => $data['tanggal_nphd'],
                    'nomor_nphd' => $data['nomor_nphd'],
                    'tanggal_spp' => $data['tanggal_spp'],
                    'nomor_spp' => $data['nomor_spp'],
                    'tanggal_sp2d' => $data['tanggal_sp2d'],
                    'nomor_sp2d' => $data['nomor_sp2d'],
                    'progres' => 'Berkas Masuk',
                ]);

                $proposal->catatRiwayatProgres(
                    'Berkas Masuk',
                    $data['tanggal_masuk'] ?? null,
                    null,
                    auth()->user(),
                );
            }
        });

        return [
            'jumlah' => count($daftar),
            'tahun' => $tahun,
        ];
    }

    /**
     * Field lembaga pada baris impor yang terisi namun berbeda dengan acuan.
     *
     * @param  array<string, mixed>  $data
     * @param  array<string, mixed>  $acuan
     * @return array<int, string>
     */
    private function fieldLembagaBerbeda(array $data, array $acuan): array
    {
        $beda = [];

        foreach (AturanProposal::FIELD_LEMBAGA as $field) {
            $nilai = $data[$field] ?? null;

            if ($nilai === null || (is_string($nilai) && trim($nilai) === '')) {
                continue;
            }

            $nilaiAcuan = $acuan[$field] ?? null;

            if ($nilaiAcuan === null || (is_string($nilaiAcuan) && trim($nilaiAcuan) === '')) {
                $nilaiAcuan = null;
            }

            $kiri = AturanProposal::normalisasi([$field => $nilai])[$field];
            $kanan = AturanProposal::normalisasi([$field => $nilaiAcuan])[$field];

            if ($kiri !== $kanan) {
                $beda[] = AturanProposal::label($field);
            }
        }

        return $beda;
    }

    /**
     * Template CSV berisi baris header.
     */
    public function templateCsv(): string
    {
        $handle = fopen('php://temp', 'r+');

        if ($handle === false) {
            return '';
        }

        fwrite($handle, "\xEF\xBB\xBF");
        fputcsv($handle, array_values(AturanProposal::LABEL_KOLOM), ';', '"', '', "\r\n");
        rewind($handle);

        $isi = stream_get_contents($handle);
        fclose($handle);

        return $isi === false ? '' : $isi;
    }

    /**
     * Template XLSX berisi baris header yang sudah diformat.
     */
    public function templateXlsx(): string
    {
        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Proposal');

        $kolom = array_values(AturanProposal::LABEL_KOLOM);
        $sheet->fromArray($kolom, null, 'A1');

        $terakhir = $sheet->getHighestColumn();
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

        $this->terapkanFormatTanggal($sheet, $kolom);
        $this->terapkanDropdownJenisLembaga($sheet, $kolom);
        $this->terapkanDropdownKecamatan($spreadsheet, $sheet, $kolom);

        foreach (range('A', $terakhir) as $huruf) {
            $sheet->getColumnDimension($huruf)->setAutoSize(true);
        }

        $sheet->freezePane('A2');

        $path = tempnam(sys_get_temp_dir(), 'template-proposal-');

        if ($path === false) {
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
     * Terapkan format tanggal dd/mm/yyyy pada seluruh baris data kolom tanggal.
     *
     * @param  array<int, string>  $kolom
     */
    private function terapkanFormatTanggal(Worksheet $sheet, array $kolom): void
    {
        foreach (self::FIELD_TANGGAL as $field) {
            $indeks = array_search(AturanProposal::label($field), $kolom, true);

            if ($indeks === false) {
                continue;
            }

            $huruf = Coordinate::stringFromColumnIndex($indeks + 1);
            $sheet->getStyle("{$huruf}2:{$huruf}".(self::MAX_BARIS + 1))
                ->getNumberFormat()
                ->setFormatCode(NumberFormat::FORMAT_DATE_DDMMYYYY);
        }
    }

    /**
     * Tambahkan dropdown kecamatan pada seluruh baris data template dengan
     * daftar kecamatan Kabupaten Kediri pada sheet tersembunyi.
     *
     * @param  array<int, string>  $kolom
     */
    private function terapkanDropdownKecamatan(Spreadsheet $spreadsheet, Worksheet $sheet, array $kolom): void
    {
        $indeks = array_search(AturanProposal::label('kecamatan'), $kolom, true);
        $daftarKecamatan = $this->wilayah->kecamatan()
            ->pluck('nama')
            ->filter()
            ->values()
            ->all();

        if ($indeks === false || $daftarKecamatan === []) {
            return;
        }

        $referensi = $spreadsheet->createSheet();
        $referensi->setTitle('Referensi');
        $referensi->setCellValue('A1', AturanProposal::label('kecamatan'));
        $referensi->fromArray(
            array_map(fn (string $nama): array => [$nama], $daftarKecamatan),
            null,
            'A2',
        );
        $referensi->setSheetState(Worksheet::SHEETSTATE_HIDDEN);

        $huruf = Coordinate::stringFromColumnIndex($indeks + 1);
        $formula = 'Referensi!$A$2:$A$'.(count($daftarKecamatan) + 1);

        foreach (range(2, self::MAX_BARIS + 1) as $baris) {
            $validasi = $sheet->getCell($huruf.$baris)->getDataValidation();
            $validasi->setType(DataValidation::TYPE_LIST);
            $validasi->setErrorStyle(DataValidation::STYLE_STOP);
            $validasi->setAllowBlank(true);
            $validasi->setShowInputMessage(true);
            $validasi->setShowErrorMessage(true);
            $validasi->setErrorTitle('Kecamatan tidak valid');
            $validasi->setError('Pilih kecamatan yang tersedia di Kabupaten Kediri.');
            $validasi->setPromptTitle('Pilih kecamatan');
            $validasi->setPrompt('Klik panah dropdown dan pilih salah satu kecamatan.');
            $validasi->setFormula1($formula);
        }
    }

    /**
     * Tambahkan dropdown jenis lembaga pada seluruh baris data template agar
     * pengisian tidak salah tulis.
     *
     * @param  array<int, string>  $kolom
     */
    private function terapkanDropdownJenisLembaga(Worksheet $sheet, array $kolom): void
    {
        $indeks = array_search(AturanProposal::label('jenis'), $kolom, true);

        if ($indeks === false) {
            return;
        }

        $huruf = Coordinate::stringFromColumnIndex($indeks + 1);
        $formula = '"'.implode(',', Lembaga::JENIS_LEMBAGA).'"';

        foreach (range(2, self::MAX_BARIS + 1) as $baris) {
            $validasi = $sheet->getCell($huruf.$baris)->getDataValidation();
            $validasi->setType(DataValidation::TYPE_LIST);
            $validasi->setErrorStyle(DataValidation::STYLE_STOP);
            $validasi->setAllowBlank(true);
            $validasi->setShowInputMessage(true);
            $validasi->setShowErrorMessage(true);
            $validasi->setErrorTitle('Jenis lembaga tidak valid');
            $validasi->setError('Pilih jenis lembaga dari daftar.');
            $validasi->setPromptTitle('Pilih jenis lembaga');
            $validasi->setPrompt('Klik panah dropdown dan pilih salah satu jenis lembaga.');
            $validasi->setFormula1($formula);
        }
    }

    /**
     * Baca seluruh baris dari berkas CSV atau XLSX.
     *
     * @return array<int, array<int, mixed>>
     */
    private function bacaBaris(UploadedFile $berkas): array
    {
        $path = $berkas->getRealPath();
        $ekstensi = strtolower($berkas->getClientOriginalExtension());

        try {
            if ($ekstensi === 'csv') {
                $isi = (string) file_get_contents($path);
                $isi = preg_replace('/^\xEF\xBB\xBF/', '', $isi) ?? $isi;
                $barisPertama = strtok($isi, "\r\n") ?: '';

                $reader = new CsvReader;
                $reader->setDelimiter($this->deteksiPemisah($barisPertama));
                $reader->setInputEncoding('UTF-8');
                $reader->setReadDataOnly(true);
            } else {
                $reader = new XlsxReader;
                $reader->setReadDataOnly(true);
            }

            $spreadsheet = $reader->load((string) $path);

            try {
                $baris = $spreadsheet->getActiveSheet()->toArray(null, true, false, false);
            } finally {
                $spreadsheet->disconnectWorksheets();
            }
        } catch (Throwable) {
            throw new ProposalImportException([
                'Berkas tidak dapat dibaca. Pastikan format file benar dan tidak rusak.',
            ]);
        }

        return is_array($baris) ? array_values($baris) : [];
    }

    /**
     * Tentukan indeks baris header dan peta kolom ke nama field.
     *
     * @param  array<int, array<int, mixed>>  $baris
     * @return array{0: array<int, string>, 1: int}
     */
    private function petakanHeader(array $baris): array
    {
        $headerIndex = null;
        $header = [];

        foreach ($baris as $index => $row) {
            if ($this->barisKosong($row)) {
                continue;
            }

            $headerIndex = $index;
            $header = $row;
            break;
        }

        if ($headerIndex === null) {
            throw new ProposalImportException([
                'Berkas kosong dan tidak memiliki baris header.',
            ]);
        }

        $alias = $this->aliasHeader();
        $peta = [];

        foreach ($header as $kolomIndex => $nilai) {
            $kunci = $this->normalisasiHeader((string) $nilai);

            if ($kunci === '' || ! isset($alias[$kunci])) {
                continue;
            }

            $peta[$kolomIndex] = $alias[$kunci];
        }

        $tersedia = array_values($peta);
        $hilang = [];

        foreach (self::KOLOM_WAJIB as $field) {
            if (! in_array($field, $tersedia, true)) {
                $hilang[] = AturanProposal::label($field);
            }
        }

        if ($hilang !== []) {
            throw new ProposalImportException([
                'Kolom wajib tidak ditemukan: '.implode(', ', $hilang).'.',
            ]);
        }

        return [$peta, $headerIndex];
    }

    /**
     * @return array<string, string>
     */
    private function aliasHeader(): array
    {
        $alias = [];

        foreach (AturanProposal::LABEL_KOLOM as $field => $label) {
            $alias[$this->normalisasiHeader($label)] = $field;
            $alias[$this->normalisasiHeader($field)] = $field;
        }

        foreach (self::ALIAS_HEADER as $nama => $field) {
            $alias[$this->normalisasiHeader($nama)] = $field;
        }

        return $alias;
    }

    private function normalisasiHeader(string $header): string
    {
        $header = str_replace(["\xEF\xBB\xBF", "\xFEFF"], '', $header);
        $header = mb_strtolower(trim($header));

        return preg_replace('/[^a-z0-9]+/', '', $header) ?? '';
    }

    private function deteksiPemisah(string $baris): string
    {
        $penghitung = [
            ';' => substr_count($baris, ';'),
            ',' => substr_count($baris, ','),
            "\t" => substr_count($baris, "\t"),
        ];

        arsort($penghitung);

        return (string) array_key_first($penghitung) ?: ',';
    }

    /**
     * @param  array<int, mixed>  $row
     */
    private function barisKosong(array $row): bool
    {
        foreach ($row as $nilai) {
            if ($nilai !== null && trim((string) $nilai) !== '') {
                return false;
            }
        }

        return true;
    }

    /**
     * Ubah nilai tanggal berformat dd/mm/yyyy atau serial Excel asli menjadi
     * Y-m-d dengan tahun sesuai pilihan pengguna, sambil mempertahankan bulan
     * dan hari. Sel kosong menghasilkan null agar tidak wajib diisi.
     */
    private function normalisasiTanggal(mixed $nilai, int $tahun): ?string
    {
        if ($nilai === null || trim((string) $nilai) === '') {
            return null;
        }

        if (is_int($nilai) || is_float($nilai)) {
            if ((float) $nilai <= 0 || (float) $nilai >= 100000) {
                return 'tanggal-tidak-valid';
            }

            try {
                $tanggal = Carbon::instance(ExcelDate::excelToDateTimeObject((float) $nilai));
            } catch (Throwable) {
                return 'tanggal-tidak-valid';
            }

            return $this->susunTanggal($tahun, $tanggal->month, $tanggal->day);
        }

        $teks = trim((string) $nilai);

        if (preg_match('/^\d{2}\/\d{2}\/\d{4}$/', $teks) !== 1) {
            return 'tanggal-tidak-valid';
        }

        try {
            $tanggal = Carbon::createFromFormat('!d/m/Y', $teks);
        } catch (Throwable) {
            return 'tanggal-tidak-valid';
        }

        $errors = Carbon::getLastErrors();

        if ($tanggal === false || ($errors !== false && ($errors['warning_count'] > 0 || $errors['error_count'] > 0))) {
            return 'tanggal-tidak-valid';
        }

        return $this->susunTanggal($tahun, $tanggal->month, $tanggal->day);
    }

    private function susunTanggal(int $tahun, int $bulan, int $hari): string
    {
        if (! checkdate($bulan, $hari, $tahun)) {
            return 'tanggal-tidak-valid';
        }

        return sprintf('%04d-%02d-%02d', $tahun, $bulan, $hari);
    }
}
