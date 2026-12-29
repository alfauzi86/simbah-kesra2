@extends('layouts.app')

@section('title', 'Input Proposal')

@push('styles')
    <link href="{{ asset('css/proposal.css') }}" rel="stylesheet">
    <link href="{{ asset('css/proposal-form.css') }}" rel="stylesheet">
@endpush

@section('content')
    @php
        $nilaiRabLama = preg_replace('/\D/', '', (string) old('nilai_rab'));
        $nilaiRabTampil = $nilaiRabLama === '' ? '' : number_format((int) $nilaiRabLama, 0, ',', '.');
        $importErrors = session('import_errors', []);
        $importTerbuka = old('_form') === 'import' && ($errors->any() || $importErrors !== []);
        $lembagaTerdaftar = $lembagaTerdaftar ?? null;
        $lembagaTerkunci = $lembagaTerdaftar !== null;
        $nilaiLembaga = fn (string $field) => old(
            $field,
            $lembagaTerdaftar?->getAttribute($field) ?? '',
        );
    @endphp

    <div class="page-shell proposal-form-shell">
        <div class="page-container">
            <nav class="detail-breadcrumb" aria-label="Breadcrumb">
                <ol class="breadcrumb">
                    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Dasbor</a></li>
                    <li class="breadcrumb-item"><a href="{{ route('proposal.index') }}">Data Proposal</a></li>
                    <li class="breadcrumb-item active" aria-current="page">Input Proposal</li>
                </ol>
            </nav>

            <header class="page-head form-page-head">
                <div>
                    <p class="page-eyebrow">Manajemen Hibah</p>
                    <h1 class="page-title">Input Proposal</h1>
                    <p class="page-subtitle">
                        Lengkapi data proposal hibah yang masuk. Field bertanda
                        <span class="required-mark" aria-hidden="true">*</span> wajib diisi.
                    </p>
                </div>
                <div class="form-head-actions">
                    @can('admin')
                        <button type="button" class="btn-input-massal" id="bukaImportMassal"
                                aria-haspopup="dialog" aria-controls="importModal">
                            <i class="bi bi-file-earmark-spreadsheet" aria-hidden="true"></i>
                            Input Massal
                        </button>
                    @endcan
                    <a class="back-link" href="{{ route('proposal.index') }}">
                        <i class="bi bi-arrow-left" aria-hidden="true"></i>
                        Kembali ke Data Proposal
                    </a>
                </div>
            </header>

            @can('admin')
            <div class="import-modal" id="importModal" @if (! $importTerbuka) hidden @endif>
                <div class="import-backdrop" data-tutup-import></div>
                <div class="import-dialog" role="dialog" aria-modal="true"
                     aria-labelledby="importTitle" aria-describedby="importDesc" tabindex="-1">
                    <header class="import-head">
                        <span class="import-head-icon" aria-hidden="true">
                            <i class="bi bi-file-earmark-spreadsheet"></i>
                        </span>
                        <div>
                            <h2 id="importTitle">Input Massal Proposal</h2>
                            <p id="importDesc">Unggah berkas <strong>.xlsx</strong> atau <strong>.csv</strong> berisi banyak proposal sekaligus.</p>
                        </div>
                        <button type="button" class="import-close" data-tutup-import aria-label="Tutup dialog">
                            <i class="bi bi-x-lg" aria-hidden="true"></i>
                        </button>
                    </header>

                    <form class="import-form" id="formImportProposal" method="POST"
                          action="{{ route('proposal.import') }}" enctype="multipart/form-data" novalidate>
                        @csrf
                        <input type="hidden" name="_form" value="import">

                        @if ($importErrors !== [])
                            <div class="form-alert is-error import-errors" role="alert">
                                <i class="bi bi-exclamation-triangle-fill" aria-hidden="true"></i>
                                <div>
                                    <strong>Impor gagal. Perbaiki kesalahan berikut:</strong>
                                    <ul>
                                        @foreach ($importErrors as $importError)
                                            <li>{{ $importError }}</li>
                                        @endforeach
                                    </ul>
                                </div>
                            </div>
                        @endif

                        @if ($errors->any() && old('_form') === 'import')
                            <div class="form-alert is-error import-errors" role="alert">
                                <i class="bi bi-exclamation-triangle-fill" aria-hidden="true"></i>
                                <div>
                                    <strong>Periksa kembali data impor.</strong>
                                    <ul>
                                        @foreach ($errors->all() as $error)
                                            <li>{{ $error }}</li>
                                        @endforeach
                                    </ul>
                                </div>
                            </div>
                        @endif

                        <div class="import-field">
                            <label for="import_tahun" class="form-label">
                                Tahun Proposal <span class="required-mark" aria-hidden="true">*</span>
                            </label>
                            <select class="form-select @error('tahun') is-invalid @enderror"
                                    id="import_tahun" name="tahun" required>
                                @foreach (range($tahunBerjalan, $tahunAwal) as $tahunItem)
                                    <option value="{{ $tahunItem }}" @selected((string) old('tahun', $tahunBerjalan) === (string) $tahunItem)>
                                        Tahun {{ $tahunItem }}
                                        @if ($tahunItem === $tahunBerjalan)
                                            (tahun berjalan)
                                        @endif
                                    </option>
                                @endforeach
                            </select>
                            <p class="form-help">
                                Semua data dalam berkas akan disimpan ke tahun yang dipilih. Bulan dan tanggal
                                dari kolom tanggal tetap dipertahankan, sedangkan tahunnya disesuaikan.
                            </p>
                            @error('tahun')
                                <div class="form-error">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="import-field">
                            <label for="import_file" class="form-label">
                                Berkas Proposal <span class="required-mark" aria-hidden="true">*</span>
                            </label>
                            <label class="import-drop" for="import_file">
                                <input type="file"
                                       class="import-file-input @error('file') is-invalid @enderror"
                                       id="import_file"
                                       name="file"
                                       accept=".xlsx,.csv,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet,text/csv"
                                       required>
                                <span class="import-drop-icon" aria-hidden="true">
                                    <i class="bi bi-cloud-arrow-up"></i>
                                </span>
                                <span class="import-drop-copy">
                                    <strong id="importFileName">Pilih berkas .xlsx atau .csv</strong>
                                    <span>Klik untuk memilih berkas dari perangkat Anda.</span>
                                </span>
                            </label>
                            <p class="form-help">
                                Maksimal 5 MB dan 1.000 baris data. Baris pertama harus berisi nama kolom.
                                Kolom Nomor Proposal, Tanggal Proposal, dan Tanggal Masuk tetap harus ada, tetapi nilainya boleh dikosongkan.
                                Kolom Tanggal NPHD, Nomor NPHD, Tanggal SPP, Nomor SPP, Tanggal SP2D, dan Nomor SP2D boleh dikosongkan.
                                Semua kolom tanggal wajib menggunakan format dd/mm/yyyy, contoh 15/02/2024.
                            </p>
                            @error('file')
                                <div class="form-error">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="import-template">
                            <div>
                                <strong>Belum punya berkas?</strong>
                                <span>Gunakan template agar urutan kolom sesuai form.</span>
                            </div>
                            <div class="import-template-links">
                                <a href="{{ route('proposal.import.template', ['format' => 'xlsx']) }}">
                                    <i class="bi bi-file-earmark-excel" aria-hidden="true"></i>
                                    Template XLSX
                                </a>
                                <a href="{{ route('proposal.import.template', ['format' => 'csv']) }}">
                                    <i class="bi bi-filetype-csv" aria-hidden="true"></i>
                                    Template CSV
                                </a>
                            </div>
                        </div>

                        <footer class="import-actions">
                            <button type="button" class="btn-form-secondary" data-tutup-import>Batal</button>
                            <button type="submit" class="btn-form-primary" id="tombolImporProposal">
                                <i class="bi bi-upload" aria-hidden="true"></i>
                                <span class="btn-label">Impor Sekarang</span>
                            </button>
                        </footer>
                    </form>
                </div>
            </div>
            @endcan

            @if ($errors->any() && old('_form') !== 'import')
                <div class="form-alert is-error" role="alert">
                    <i class="bi bi-exclamation-triangle-fill" aria-hidden="true"></i>
                    <div>
                        <strong>Periksa kembali data proposal.</strong>
                        <ul>
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                </div>
            @endif

            <form class="proposal-form" id="formProposal" method="POST" action="{{ route('proposal.store') }}" novalidate>
                @csrf

                <section class="form-card" aria-labelledby="lembaga-title">
                    <header class="form-card-head">
                        <span class="form-step" aria-hidden="true">1</span>
                        <div>
                            <h2 id="lembaga-title">Identitas Lembaga</h2>
                            <p>Nomor SKT/IJOP menjadi identitas lembaga. Jika sudah terdaftar, data lembaga terkunci.</p>
                        </div>
                        <span class="form-card-icon" aria-hidden="true"><i class="bi bi-buildings"></i></span>
                    </header>

                    <div class="form-grid">
                        <div class="form-field is-wide">
                            <label for="nomor_skt_ijop" class="form-label">
                                Nomor SKT/IJOP <span class="required-mark" aria-hidden="true">*</span>
                            </label>
                            <input type="text"
                                   class="form-control @error('nomor_skt_ijop') is-invalid @enderror"
                                   id="nomor_skt_ijop"
                                   name="nomor_skt_ijop"
                                   value="{{ old('nomor_skt_ijop') }}"
                                   placeholder="Contoh: SKT-014/KESRA/2026"
                                   maxlength="100"
                                   autocomplete="off"
                                   required
                                   aria-describedby="nomor_skt_ijop_help nomor_skt_ijop_status"
                                   data-cek-url="{{ route('proposal.cek-skt') }}">
                            <p class="form-help" id="nomor_skt_ijop_help">
                                Nomor ini milik lembaga. Bila belum terdaftar, lembaga baru akan didaftarkan bersama proposal ini.
                            </p>
                            <p class="form-warning" id="nomor_skt_ijop_status" role="status"
                               @if (! $lembagaTerkunci) hidden @endif>
                                @if ($lembagaTerkunci)
                                    Lembaga sudah terdaftar. Data lembaga dikunci; lengkapi data proposal di bawah.
                                @endif
                            </p>
                            @error('nomor_skt_ijop')
                                <div class="form-error">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="form-field">
                            <label for="nama_lembaga" class="form-label">
                                Nama Lembaga <span class="required-mark" aria-hidden="true">*</span>
                            </label>
                            <input type="text"
                                   class="form-control @error('nama_lembaga') is-invalid @enderror"
                                   id="nama_lembaga"
                                   name="nama_lembaga"
                                   value="{{ $nilaiLembaga('nama_lembaga') }}"
                                   placeholder="Contoh: Masjid Al-Hikmah"
                                   maxlength="150"
                                   autocomplete="organization"
                                   data-field-lembaga
                                   @disabled($lembagaTerkunci)
                                   required>
                            @error('nama_lembaga')
                                <div class="form-error">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="form-field">
                            <label for="jenis" class="form-label">
                                Jenis Lembaga <span class="required-mark" aria-hidden="true">*</span>
                            </label>
                            <select class="form-select @error('jenis') is-invalid @enderror"
                                    id="jenis"
                                    name="jenis"
                                    data-field-lembaga
                                    @disabled($lembagaTerkunci)
                                    required>
                                <option value="">Pilih jenis lembaga&hellip;</option>
                                @foreach ($jenisLembaga as $jenis)
                                    <option value="{{ $jenis }}" @selected($nilaiLembaga('jenis') === $jenis)>
                                        {{ $jenis }}
                                    </option>
                                @endforeach
                            </select>
                            @error('jenis')
                                <div class="form-error">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="form-field">
                            <label for="ketua" class="form-label">
                                Ketua Lembaga <span class="required-mark" aria-hidden="true">*</span>
                            </label>
                            <input type="text"
                                   class="form-control @error('ketua') is-invalid @enderror"
                                   id="ketua"
                                   name="ketua"
                                   value="{{ $nilaiLembaga('ketua') }}"
                                   placeholder="Nama ketua lembaga"
                                   maxlength="150"
                                   autocomplete="name"
                                   data-field-lembaga
                                   @disabled($lembagaTerkunci)
                                   required>
                            @error('ketua')
                                <div class="form-error">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="form-field">
                            <label for="nomor_hp" class="form-label">
                                Nomor HP <span class="field-badge">Opsional</span>
                            </label>
                            <input type="tel"
                                   class="form-control @error('nomor_hp') is-invalid @enderror"
                                   id="nomor_hp"
                                   name="nomor_hp"
                                   value="{{ $nilaiLembaga('nomor_hp') }}"
                                   placeholder="Contoh: 0812 3456 7890"
                                   maxlength="20"
                                   inputmode="tel"
                                   autocomplete="tel"
                                   data-field-lembaga
                                   @disabled($lembagaTerkunci)
                                   aria-describedby="nomor_hp_help">
                            <p class="form-help" id="nomor_hp_help">Boleh dikosongkan jika belum tersedia.</p>
                            @error('nomor_hp')
                                <div class="form-error">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="form-field is-wide">
                            <label for="alamat" class="form-label">
                                Alamat <span class="required-mark" aria-hidden="true">*</span>
                            </label>
                            <input type="text"
                                   class="form-control @error('alamat') is-invalid @enderror"
                                   id="alamat"
                                   name="alamat"
                                   value="{{ $nilaiLembaga('alamat') }}"
                                   placeholder="Jalan, nomor, RT/RW"
                                   maxlength="255"
                                   autocomplete="street-address"
                                   data-field-lembaga
                                   @disabled($lembagaTerkunci)
                                   required>
                            @error('alamat')
                                <div class="form-error">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="form-field">
                            <label for="kecamatan" class="form-label">
                                Kecamatan <span class="required-mark" aria-hidden="true">*</span>
                            </label>
                            <select class="form-select @error('kecamatan') is-invalid @enderror"
                                    id="kecamatan"
                                    name="kecamatan"
                                    required
                                    aria-describedby="kecamatan_help"
                                    data-field-lembaga
                                    data-desa-url-template="{{ route('wilayah.desa', ['kode' => '__KODE__']) }}"
                                    @disabled($lembagaTerkunci)>
                                <option value="">Pilih kecamatan&hellip;</option>
                                @foreach ($kecamatan as $item)
                                    <option value="{{ $item['nama'] }}"
                                            data-kode="{{ $item['kode'] }}"
                                            @selected($nilaiLembaga('kecamatan') === $item['nama'])>
                                        {{ $item['nama'] }}
                                    </option>
                                @endforeach
                            </select>
                            <p class="form-help" id="kecamatan_help">Daftar kecamatan Kabupaten Kediri dimuat dari API wilayah.</p>
                            @error('kecamatan')
                                <div class="form-error">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="form-field">
                            <label for="desa" class="form-label">
                                Desa <span class="field-badge">Opsional</span>
                            </label>
                            <div class="desa-combobox" data-desa-combobox>
                                <input type="text"
                                       class="form-control desa-combobox-input @error('desa') is-invalid @enderror"
                                       id="desa"
                                       name="desa"
                                       value="{{ $nilaiLembaga('desa') }}"
                                       placeholder="Pilih atau ketik nama desa"
                                       maxlength="100"
                                       autocomplete="off"
                                       role="combobox"
                                       aria-autocomplete="list"
                                       aria-haspopup="listbox"
                                       aria-expanded="false"
                                       aria-controls="daftar-desa"
                                       data-field-lembaga
                                       @disabled($lembagaTerkunci)
                                       aria-describedby="desa_help">
                                <button type="button"
                                        class="desa-combobox-toggle"
                                        id="desa_toggle"
                                        aria-label="Tampilkan daftar desa"
                                        aria-controls="daftar-desa"
                                        aria-expanded="false"
                                        tabindex="-1"
                                        @disabled($lembagaTerkunci)>
                                    <i class="bi bi-chevron-down" aria-hidden="true"></i>
                                </button>
                                <ul class="desa-combobox-list"
                                    id="daftar-desa"
                                    role="listbox"
                                    aria-label="Daftar desa"
                                    hidden></ul>
                            </div>
                            <p class="form-help" id="desa_help">Boleh dikosongkan atau isi tanda &ldquo;-&rdquo;. Pilih dari daftar atau ketik sendiri jika desa tidak ditemukan.</p>
                            <p class="form-warning" id="desa_status" role="status" hidden></p>
                            @error('desa')
                                <div class="form-error">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="form-field is-wide">
                            <label for="nomor_rekening_bank_jatim" class="form-label">
                                Nomor Rekening Bank Jatim <span class="field-badge">Opsional</span>
                            </label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="bi bi-credit-card" aria-hidden="true"></i></span>
                                <input type="text"
                                       class="form-control @error('nomor_rekening_bank_jatim') is-invalid @enderror"
                                       id="nomor_rekening_bank_jatim"
                                       name="nomor_rekening_bank_jatim"
                                       value="{{ $nilaiLembaga('nomor_rekening_bank_jatim') }}"
                                       placeholder="Nomor rekening Bank Jatim"
                                       maxlength="50"
                                       inputmode="numeric"
                                       autocomplete="off"
                                       data-field-lembaga
                                       @disabled($lembagaTerkunci)
                                       aria-describedby="rekening_help">
                            </div>
                            <p class="form-help" id="rekening_help">Nomor rekening milik lembaga. Boleh dikosongkan jika belum tersedia.</p>
                            @error('nomor_rekening_bank_jatim')
                                <div class="form-error">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>
                </section>

                <section class="form-card" aria-labelledby="identitas-title">
                    <header class="form-card-head">
                        <span class="form-step" aria-hidden="true">2</span>
                        <div>
                            <h2 id="identitas-title">Identitas Proposal</h2>
                            <p>Nomor, tanggal, dan dasar rekomendasi proposal.</p>
                        </div>
                        <span class="form-card-icon" aria-hidden="true"><i class="bi bi-file-earmark-text"></i></span>
                    </header>

                    <div class="form-grid">
                        <div class="form-field">
                            <label for="nomor_proposal" class="form-label">
                                Nomor Proposal <span class="required-mark" aria-hidden="true">*</span>
                            </label>
                            <input type="text"
                                   class="form-control @error('nomor_proposal') is-invalid @enderror"
                                   id="nomor_proposal"
                                   name="nomor_proposal"
                                   value="{{ old('nomor_proposal') }}"
                                   placeholder="Contoh: PRP-013/KESRA/2026"
                                   maxlength="100"
                                   autocomplete="off"
                                   required>
                            @error('nomor_proposal')
                                <div class="form-error">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="form-field">
                            <label for="tanggal_proposal" class="form-label">
                                Tanggal Proposal <span class="required-mark" aria-hidden="true">*</span>
                            </label>
                            <input type="date"
                                   class="form-control @error('tanggal_proposal') is-invalid @enderror"
                                   id="tanggal_proposal"
                                   name="tanggal_proposal"
                                   value="{{ old('tanggal_proposal', $tanggalHariIni) }}"
                                   required>
                            @error('tanggal_proposal')
                                <div class="form-error">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="form-field">
                            <label for="tanggal_masuk" class="form-label">
                                Tanggal Masuk <span class="required-mark" aria-hidden="true">*</span>
                            </label>
                            <input type="date"
                                   class="form-control @error('tanggal_masuk') is-invalid @enderror"
                                   id="tanggal_masuk"
                                   name="tanggal_masuk"
                                   value="{{ old('tanggal_masuk', $tanggalHariIni) }}"
                                   required>
                            @error('tanggal_masuk')
                                <div class="form-error">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="form-field is-wide">
                            <label for="rekomendasi" class="form-label">
                                Rekomendasi <span class="field-badge">Opsional</span>
                            </label>
                            <input type="text"
                                   class="form-control @error('rekomendasi') is-invalid @enderror"
                                   id="rekomendasi"
                                   name="rekomendasi"
                                   value="{{ old('rekomendasi') }}"
                                   placeholder="Nama orang pemberi rekomendasi"
                                   maxlength="150"
                                   autocomplete="off">
                            <p class="form-help">Nama pejabat atau tokoh yang memberikan rekomendasi. Boleh dikosongkan.</p>
                            @error('rekomendasi')
                                <div class="form-error">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>
                </section>

                <section class="form-card" aria-labelledby="permohonan-title">
                    <header class="form-card-head">
                        <span class="form-step" aria-hidden="true">3</span>
                        <div>
                            <h2 id="permohonan-title">Permohonan Hibah</h2>
                            <p>Nilai usulan, tujuan penggunaan, dan data pengiriman.</p>
                        </div>
                        <span class="form-card-icon" aria-hidden="true"><i class="bi bi-cash-coin"></i></span>
                    </header>

                    <div class="form-grid">
                        <div class="form-field">
                            <label for="nilai_rab" class="form-label">
                                Nilai RAB <span class="required-mark" aria-hidden="true">*</span>
                            </label>
                            <div class="input-group">
                                <span class="input-group-text">Rp</span>
                                <input type="text"
                                       class="form-control @error('nilai_rab') is-invalid @enderror"
                                       id="nilai_rab"
                                       name="nilai_rab"
                                       value="{{ $nilaiRabTampil }}"
                                       placeholder="0"
                                       inputmode="numeric"
                                       autocomplete="off"
                                       required
                                       data-format-rupiah>
                            </div>
                            <p class="form-help">Masukkan nominal dalam rupiah, tanpa tulisan &ldquo;Rp&rdquo;.</p>
                            @error('nilai_rab')
                                <div class="form-error">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="form-field">
                            <label for="peruntukan" class="form-label">
                                Peruntukan <span class="required-mark" aria-hidden="true">*</span>
                            </label>
                            <input type="text"
                                   class="form-control @error('peruntukan') is-invalid @enderror"
                                   id="peruntukan"
                                   name="peruntukan"
                                   value="{{ old('peruntukan') }}"
                                   placeholder="Contoh: Renovasi ruang utama dan tempat wudu"
                                   maxlength="255"
                                   autocomplete="off"
                                   required>
                            @error('peruntukan')
                                <div class="form-error">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="form-field">
                            <label for="pengirim" class="form-label">
                                Pengirim <span class="field-badge">Opsional</span>
                            </label>
                            <input type="text"
                                   class="form-control @error('pengirim') is-invalid @enderror"
                                   id="pengirim"
                                   name="pengirim"
                                   value="{{ old('pengirim') }}"
                                   placeholder="Nama pengirim proposal"
                                   maxlength="150"
                                   autocomplete="off">
                            @error('pengirim')
                                <div class="form-error">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="form-field">
                            <label for="penerima" class="form-label">
                                Penerima <span class="field-badge">Opsional</span>
                            </label>
                            <input type="text"
                                   class="form-control @error('penerima') is-invalid @enderror"
                                   id="penerima"
                                   name="penerima"
                                   value="{{ old('penerima') }}"
                                   placeholder="Nama penerima proposal"
                                   maxlength="150"
                                   autocomplete="off">
                            @error('penerima')
                                <div class="form-error">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>
                </section>

                <div class="form-actions">
                    <p class="form-actions-note">
                        <i class="bi bi-shield-check" aria-hidden="true"></i>
                        Pastikan seluruh data sudah benar sebelum disimpan.
                    </p>
                    <div class="form-actions-buttons">
                        <a class="btn-form-secondary" href="{{ route('proposal.index') }}">Batal</a>
                        <button class="btn-form-primary" type="submit" id="simpanProposal">
                            <i class="bi bi-check2-circle" aria-hidden="true"></i>
                            <span class="btn-label">Simpan Proposal</span>
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        (function () {
            const form = document.getElementById('formProposal');
            const tombolSimpan = document.getElementById('simpanProposal');
            const kecamatan = document.getElementById('kecamatan');
            const desa = document.getElementById('desa');
            const daftarDesa = document.getElementById('daftar-desa');
            const statusDesa = document.getElementById('desa_status');
            const tombolDesa = document.getElementById('desa_toggle');
            const wadahDesa = desa ? desa.closest('[data-desa-combobox]') : null;
            const nomorSkt = document.getElementById('nomor_skt_ijop');
            const statusSkt = document.getElementById('nomor_skt_ijop_status');
            const nilaiRab = document.querySelector('[data-format-rupiah]');
            const fieldLembaga = Array.from(document.querySelectorAll('[data-field-lembaga]'));
            let terkunci = @json($lembagaTerkunci);
            let aturNonaktifDesa = null;

            function tampilkanPeringatan(element, pesan) {
                if (!element) {
                    return;
                }

                element.textContent = pesan;
                element.hidden = pesan === '';
            }

            function formatRupiah() {
                if (!nilaiRab) {
                    return;
                }

                const angka = nilaiRab.value.replace(/\D/g, '');
                nilaiRab.value = angka === ''
                    ? ''
                    : new Intl.NumberFormat('id-ID').format(Number(angka));
            }

            if (nilaiRab) {
                nilaiRab.addEventListener('input', formatRupiah);
                formatRupiah();
            }

            if (kecamatan && desa && daftarDesa && wadahDesa) {
                const template = kecamatan.dataset.desaUrlTemplate || '';
                let opsiDesa = [];
                let opsiTampil = [];
                let indeksAktif = -1;
                let panelTerbuka = false;
                let filterPanel = '';
                let sedangMemuatDesa = false;
                let permintaanDesa = 0;

                const normalisasi = function (teks) {
                    return String(teks || '').toLowerCase().trim();
                };

                const tutupPanel = function () {
                    panelTerbuka = false;
                    indeksAktif = -1;
                    filterPanel = '';
                    daftarDesa.hidden = true;
                    daftarDesa.innerHTML = '';
                    opsiTampil = [];
                    wadahDesa.classList.remove('is-terbuka');
                    desa.setAttribute('aria-expanded', 'false');
                    desa.removeAttribute('aria-activedescendant');

                    if (tombolDesa) {
                        tombolDesa.setAttribute('aria-expanded', 'false');
                    }
                };

                const tambahPesan = function (pesan) {
                    const item = document.createElement('li');
                    item.className = 'desa-combobox-empty';
                    item.setAttribute('role', 'presentation');
                    item.textContent = pesan;
                    daftarDesa.appendChild(item);
                };

                const tandaiAktif = function (indeks) {
                    indeksAktif = indeks;

                    opsiTampil.forEach(function (opsi, i) {
                        const aktif = i === indeks;
                        opsi.elemen.classList.toggle('is-aktif', aktif);
                        opsi.elemen.setAttribute('aria-selected', aktif ? 'true' : 'false');
                    });

                    if (indeks >= 0 && opsiTampil[indeks]) {
                        const elemen = opsiTampil[indeks].elemen;
                        desa.setAttribute('aria-activedescendant', elemen.id);
                        elemen.scrollIntoView({ block: 'nearest' });
                    } else {
                        desa.removeAttribute('aria-activedescendant');
                    }
                };

                const pilihOpsi = function (nilai) {
                    desa.value = nilai;
                    tutupPanel();
                    desa.focus();
                };

                const renderOpsi = function (kataKunci, sorotPertama) {
                    const kunci = normalisasi(kataKunci);
                    const cocok = kunci === ''
                        ? opsiDesa.slice()
                        : opsiDesa.filter(function (nama) {
                            return normalisasi(nama).indexOf(kunci) !== -1;
                        });

                    daftarDesa.innerHTML = '';
                    opsiTampil = [];
                    indeksAktif = -1;
                    desa.removeAttribute('aria-activedescendant');

                    if (opsiDesa.length === 0) {
                        tambahPesan(
                            sedangMemuatDesa
                                ? 'Memuat daftar desa…'
                                : 'Daftar desa belum tersedia. Anda tetap dapat mengetik nama desa.'
                        );
                        return;
                    }

                    if (cocok.length === 0) {
                        tambahPesan('Desa tidak ditemukan. Anda tetap dapat memakai nama yang diketik.');
                        return;
                    }

                    cocok.forEach(function (nama, indeks) {
                        const item = document.createElement('li');
                        item.className = 'desa-combobox-option';
                        item.id = 'daftar-desa-opsi-' + indeks;
                        item.setAttribute('role', 'option');
                        item.setAttribute('aria-selected', 'false');
                        item.dataset.nilai = nama;
                        item.textContent = nama;
                        item.addEventListener('mousedown', function (event) {
                            event.preventDefault();
                        });
                        item.addEventListener('click', function () {
                            pilihOpsi(nama);
                        });
                        daftarDesa.appendChild(item);
                        opsiTampil.push({ elemen: item, nilai: nama });
                    });

                    const nilaiSekarang = normalisasi(desa.value);
                    const indeksCocok = opsiTampil.findIndex(function (opsi) {
                        return normalisasi(opsi.nilai) === nilaiSekarang;
                    });

                    if (indeksCocok !== -1) {
                        tandaiAktif(indeksCocok);
                    } else if (sorotPertama) {
                        tandaiAktif(0);
                    }
                };

                const bukaPanel = function (kataKunci, sorotPertama) {
                    if (desa.disabled) {
                        return;
                    }

                    panelTerbuka = true;
                    filterPanel = kataKunci;
                    wadahDesa.classList.add('is-terbuka');
                    daftarDesa.hidden = false;
                    desa.setAttribute('aria-expanded', 'true');

                    if (tombolDesa) {
                        tombolDesa.setAttribute('aria-expanded', 'true');
                    }

                    renderOpsi(kataKunci, sorotPertama);
                };

                const segarkanPanel = function () {
                    if (panelTerbuka) {
                        renderOpsi(filterPanel, false);
                    }
                };

                aturNonaktifDesa = function (nonaktif) {
                    if (tombolDesa) {
                        tombolDesa.disabled = nonaktif;
                    }

                    if (nonaktif) {
                        tutupPanel();
                    }
                };

                desa.addEventListener('focus', function () {
                    if (!panelTerbuka) {
                        bukaPanel('', false);
                    }
                });

                desa.addEventListener('click', function () {
                    if (!panelTerbuka) {
                        bukaPanel('', false);
                    }
                });

                desa.addEventListener('input', function () {
                    bukaPanel(desa.value, true);
                });

                desa.addEventListener('keydown', function (event) {
                    if (desa.disabled) {
                        return;
                    }

                    if (event.key === 'ArrowDown') {
                        event.preventDefault();

                        if (!panelTerbuka) {
                            bukaPanel('', false);
                        }

                        if (opsiTampil.length > 0) {
                            tandaiAktif(indeksAktif < 0 ? 0 : (indeksAktif + 1) % opsiTampil.length);
                        }

                        return;
                    }

                    if (event.key === 'ArrowUp') {
                        event.preventDefault();

                        if (!panelTerbuka) {
                            bukaPanel('', false);
                        }

                        if (opsiTampil.length > 0) {
                            tandaiAktif(indeksAktif <= 0 ? opsiTampil.length - 1 : indeksAktif - 1);
                        }

                        return;
                    }

                    if (event.key === 'Enter' && panelTerbuka) {
                        event.preventDefault();

                        if (indeksAktif >= 0 && opsiTampil[indeksAktif]) {
                            pilihOpsi(opsiTampil[indeksAktif].nilai);
                        } else {
                            tutupPanel();
                        }

                        return;
                    }

                    if (event.key === 'Escape' && panelTerbuka) {
                        event.preventDefault();
                        tutupPanel();
                        return;
                    }

                    if (event.key === 'Tab' && panelTerbuka) {
                        tutupPanel();
                    }
                });

                if (tombolDesa) {
                    tombolDesa.addEventListener('mousedown', function (event) {
                        event.preventDefault();
                    });

                    tombolDesa.addEventListener('click', function () {
                        if (desa.disabled) {
                            return;
                        }

                        if (panelTerbuka) {
                            tutupPanel();
                        } else {
                            bukaPanel('', false);
                            desa.focus();
                        }
                    });
                }

                document.addEventListener('pointerdown', function (event) {
                    if (panelTerbuka && !wadahDesa.contains(event.target)) {
                        tutupPanel();
                    }
                });

                const muatDesa = function () {
                    const opsi = kecamatan.selectedOptions[0];
                    const kode = opsi ? opsi.dataset.kode : '';
                    const nomorPermintaan = ++permintaanDesa;

                    opsiDesa = [];
                    sedangMemuatDesa = false;
                    tutupPanel();

                    if (!kode || template === '') {
                        tampilkanPeringatan(statusDesa, '');
                        return;
                    }

                    sedangMemuatDesa = true;
                    tampilkanPeringatan(statusDesa, 'Memuat daftar desa…');

                    fetch(template.replace('__KODE__', encodeURIComponent(kode)), {
                        headers: { Accept: 'application/json' },
                        credentials: 'same-origin',
                    })
                        .then(function (response) {
                            if (!response.ok) {
                                throw new Error('Gagal memuat daftar desa.');
                            }

                            return response.json();
                        })
                        .then(function (hasil) {
                            if (nomorPermintaan !== permintaanDesa) {
                                return;
                            }

                            const data = Array.isArray(hasil.data) ? hasil.data : [];

                            opsiDesa = data
                                .map(function (item) {
                                    return item && item.nama ? String(item.nama) : '';
                                })
                                .filter(function (nama) {
                                    return nama !== '';
                                });
                            sedangMemuatDesa = false;
                            segarkanPanel();

                            tampilkanPeringatan(
                                statusDesa,
                                data.length === 0
                                    ? 'Daftar desa tidak tersedia. Anda tetap dapat mengetik nama desa.'
                                    : ''
                            );
                        })
                        .catch(function () {
                            if (nomorPermintaan !== permintaanDesa) {
                                return;
                            }

                            opsiDesa = [];
                            sedangMemuatDesa = false;
                            segarkanPanel();

                            tampilkanPeringatan(
                                statusDesa,
                                'Daftar desa tidak dapat dimuat. Anda tetap dapat mengetik nama desa.'
                            );
                        });
                };

                kecamatan.addEventListener('change', muatDesa);

                if (tombolDesa) {
                    tombolDesa.disabled = desa.disabled;
                }

                if (kecamatan.value !== '') {
                    muatDesa();
                }
            }

            if (nomorSkt && statusSkt) {
                const cekUrl = nomorSkt.dataset.cekUrl || '';
                let timer = null;

                const aturKunci = function (baru) {
                    terkunci = baru;

                    fieldLembaga.forEach(function (field) {
                        field.disabled = baru;
                    });

                    if (aturNonaktifDesa) {
                        aturNonaktifDesa(baru);
                    }
                };

                const isiLembaga = function (data) {
                    fieldLembaga.forEach(function (field) {
                        const nama = field.getAttribute('name');
                        const nilai = data && data[nama] !== null && data[nama] !== undefined
                            ? String(data[nama])
                            : '';
                        field.value = nilai;
                    });

                    if (kecamatan) {
                        kecamatan.dispatchEvent(new Event('change'));
                    }
                };

                const kosongkanLembaga = function () {
                    fieldLembaga.forEach(function (field) {
                        field.value = '';
                    });

                    if (kecamatan) {
                        kecamatan.dispatchEvent(new Event('change'));
                    }
                };

                const cekNomor = function () {
                    const nomor = nomorSkt.value.trim();

                    if (nomor === '' || cekUrl === '') {
                        tampilkanPeringatan(statusSkt, '');

                        if (terkunci) {
                            aturKunci(false);
                            kosongkanLembaga();
                        }

                        return;
                    }

                    fetch(cekUrl + '?nomor_skt_ijop=' + encodeURIComponent(nomor), {
                        headers: { Accept: 'application/json' },
                        credentials: 'same-origin',
                    })
                        .then(function (response) {
                            if (!response.ok) {
                                throw new Error('Gagal memeriksa nomor.');
                            }

                            return response.json();
                        })
                        .then(function (hasil) {
                            if (hasil.terdaftar && hasil.lembaga) {
                                isiLembaga(hasil.lembaga);
                                aturKunci(true);
                                tampilkanPeringatan(
                                    statusSkt,
                                    "Lembaga sudah terdaftar dengan '" + hasil.nama_lembaga + "'. Data lembaga dikunci; lengkapi data proposal di bawah."
                                );
                            } else {
                                if (terkunci) {
                                    aturKunci(false);
                                    kosongkanLembaga();
                                } else {
                                    aturKunci(false);
                                }

                                tampilkanPeringatan(
                                    statusSkt,
                                    'Nomor SKT/IJOP belum terdaftar. Lengkapi identitas lembaga untuk mendaftarkannya sekaligus.'
                                );
                            }
                        })
                        .catch(function () {
                            tampilkanPeringatan(statusSkt, '');
                        });
                };

                nomorSkt.addEventListener('input', function () {
                    tampilkanPeringatan(statusSkt, '');
                    window.clearTimeout(timer);
                    timer = window.setTimeout(cekNomor, 650);
                });

                nomorSkt.addEventListener('blur', cekNomor);
            }

            if (form && tombolSimpan) {
                form.addEventListener('submit', function () {
                    tombolSimpan.disabled = true;
                    const label = tombolSimpan.querySelector('.btn-label');

                    if (label) {
                        label.textContent = 'Menyimpan…';
                    }
                });
            }
        })();
        (function () {
            const modal = document.getElementById('importModal');
            if (!modal) {
                return;
            }

            const dialog = modal.querySelector('.import-dialog');
            const tombolBuka = document.getElementById('bukaImportMassal');
            const formImport = document.getElementById('formImportProposal');
            const tombolImpor = document.getElementById('tombolImporProposal');
            const inputFile = document.getElementById('import_file');
            const namaFile = document.getElementById('importFileName');
            let fokusSebelumnya = null;

            const buka = function () {
                fokusSebelumnya = document.activeElement;
                modal.hidden = false;
                document.body.classList.add('import-terbuka');

                if (dialog) {
                    dialog.focus();
                }
            };

            const tutup = function () {
                modal.hidden = true;
                document.body.classList.remove('import-terbuka');

                if (fokusSebelumnya && typeof fokusSebelumnya.focus === 'function') {
                    fokusSebelumnya.focus();
                }
            };

            if (tombolBuka) {
                tombolBuka.addEventListener('click', buka);
            }

            modal.querySelectorAll('[data-tutup-import]').forEach(function (tombol) {
                tombol.addEventListener('click', tutup);
            });

            document.addEventListener('keydown', function (event) {
                if (event.key === 'Escape' && !modal.hidden) {
                    tutup();
                }
            });

            if (inputFile) {
                inputFile.addEventListener('change', function () {
                    const berkas = inputFile.files && inputFile.files[0];

                    if (namaFile) {
                        namaFile.textContent = berkas
                            ? berkas.name
                            : 'Pilih berkas .xlsx atau .csv';
                    }
                });
            }

            if (formImport && tombolImpor) {
                formImport.addEventListener('submit', function () {
                    tombolImpor.disabled = true;
                    const label = tombolImpor.querySelector('.btn-label');

                    if (label) {
                        label.textContent = 'Mengimpor…';
                    }
                });
            }
        })();
    </script>
@endpush
