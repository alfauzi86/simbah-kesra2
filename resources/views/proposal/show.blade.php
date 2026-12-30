@extends('layouts.app')

@section('title', 'Detail Proposal')

@push('styles')
    <link href="{{ asset('css/proposal.css') }}" rel="stylesheet">
@endpush

@section('content')
    @php
        $rupiah = fn (int $nominal): string => 'Rp '.number_format($nominal, 0, ',', '.');

        $statusClass = fn (string $status): string => \App\Models\Proposal::kelasProgres($status);

        $tanggalPanjang = fn ($tanggal): string => blank($tanggal)
            ? '—'
            : \Illuminate\Support\Carbon::parse($tanggal)
                ->locale('id')
                ->translatedFormat('d F Y');

        $nilaiAtauStrip = fn ($nilai): string => filled($nilai) ? (string) $nilai : '—';

        $tahapProgres = array_keys(\App\Models\Proposal::PROGRES);
        $indeksTahapSurvey = array_search('Survey Lokasi', $tahapProgres, true);
        $pilihanTahunDiusulkan = \App\Models\Proposal::pilihanTahunDiusulkan();
        $status = $proposal['progres'];
        $isAdmin = auth()->user()->isAdmin();
        $indeksStatus = array_search($status, $tahapProgres, true);
        $progresLewatSurvey = $indeksStatus !== false
            && $indeksTahapSurvey !== false
            && $indeksStatus > $indeksTahapSurvey;
        $statusClassValue = $statusClass($status);
        $surveyDitolak = $proposal->surveyLokasiDitolak();
        $labelTindakLanjutSurvey = $proposal->labelTindakLanjutSurvey();
        $nilaiRealisasiEfektif = $proposal->nilaiRealisasiEfektif();
        $nilaiRealisasiMengikutiRab = $proposal->nilai_realisasi === null;
        $tahapSudahDiusulkan = \App\Models\Proposal::memerlukanNilaiRealisasi($status);
        $nilaiModalLama = preg_replace('/\D+/', '', (string) old('nilai_realisasi', ''));
        $nilaiModalTampil = $nilaiModalLama === '' ? '' : number_format((int) $nilaiModalLama, 0, ',', '.');
        $riwayatProgres = $proposal->riwayatProgres;
        $riwayatTerbaruTahap = $riwayatProgres->groupBy('tahap')->map->first();

        $nomorRekening = $proposal['nomor_rekening_bank_jatim'];
        $rekeningTampil = $nomorRekening
            ? 'Bank Jatim '.trim(chunk_split(preg_replace('/\D/', '', $nomorRekening), 4, ' '))
            : null;
        $nikKetua = $proposal['nik_ketua'];
    @endphp

    <div class="page-shell">
        <div class="page-container">
            <nav class="detail-breadcrumb" aria-label="Breadcrumb">
                <ol class="breadcrumb">
                    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Dasbor</a></li>
                    <li class="breadcrumb-item"><a href="{{ route('proposal.index') }}">Data Proposal</a></li>
                    <li class="breadcrumb-item active" aria-current="page">Detail Proposal</li>
                </ol>
            </nav>

            <div class="detail-topbar">
                <a class="back-link" href="{{ route('proposal.index') }}">
                    <i class="bi bi-arrow-left" aria-hidden="true"></i>
                    Kembali ke Data Proposal
                </a>
                <span class="proposal-chip">
                    <i class="bi bi-calendar3" aria-hidden="true"></i>
                    Data per {{ $tanggal }}
                </span>
            </div>

            @if (session('status'))
                <div class="proposal-flash" role="status">
                    <i class="bi bi-check-circle-fill" aria-hidden="true"></i>
                    <span>{{ session('status') }}</span>
                </div>
            @endif

            <section class="detail-hero" aria-labelledby="detail-title">
                <div class="detail-hero-copy">
                    <p class="detail-eyebrow">Proposal Hibah</p>
                    <h1 id="detail-title">{{ $proposal['nama_lembaga'] }}</h1>
                    <div class="detail-hero-meta">
                        <span class="detail-meta-item">
                            <i class="bi bi-building" aria-hidden="true"></i>
                            {{ $proposal['jenis'] }}
                        </span>
                        <span class="detail-meta-item">
                            <i class="bi bi-hash" aria-hidden="true"></i>
                            {{ $nilaiAtauStrip($proposal['nomor_proposal']) }}
                        </span>
                    </div>
                </div>
                <div class="detail-hero-status">
                    <span class="detail-status-label">Progres proposal</span>
                    <span class="status-badge {{ $statusClassValue }}">{{ $status }}</span>
                    <span class="detail-hero-percent">{{ $proposal['persen'] }}%</span>
                </div>
            </section>

            <div class="detail-grid">
                <div class="detail-col-main">
                    <section class="detail-card" aria-labelledby="identitas-title">
                        <header class="detail-card-head">
                            <span class="detail-card-icon" aria-hidden="true">
                                <i class="bi bi-file-earmark-text"></i>
                            </span>
                            <div>
                                <h2 id="identitas-title">Identitas Proposal</h2>
                                <p>Nomor, tanggal, dan dasar rekomendasi proposal.</p>
                            </div>
                        </header>

                        <dl class="detail-fields">
                            <div class="detail-field">
                                <dt><i class="bi bi-hash" aria-hidden="true"></i> Nomor Proposal</dt>
                                <dd class="doc-number">{{ $nilaiAtauStrip($proposal['nomor_proposal']) }}</dd>
                            </div>
                            <div class="detail-field">
                                <dt><i class="bi bi-calendar-event" aria-hidden="true"></i> Tanggal Proposal</dt>
                                <dd>{{ $tanggalPanjang($proposal['tanggal_proposal']) }}</dd>
                            </div>
                            <div class="detail-field">
                                <dt><i class="bi bi-box-arrow-in-right" aria-hidden="true"></i> Tanggal Masuk</dt>
                                <dd>{{ $tanggalPanjang($proposal['tanggal_masuk']) }}</dd>
                            </div>
                            <div class="detail-field is-wide">
                                <dt><i class="bi bi-person-check" aria-hidden="true"></i> Rekomendasi dari</dt>
                                <dd>{{ $nilaiAtauStrip($proposal['rekomendasi']) }}</dd>
                            </div>
                        </dl>
                    </section>

                    <section class="detail-card" aria-labelledby="lembaga-title">
                        <header class="detail-card-head">
                            <span class="detail-card-icon" aria-hidden="true">
                                <i class="bi bi-buildings"></i>
                            </span>
                            <div>
                                <h2 id="lembaga-title">Lembaga &amp; Kontak</h2>
                                <p>Identitas lembaga pemilik SKT/IJOP beserta pengurus dan alamatnya.</p>
                            </div>
                        </header>

                        <dl class="detail-fields">
                            <div class="detail-field is-wide">
                                <dt><i class="bi bi-patch-check" aria-hidden="true"></i> Nomor SKT/IJOP</dt>
                                <dd class="doc-number">{{ $proposal['nomor_skt_ijop'] }}</dd>
                            </div>
                            <div class="detail-field is-wide">
                                <dt><i class="bi bi-building" aria-hidden="true"></i> Jenis Lembaga</dt>
                                <dd>{{ $proposal['jenis'] }}</dd>
                            </div>
                            <div class="detail-field">
                                <dt><i class="bi bi-person-badge" aria-hidden="true"></i> Ketua Lembaga</dt>
                                <dd>{{ $proposal['ketua'] }}</dd>
                            </div>
                            <div class="detail-field">
                                <dt><i class="bi bi-person-vcard" aria-hidden="true"></i> NIK Ketua Lembaga</dt>
                                <dd class="detail-field-with-action">
                                    <span class="doc-number">{{ filled($nikKetua) ? $nikKetua : 'Belum diisi' }}</span>
                                    @if ($isAdmin)
                                        <button type="button" class="detail-action-button"
                                                aria-haspopup="dialog"
                                                aria-controls="nikModal"
                                                data-buka-nik>
                                            {{ filled($nikKetua) ? 'Ubah NIK' : 'Tambah NIK' }}
                                        </button>
                                    @endif
                                </dd>
                            </div>
                            <div class="detail-field">
                                <dt><i class="bi bi-telephone" aria-hidden="true"></i> Nomor HP</dt>
                                <dd>{{ $proposal['nomor_hp'] ?: '—' }}</dd>
                            </div>
                            <div class="detail-field is-wide">
                                <dt><i class="bi bi-geo-alt" aria-hidden="true"></i> Alamat</dt>
                                <dd>{{ $proposal['alamat'] }}</dd>
                            </div>
                            <div class="detail-field">
                                <dt><i class="bi bi-houses" aria-hidden="true"></i> Desa</dt>
                                <dd>{{ $nilaiAtauStrip($proposal['desa']) }}</dd>
                            </div>
                            <div class="detail-field">
                                <dt><i class="bi bi-map" aria-hidden="true"></i> Kecamatan</dt>
                                <dd>{{ $proposal['kecamatan'] }}</dd>
                            </div>
                            <div class="detail-field is-wide">
                                <dt><i class="bi bi-credit-card" aria-hidden="true"></i> Nomor Rekening Bank Jatim</dt>
                                <dd class="doc-number">{{ $rekeningTampil ?: 'Belum diisi' }}</dd>
                            </div>
                        </dl>
                    </section>
                </div>

                <aside class="detail-col-side">
                    <section class="detail-card detail-summary" aria-labelledby="ringkasan-title">
                        <header class="detail-card-head">
                            <span class="detail-card-icon" aria-hidden="true">
                                <i class="bi bi-cash-coin"></i>
                            </span>
                            <div>
                                <h2 id="ringkasan-title">Ringkasan Permohonan</h2>
                                <p>Nilai usulan dan tujuan penggunaan hibah.</p>
                            </div>
                        </header>

                        <div class="detail-amount">
                            <span>Nilai RAB</span>
                            <strong>{{ $rupiah($proposal['nilai_rab']) }}</strong>
                        </div>

                        <div class="detail-amount">
                            <span>Nilai Realisasi @if ($nilaiRealisasiMengikutiRab)<em class="detail-amount-note">Mengikuti RAB</em>@endif</span>
                            <strong>{{ $rupiah($nilaiRealisasiEfektif) }}</strong>
                        </div>

                        <dl class="detail-fields detail-fields-single">
                            <div class="detail-field">
                                <dt><i class="bi bi-bullseye" aria-hidden="true"></i> Peruntukan</dt>
                                <dd>{{ $proposal['peruntukan'] }}</dd>
                            </div>
                            <div class="detail-field">
                                <dt><i class="bi bi-send" aria-hidden="true"></i> Nama Pengirim</dt>
                                <dd>{{ $nilaiAtauStrip($proposal['pengirim']) }}</dd>
                            </div>
                            <div class="detail-field">
                                <dt><i class="bi bi-inbox" aria-hidden="true"></i> Nama Penerima</dt>
                                <dd>{{ $nilaiAtauStrip($proposal['penerima']) }}</dd>
                            </div>
                        </dl>
                    </section>

                    <section class="detail-card" aria-labelledby="progres-title">
                        <header class="detail-card-head">
                            <span class="detail-card-icon" aria-hidden="true">
                                <i class="bi bi-clipboard-check"></i>
                            </span>
                            <div>
                                <h2 id="progres-title">Progres Proposal</h2>
                                <p>Tahapan pemrosesan proposal saat ini. Tekan tombol Pilih pada tahap yang dituju untuk mengubah progres.</p>
                            </div>
                        </header>

                        @error('progres')
                            <p class="detail-progress-error" role="alert">{{ $message }}</p>
                        @enderror

                        @unless ($isAdmin)
                            <p class="detail-progress-info">
                                <i class="bi bi-info-circle" aria-hidden="true"></i>
                                @if ($progresLewatSurvey)
                                    Progres proposal ini sudah melewati tahap Survey Lokasi dan hanya dapat diubah oleh admin.
                                @else
                                    Anda dapat mengubah progres hingga tahap Survey Lokasi.
                                @endif
                            </p>
                        @endunless

                        <div class="detail-progress-head">
                            <div class="detail-progress-badges">
                                <span class="status-badge {{ $statusClassValue }}">{{ $status }}</span>
                                @if ($surveyDitolak)
                                    <span class="status-badge is-danger">Ditolak</span>
                                @endif
                            </div>
                            <span class="progress-value">{{ $proposal['persen'] }}%</span>
                        </div>

                        <div class="progress-track detail-progress-track" role="progressbar"
                             aria-label="Progres proposal {{ $proposal['nama_lembaga'] }}"
                             aria-valuenow="{{ $proposal['persen'] }}"
                             aria-valuemin="0" aria-valuemax="100">
                            <span class="progress-fill {{ $statusClassValue }}"
                                  style="width: {{ $proposal['persen'] }}%"></span>
                        </div>

                        @if ($surveyDitolak)
                            <div class="detail-progress-lock" id="progressLockNote" role="alert">
                                <i class="bi bi-lock-fill" aria-hidden="true"></i>
                                <div>
                                    <strong>Progres tidak dapat dilanjutkan</strong>
                                    <p>Survey lokasi ditolak: {{ $proposal->alasan_survey_ditolak }}</p>
                                </div>
                            </div>
                        @endif

                        <ol class="progress-steps">
                            @foreach ($tahapProgres as $tahap)
                                @php
                                    $indeksTahap = array_search($tahap, $tahapProgres, true);
                                    $setelahSurvey = $indeksTahapSurvey !== false
                                        && $indeksTahap !== false
                                        && $indeksTahap > $indeksTahapSurvey;
                                    $terkunci = $surveyDitolak && $setelahSurvey;
                                    $khususAdmin = ! $isAdmin && ($setelahSurvey || $progresLewatSurvey);
                                    $selesai = $proposal['persen'] >= \App\Models\Proposal::PROGRES[$tahap];
                                    $aktif = $tahap === $status;
                                    $pembuatTahap = ($selesai || $aktif)
                                        ? $riwayatTerbaruTahap->get($tahap)?->nama_pengguna
                                        : null;
                                    $tanggalTahap = $proposal->tanggalProgres($tahap);
                                    $nomorTahap = $proposal->nomorProgres($tahap);
                                    $tindakLanjutTahap = $tahap === 'Survey Lokasi'
                                        ? $labelTindakLanjutSurvey
                                        : null;
                                    $tahunDiusulkanTahap = $tahap === 'Diusulkan'
                                        ? $proposal->tahun_diusulkan
                                        : null;
                                @endphp
                                <li class="progress-step {{ $selesai ? 'is-done' : '' }} {{ $aktif ? 'is-current' : '' }}"
                                    @if ($aktif) aria-current="step" @endif>
                                    <span class="progress-step-main">
                                        <span class="progress-step-dot" aria-hidden="true">
                                            <i class="bi {{ $aktif || $selesai ? 'bi-check-lg' : 'bi-circle-fill' }}"></i>
                                        </span>
                                        <span class="progress-step-copy">
                                            <span class="progress-step-label">{{ $tahap }}</span>
                                            @if ($tanggalTahap || $nomorTahap || $tindakLanjutTahap || $tahunDiusulkanTahap || ($tahap === 'Diusulkan' && $tahapSudahDiusulkan) || $pembuatTahap)
                                                <span class="progress-step-meta">
                                                    @if ($tanggalTahap)
                                                        <span class="progress-step-date">
                                                            <i class="bi bi-calendar-event" aria-hidden="true"></i>
                                                            {{ $tanggalPanjang($tanggalTahap) }}
                                                        </span>
                                                    @endif
                                                    @if ($pembuatTahap)
                                                        <span class="progress-step-pengguna">
                                                            <i class="bi bi-person" aria-hidden="true"></i>
                                                            Oleh: {{ $pembuatTahap }}
                                                        </span>
                                                    @endif
                                                    @if ($nomorTahap)
                                                        <span class="progress-step-nomor">No. {{ $tahap }}: {{ $nomorTahap }}</span>
                                                    @endif
                                                    @if ($tindakLanjutTahap)
                                                        <span class="progress-step-tindak-lanjut {{ $surveyDitolak ? 'is-ditolak' : '' }}">
                                                            Tindak Lanjut: {{ $tindakLanjutTahap }}
                                                        </span>
                                                    @endif
                                                    @if ($tahunDiusulkanTahap)
                                                        <span class="progress-step-tahun">Tahun Penempatan: {{ $tahunDiusulkanTahap }}</span>
                                                    @endif
                                                    @if ($tahap === 'Diusulkan' && $tahapSudahDiusulkan)
                                                        <span class="progress-step-nilai">Nilai Hibah: {{ $rupiah($nilaiRealisasiEfektif) }}</span>
                                                    @endif
                                                </span>
                                            @endif
                                        </span>
                                    </span>
                                    @if ($aktif && $tahap === 'Survey Lokasi' && ! $khususAdmin)
                                        <button type="button" class="progress-step-action"
                                                aria-label="Ubah tindak lanjut survey lokasi"
                                                data-pilih-progres
                                                data-progres="{{ $tahap }}"
                                                data-tanggal="{{ $tanggalTahap?->format('Y-m-d') ?? now()->toDateString() }}"
                                                data-nomor=""
                                                data-nilai="{{ $nilaiRealisasiEfektif }}"
                                                data-tindak-lanjut="{{ $proposal->tindak_lanjut_survey ?? '' }}"
                                                data-alasan="{{ $proposal->alasan_survey_ditolak ?? '' }}"
                                                data-tahun-diusulkan="">
                                            Ubah Tindak Lanjut
                                        </button>
                                    @elseif ($aktif && $tahap === 'Diusulkan' && ! $khususAdmin)
                                        <button type="button" class="progress-step-action"
                                                aria-label="Ubah tahun penempatan proposal"
                                                data-pilih-progres
                                                data-progres="{{ $tahap }}"
                                                data-tanggal="{{ $tanggalTahap?->format('Y-m-d') ?? now()->toDateString() }}"
                                                data-nomor=""
                                                data-nilai="{{ $nilaiRealisasiEfektif }}"
                                                data-tindak-lanjut=""
                                                data-alasan=""
                                                data-tahun-diusulkan="{{ $proposal->tahun_diusulkan ?? '' }}">
                                            Ubah Tahun
                                        </button>
                                    @elseif (! $aktif)
                                        @if ($terkunci)
                                            <button type="button" class="progress-step-action" disabled
                                                    aria-label="Progres ke tahap {{ $tahap }} terkunci karena survey lokasi ditolak"
                                                    aria-describedby="progressLockNote">
                                                Terkunci
                                            </button>
                                        @elseif ($khususAdmin)
                                            <button type="button" class="progress-step-action" disabled
                                                    aria-label="Progres ke tahap {{ $tahap }} hanya dapat diubah oleh admin">
                                                Khusus admin
                                            </button>
                                        @else
                                            <div class="progress-step-actions">
                                                <button type="button" class="progress-step-action"
                                                        aria-label="Ubah progres ke tahap {{ $tahap }}"
                                                        data-pilih-progres
                                                        data-progres="{{ $tahap }}"
                                                        data-tanggal="{{ $tanggalTahap?->format('Y-m-d') ?? now()->toDateString() }}"
                                                        data-nomor="{{ $nomorTahap ?? '' }}"
                                                        data-nilai="{{ $nilaiRealisasiEfektif }}"
                                                        data-tindak-lanjut=""
                                                        data-alasan=""
                                                        data-tahun-diusulkan="{{ $tahap === 'Diusulkan' ? ($proposal->tahun_diusulkan ?? '') : '' }}">
                                                    Pilih
                                                </button>
                                                @if ($tahap === 'NPHD')
                                                    <button type="button" class="progress-step-action is-primary"
                                                            aria-label="Buat NPHD"
                                                            aria-haspopup="dialog"
                                                            aria-controls="nphdModal"
                                                            data-buat-nphd>
                                                        Buat NPHD
                                                    </button>
                                                @endif
                                            </div>
                                        @endif
                                    @endif
                                </li>
                            @endforeach
                        </ol>

                        <div class="progress-history" aria-labelledby="riwayat-progres-title">
                            <h3 class="progress-history-title" id="riwayat-progres-title">
                                <i class="bi bi-clock-history" aria-hidden="true"></i>
                                Riwayat Progres
                            </h3>

                            @if ($riwayatProgres->isEmpty())
                                <p class="progress-history-empty">Belum ada riwayat progres.</p>
                            @else
                                <ol class="progress-history-list">
                                    @foreach ($riwayatProgres as $riwayat)
                                        <li class="progress-history-item">
                                            <span class="progress-history-icon" aria-hidden="true">
                                                <i class="bi bi-person-check"></i>
                                            </span>
                                            <span class="progress-history-copy">
                                                <span class="progress-history-head">
                                                    <strong>{{ $riwayat->tahap }}</strong>
                                                    <span class="progress-history-date">{{ $tanggalPanjang($riwayat->tanggal) }}</span>
                                                </span>
                                                <span class="progress-history-note">
                                                    Keterangan: {{ $riwayat->tahap_sebelumnya ? 'Diubah dari '.$riwayat->tahap_sebelumnya : 'Dibuat' }} oleh <strong>{{ $riwayat->nama_pengguna }}</strong>
                                                </span>
                                            </span>
                                        </li>
                                    @endforeach
                                </ol>
                            @endif
                        </div>
                    </section>
                </aside>
            </div>

            <p class="proposal-note">
                <i class="bi bi-info-circle" aria-hidden="true"></i>
                <span>Data pada halaman ini tersimpan di database. Gunakan tombol <strong>Kembali ke Data Proposal</strong> untuk melihat daftar proposal lainnya.</span>
            </p>
        </div>
    </div>

    @php($adaGalatProgres = $errors->any())
    <div class="progress-modal" id="progressModal" @if (! $adaGalatProgres) hidden @endif
         data-tahap-bernomor="{{ implode(',', array_keys(\App\Models\Proposal::PROGRES_NOMOR)) }}"
         data-tahap-nilai="{{ implode(',', \App\Models\Proposal::PROGRES_NILAI) }}"
         data-awal-progres="{{ $adaGalatProgres ? old('progres', '') : '' }}"
         data-awal-tanggal="{{ $adaGalatProgres ? old('tanggal', '') : '' }}"
         data-awal-nomor="{{ $adaGalatProgres ? old('nomor', '') : '' }}"
         data-awal-nilai="{{ $adaGalatProgres ? $nilaiModalTampil : '' }}"
         data-awal-tindak-lanjut="{{ $adaGalatProgres ? old('tindak_lanjut_survey', '') : '' }}"
         data-awal-alasan="{{ $adaGalatProgres ? old('alasan_survey_ditolak', '') : '' }}"
         data-awal-tahun-diusulkan="{{ $adaGalatProgres ? old('tahun_diusulkan', '') : '' }}">
        <div class="progress-backdrop" data-tutup-progres></div>
        <div class="progress-dialog" role="dialog" aria-modal="true"
             aria-labelledby="progressModalTitle" aria-describedby="progressModalDeskripsi" tabindex="-1">
            <header class="progress-dialog-head">
                <span class="progress-dialog-icon" aria-hidden="true">
                    <i class="bi bi-clipboard-check"></i>
                </span>
                <div>
                    <h2 id="progressModalTitle">Ubah Progres Proposal</h2>
                    <p id="progressModalDeskripsi">Pilih tanggal tahap dan lengkapi nomor dokumen bila diperlukan.</p>
                </div>
                <button type="button" class="progress-dialog-close" data-tutup-progres aria-label="Tutup dialog">
                    <i class="bi bi-x-lg" aria-hidden="true"></i>
                </button>
            </header>

            <form class="progress-dialog-form" id="formProgres" method="POST"
                  action="{{ route('proposal.progres.update', $proposal) }}">
                @csrf
                @method('PATCH')
                <input type="hidden" name="progres" id="progresTahap" value="{{ old('progres', '') }}">

                @if ($adaGalatProgres)
                    <div class="progress-dialog-errors" role="alert">
                        <i class="bi bi-exclamation-triangle-fill" aria-hidden="true"></i>
                        <ul>
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <div class="progress-dialog-field">
                    <label for="progresTanggal" class="progress-dialog-label">
                        Tanggal <span class="progress-dialog-required" aria-hidden="true">*</span>
                    </label>
                    <input type="date" class="progress-dialog-input @error('tanggal') is-invalid @enderror"
                           id="progresTanggal" name="tanggal" value="{{ old('tanggal', '') }}" required>
                    @error('tanggal')
                        <div class="progress-dialog-error">{{ $message }}</div>
                    @enderror
                </div>

                <div class="progress-dialog-field" id="progresTahunField" hidden>
                    <fieldset class="progress-dialog-fieldset">
                        <legend class="progress-dialog-label">
                            Tempatkan Proposal di Tahun <span class="progress-dialog-required" aria-hidden="true">*</span>
                        </legend>
                        <div class="progress-dialog-options">
                            @foreach ($pilihanTahunDiusulkan as $opsiTahun)
                                <label class="progress-dialog-option">
                                    <input type="radio" name="tahun_diusulkan" value="{{ $opsiTahun }}"
                                           @checked((string) old('tahun_diusulkan', '') === (string) $opsiTahun) disabled>
                                    <span>
                                        Tahun {{ $opsiTahun }}
                                        <small>Tahun ini + {{ $opsiTahun - (int) now()->year }}</small>
                                    </span>
                                </label>
                            @endforeach
                        </div>
                        <p class="progress-dialog-help">Proposal akan ditempatkan pada kelompok tahun yang dipilih.</p>
                        @error('tahun_diusulkan')
                            <div class="progress-dialog-error">{{ $message }}</div>
                        @enderror
                    </fieldset>
                </div>

                <div class="progress-dialog-field" id="progresTindakLanjutField" hidden>
                    <fieldset class="progress-dialog-fieldset">
                        <legend class="progress-dialog-label">
                            Tindak Lanjut <span class="progress-dialog-required" aria-hidden="true">*</span>
                        </legend>
                        <div class="progress-dialog-options">
                            <label class="progress-dialog-option">
                                <input type="radio" name="tindak_lanjut_survey" value="lanjut"
                                       @checked(old('tindak_lanjut_survey') === 'lanjut') disabled>
                                <span>Lanjut</span>
                            </label>
                            <label class="progress-dialog-option">
                                <input type="radio" name="tindak_lanjut_survey" value="ditolak"
                                       @checked(old('tindak_lanjut_survey') === 'ditolak') disabled>
                                <span>Ditolak</span>
                            </label>
                        </div>
                        <p class="progress-dialog-help">Pilih Lanjut agar progres dapat diteruskan, atau Ditolak untuk menghentikan progres.</p>
                        @error('tindak_lanjut_survey')
                            <div class="progress-dialog-error">{{ $message }}</div>
                        @enderror
                    </fieldset>
                </div>

                <div class="progress-dialog-field" id="progresAlasanField" hidden>
                    <label for="progresAlasan" class="progress-dialog-label">
                        Alasan Ditolak <span class="progress-dialog-required" aria-hidden="true">*</span>
                    </label>
                    <textarea class="progress-dialog-input progress-dialog-textarea @error('alasan_survey_ditolak') is-invalid @enderror"
                              id="progresAlasan" name="alasan_survey_ditolak" rows="3" maxlength="1000"
                              placeholder="Tuliskan alasan survey lokasi ditolak" disabled>{{ old('alasan_survey_ditolak', '') }}</textarea>
                    @error('alasan_survey_ditolak')
                        <div class="progress-dialog-error">{{ $message }}</div>
                    @enderror
                </div>

                <div class="progress-dialog-field" id="progresNilaiField" hidden>
                    <label for="progresNilai" class="progress-dialog-label">
                        Nilai Hibah / Realisasi
                        <span class="progress-dialog-required" aria-hidden="true">*</span>
                    </label>
                    <div class="progress-dialog-currency">
                        <span>Rp</span>
                        <input type="text" class="progress-dialog-input @error('nilai_realisasi') is-invalid @enderror"
                               id="progresNilai" name="nilai_realisasi" value="{{ $nilaiModalTampil }}"
                               placeholder="0" inputmode="numeric" autocomplete="off">
                    </div>
                    <p class="progress-dialog-help">Nilai hibah yang akan direalisasikan, boleh berbeda dari nilai RAB.</p>
                    @error('nilai_realisasi')
                        <div class="progress-dialog-error">{{ $message }}</div>
                    @enderror
                </div>

                <div class="progress-dialog-field" id="progresNomorField" hidden>
                    <label for="progresNomor" class="progress-dialog-label">
                        <span id="progresNomorLabel">Nomor Dokumen</span>
                        <span class="progress-dialog-required" aria-hidden="true">*</span>
                    </label>
                    <input type="text" class="progress-dialog-input @error('nomor') is-invalid @enderror"
                           id="progresNomor" name="nomor" value="{{ old('nomor', '') }}" maxlength="100">
                    @error('nomor')
                        <div class="progress-dialog-error">{{ $message }}</div>
                    @enderror
                </div>

                <div class="progress-dialog-actions">
                    <button type="button" class="progress-dialog-cancel" data-tutup-progres>Batal</button>
                    <button type="submit" class="progress-dialog-submit">OK</button>
                </div>
            </form>
        </div>
    </div>

    @if ($isAdmin)
        <div class="progress-modal" id="nphdModal" hidden>
            <div class="progress-backdrop" data-tutup-nphd></div>
            <div class="progress-dialog nphd-dialog" role="dialog" aria-modal="true"
                 aria-labelledby="nphdModalTitle" aria-describedby="nphdModalDeskripsi" tabindex="-1">
                <header class="progress-dialog-head">
                    <span class="progress-dialog-icon" aria-hidden="true">
                        <i class="bi bi-file-earmark-plus"></i>
                    </span>
                    <div>
                        <h2 id="nphdModalTitle">Buat NPHD</h2>
                        <p id="nphdModalDeskripsi">Pilih PPTK dan sub kegiatan, lalu lihat NPHD dalam format PDF.</p>
                    </div>
                    <button type="button" class="progress-dialog-close" data-tutup-nphd aria-label="Tutup dialog">
                        <i class="bi bi-x-lg" aria-hidden="true"></i>
                    </button>
                </header>
                <div class="nphd-dialog-body" id="nphdModalBody"
                     data-url-dasar="{{ route('proposal.nphd.show', $proposal) }}">
                    @if ($kekuranganNphd !== [])
                        <div class="nphd-warning" role="alert">
                            <p><strong>Data NPHD belum lengkap</strong></p>
                            <p>Lengkapi data berikut sebelum membuat NPHD:</p>
                            <ul>
                                @foreach ($kekuranganNphd as $kekurangan)
                                    <li>{{ $kekurangan }}</li>
                                @endforeach
                            </ul>
                            <p>
                                Buka <a href="{{ route('nphd.index') }}">Master NPHD</a>
                                atau lengkapi detail proposal/lembaga terkait.
                            </p>
                        </div>
                    @else
                        <div class="nphd-controls">
                            <div class="nphd-control">
                                <label for="nphdPptk" class="progress-dialog-label">PPTK</label>
                                <select id="nphdPptk" class="progress-dialog-input">
                                    @foreach ($daftarPptkNphd as $pptk)
                                        <option value="{{ $pptk->id }}">{{ $pptk->nama }} — NIP {{ $pptk->nip }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="nphd-control">
                                <label for="nphdSubKegiatan" class="progress-dialog-label">Sub Kegiatan</label>
                                <select id="nphdSubKegiatan" class="progress-dialog-input">
                                    @foreach ($daftarSubKegiatanNphd as $subKegiatan)
                                        <option value="{{ $subKegiatan->id }}">{{ $subKegiatan->kode }} — {{ $subKegiatan->nama }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="nphd-controls-action">
                                <button type="button" class="progress-dialog-submit" id="nphdTampilkan">Tampilkan PDF</button>
                                <a class="nphd-download-link" id="nphdUnduh" href="#" hidden>Unduh PDF</a>
                            </div>
                        </div>
                        <div class="nphd-preview">
                            <p class="nphd-preview-placeholder" id="nphdPreviewPlaceholder">Menyiapkan pratinjau PDF...</p>
                            <iframe id="nphdFrame" title="Pratinjau NPHD" src="about:blank"></iframe>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    @endif

    @if ($isAdmin)
        @php($adaGalatNik = $errors->getBag('nik')->has('nik_ketua'))
        <div class="progress-modal" id="nikModal" @if (! $adaGalatNik) hidden @endif>
            <div class="progress-backdrop" data-tutup-nik></div>
            <div class="progress-dialog" role="dialog" aria-modal="true"
                 aria-labelledby="nikModalTitle" aria-describedby="nikModalDeskripsi" tabindex="-1">
                <header class="progress-dialog-head">
                    <span class="progress-dialog-icon" aria-hidden="true">
                        <i class="bi bi-person-vcard"></i>
                    </span>
                    <div>
                        <h2 id="nikModalTitle">
                            {{ filled($nikKetua) ? 'Ubah NIK Ketua Lembaga' : 'Tambah NIK Ketua Lembaga' }}
                        </h2>
                        <p id="nikModalDeskripsi">Masukkan Nomor Induk Kependudukan ketua lembaga sebanyak 16 digit.</p>
                    </div>
                    <button type="button" class="progress-dialog-close" data-tutup-nik aria-label="Tutup dialog">
                        <i class="bi bi-x-lg" aria-hidden="true"></i>
                    </button>
                </header>

                <form class="progress-dialog-form" method="POST"
                      action="{{ route('lembaga.nik-ketua.update', $proposal->lembaga) }}">
                    @csrf
                    @method('PATCH')

                    <div class="progress-dialog-field">
                        <label for="nikKetua" class="progress-dialog-label">
                            NIK Ketua Lembaga <span class="progress-dialog-required" aria-hidden="true">*</span>
                        </label>
                        <input type="text" class="progress-dialog-input @if ($adaGalatNik) is-invalid @endif"
                               id="nikKetua" name="nik_ketua"
                               value="{{ old('nik_ketua', $nikKetua) }}"
                               maxlength="16" inputmode="numeric" pattern="[0-9]{16}"
                               autocomplete="off" aria-describedby="nikKetuaHelp" required>
                        <p class="progress-dialog-help" id="nikKetuaHelp">NIK harus 16 digit angka.</p>
                        @if ($adaGalatNik)
                            <div class="progress-dialog-error">{{ $errors->getBag('nik')->first('nik_ketua') }}</div>
                        @endif
                    </div>

                    <div class="progress-dialog-actions">
                        <button type="button" class="progress-dialog-cancel" data-tutup-nik>Batal</button>
                        <button type="submit" class="progress-dialog-submit">Simpan</button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    @push('scripts')
        <script>
            (function () {
                const modal = document.getElementById('progressModal');

                if (!modal) {
                    return;
                }

                const dialog = modal.querySelector('.progress-dialog');
                const judul = document.getElementById('progressModalTitle');
                const form = document.getElementById('formProgres');
                const tahapInput = document.getElementById('progresTahap');
                const tanggalInput = document.getElementById('progresTanggal');
                const nomorField = document.getElementById('progresNomorField');
                const nomorInput = document.getElementById('progresNomor');
                const nomorLabel = document.getElementById('progresNomorLabel');
                const nilaiField = document.getElementById('progresNilaiField');
                const nilaiInput = document.getElementById('progresNilai');
                const tindakLanjutField = document.getElementById('progresTindakLanjutField');
                const tindakLanjutInputs = Array.from(
                    form.querySelectorAll('input[name="tindak_lanjut_survey"]')
                );
                const alasanField = document.getElementById('progresAlasanField');
                const alasanInput = document.getElementById('progresAlasan');
                const tahunField = document.getElementById('progresTahunField');
                const tahunInputs = Array.from(
                    form.querySelectorAll('input[name="tahun_diusulkan"]')
                );
                const tahapSurvey = 'Survey Lokasi';
                const tahapDiusulkan = 'Diusulkan';
                const tahapBernomor = (modal.getAttribute('data-tahap-bernomor') || '')
                    .split(',')
                    .filter(Boolean);
                const tahapBernilai = (modal.getAttribute('data-tahap-nilai') || '')
                    .split(',')
                    .filter(Boolean);
                let pemicu = null;

                function formatRupiah(nilai) {
                    const angka = String(nilai || '').replace(/\D/g, '');

                    return angka === '' ? '' : angka.replace(/\B(?=(\d{3})+(?!\d))/g, '.');
                }

                function aturAlasanDitolak() {
                    const perluSurvey = tahapInput.value === tahapSurvey;
                    const terpilih = tindakLanjutInputs.find(function (input) {
                        return input.checked;
                    });
                    const perluAlasan = perluSurvey
                        && terpilih !== undefined
                        && terpilih.value === 'ditolak';

                    alasanField.hidden = !perluAlasan;
                    alasanInput.disabled = !perluAlasan;
                    alasanInput.required = perluAlasan;
                }

                function aturTindakLanjut(tahap, tindakLanjut, alasan) {
                    const perluSurvey = tahap === tahapSurvey;

                    tindakLanjutField.hidden = !perluSurvey;
                    tindakLanjutInputs.forEach(function (input) {
                        input.disabled = !perluSurvey;
                        input.required = perluSurvey;
                        input.checked = perluSurvey && input.value === tindakLanjut;
                    });
                    alasanInput.value = perluSurvey ? (alasan || '') : '';
                    alasanInput.disabled = !perluSurvey;
                    aturAlasanDitolak();
                }

                function aturTahunDiusulkan(tahap, tahun) {
                    const perluTahun = tahap === tahapDiusulkan;

                    tahunField.hidden = !perluTahun;
                    tahunInputs.forEach(function (input) {
                        input.disabled = !perluTahun;
                        input.required = perluTahun;
                        input.checked = perluTahun && input.value === String(tahun || '');
                    });
                }

                function bukaDialog(tahap, tanggal, nomor, nilai, tindakLanjut, alasan, tahunDiusulkan) {
                    const perluNomor = tahapBernomor.includes(tahap);
                    const perluNilai = tahapBernilai.includes(tahap);

                    tahapInput.value = tahap;
                    judul.textContent = 'Ubah Progres ke ' + tahap;
                    tanggalInput.value = tanggal || '';
                    nomorField.hidden = !perluNomor;
                    nomorInput.required = perluNomor;
                    nomorInput.value = perluNomor ? (nomor || '') : '';
                    nomorLabel.textContent = perluNomor ? 'Nomor ' + tahap : 'Nomor Dokumen';
                    nilaiField.hidden = !perluNilai;
                    nilaiInput.required = perluNilai;
                    nilaiInput.value = perluNilai ? formatRupiah(nilai) : '';
                    aturTindakLanjut(tahap, tindakLanjut || '', alasan || '');
                    aturTahunDiusulkan(tahap, tahunDiusulkan || '');

                    modal.hidden = false;
                    document.body.classList.add('progress-terbuka');
                    tanggalInput.focus();
                }

                function tutupDialog() {
                    modal.hidden = true;
                    document.body.classList.remove('progress-terbuka');

                    if (pemicu) {
                        pemicu.focus();
                        pemicu = null;
                    }
                }

                document.querySelectorAll('[data-pilih-progres]').forEach(function (tombol) {
                    tombol.addEventListener('click', function () {
                        pemicu = tombol;
                        bukaDialog(
                            tombol.getAttribute('data-progres') || '',
                            tombol.getAttribute('data-tanggal') || '',
                            tombol.getAttribute('data-nomor') || '',
                            tombol.getAttribute('data-nilai') || '',
                            tombol.getAttribute('data-tindak-lanjut') || '',
                            tombol.getAttribute('data-alasan') || '',
                            tombol.getAttribute('data-tahun-diusulkan') || ''
                        );
                    });
                });

                modal.querySelectorAll('[data-tutup-progres]').forEach(function (tombol) {
                    tombol.addEventListener('click', tutupDialog);
                });

                document.addEventListener('keydown', function (event) {
                    if (event.key === 'Escape' && !modal.hidden) {
                        tutupDialog();
                    }
                });

                nilaiInput.addEventListener('input', function () {
                    nilaiInput.value = formatRupiah(nilaiInput.value);
                });

                tindakLanjutInputs.forEach(function (input) {
                    input.addEventListener('change', aturAlasanDitolak);
                });

                form.addEventListener('submit', function (event) {
                    if (!tanggalInput.value) {
                        event.preventDefault();
                        tanggalInput.reportValidity();
                        return;
                    }

                    if (nilaiInput.required && !nilaiInput.value.trim()) {
                        event.preventDefault();
                        nilaiInput.reportValidity();
                        return;
                    }

                    if (tahapInput.value === tahapSurvey) {
                        const terpilih = tindakLanjutInputs.find(function (input) {
                            return input.checked;
                        });

                        if (terpilih === undefined) {
                            event.preventDefault();
                            tindakLanjutInputs[0].reportValidity();
                            return;
                        }

                        if (terpilih.value === 'ditolak' && !alasanInput.value.trim()) {
                            event.preventDefault();
                            alasanInput.reportValidity();
                            return;
                        }
                    }

                    if (tahapInput.value === tahapDiusulkan) {
                        const tahunTerpilih = tahunInputs.find(function (input) {
                            return input.checked;
                        });

                        if (tahunTerpilih === undefined) {
                            event.preventDefault();
                            tahunInputs[0].reportValidity();
                        }
                    }
                });

                const awalProgres = modal.getAttribute('data-awal-progres');

                if (awalProgres) {
                    bukaDialog(
                        awalProgres,
                        modal.getAttribute('data-awal-tanggal') || '',
                        modal.getAttribute('data-awal-nomor') || '',
                        modal.getAttribute('data-awal-nilai') || '',
                        modal.getAttribute('data-awal-tindak-lanjut') || '',
                        modal.getAttribute('data-awal-alasan') || '',
                        modal.getAttribute('data-awal-tahun-diusulkan') || ''
                    );
                } else if (!modal.hidden) {
                    tanggalInput.focus();
                }
            })();

            (function () {
                const modal = document.getElementById('nphdModal');

                if (!modal) {
                    return;
                }

                const dialog = modal.querySelector('.progress-dialog');
                const body = document.getElementById('nphdModalBody');
                const tombolBuka = document.querySelectorAll('[data-buat-nphd]');
                const pilihPptk = document.getElementById('nphdPptk');
                const pilihSubKegiatan = document.getElementById('nphdSubKegiatan');
                const tombolTampilkan = document.getElementById('nphdTampilkan');
                const tautanUnduh = document.getElementById('nphdUnduh');
                const frame = document.getElementById('nphdFrame');
                const placeholder = document.getElementById('nphdPreviewPlaceholder');
                const urlDasar = body ? (body.getAttribute('data-url-dasar') || '') : '';
                let pemicu = null;
                let sudahDimuat = false;

                function buatUrl(unduh) {
                    const params = new URLSearchParams();

                    if (pilihPptk) {
                        params.set('pptk', pilihPptk.value);
                    }

                    if (pilihSubKegiatan) {
                        params.set('sub_kegiatan', pilihSubKegiatan.value);
                    }

                    if (unduh) {
                        params.set('unduh', '1');
                    }

                    return urlDasar + (urlDasar.includes('?') ? '&' : '?') + params.toString();
                }

                function muatPdf() {
                    if (!frame || !pilihPptk || !pilihSubKegiatan || urlDasar === '') {
                        return;
                    }

                    if (pilihPptk.value === '' || pilihSubKegiatan.value === '') {
                        return;
                    }

                    if (placeholder) {
                        placeholder.hidden = false;
                        placeholder.textContent = 'Menyiapkan pratinjau PDF...';
                    }

                    frame.src = buatUrl(false);

                    if (tautanUnduh) {
                        tautanUnduh.href = buatUrl(true);
                        tautanUnduh.hidden = false;
                    }
                }

                function bukaDialog(tombol) {
                    pemicu = tombol;
                    modal.hidden = false;
                    document.body.classList.add('progress-terbuka');
                    dialog.focus();

                    if (!sudahDimuat) {
                        sudahDimuat = true;
                        muatPdf();
                    }
                }

                function tutupDialog() {
                    modal.hidden = true;
                    document.body.classList.remove('progress-terbuka');

                    if (pemicu) {
                        pemicu.focus();
                        pemicu = null;
                    }
                }

                if (frame) {
                    frame.addEventListener('load', function () {
                        if (frame.src && frame.src !== 'about:blank' && placeholder) {
                            placeholder.hidden = true;
                        }
                    });
                }

                if (tombolTampilkan) {
                    tombolTampilkan.addEventListener('click', muatPdf);
                }

                tombolBuka.forEach(function (tombol) {
                    tombol.addEventListener('click', function () {
                        bukaDialog(tombol);
                    });
                });

                modal.querySelectorAll('[data-tutup-nphd]').forEach(function (tombol) {
                    tombol.addEventListener('click', tutupDialog);
                });

                document.addEventListener('keydown', function (event) {
                    if (event.key === 'Escape' && !modal.hidden) {
                        tutupDialog();
                    }
                });
            })();
        </script>
    @endpush

    @if ($isAdmin)
        @push('scripts')
            <script>
                (function () {
                    const modal = document.getElementById('nikModal');

                    if (!modal) {
                        return;
                    }

                    const input = document.getElementById('nikKetua');
                    const tombolBuka = document.querySelectorAll('[data-buka-nik]');
                    let pemicu = null;

                    function bukaDialog(tombol) {
                        pemicu = tombol;
                        modal.hidden = false;
                        document.body.classList.add('progress-terbuka');
                        input.focus();
                        input.select();
                    }

                    function tutupDialog() {
                        modal.hidden = true;
                        document.body.classList.remove('progress-terbuka');

                        if (pemicu) {
                            pemicu.focus();
                            pemicu = null;
                        }
                    }

                    tombolBuka.forEach(function (tombol) {
                        tombol.addEventListener('click', function () {
                            bukaDialog(tombol);
                        });
                    });

                    modal.querySelectorAll('[data-tutup-nik]').forEach(function (tombol) {
                        tombol.addEventListener('click', tutupDialog);
                    });

                    document.addEventListener('keydown', function (event) {
                        if (event.key === 'Escape' && !modal.hidden) {
                            tutupDialog();
                        }
                    });

                    input.addEventListener('input', function () {
                        input.value = input.value.replace(/\D/g, '').slice(0, 16);
                    });

                    if (!modal.hidden) {
                        input.focus();
                    }
                })();
            </script>
        @endpush
    @endif
@endsection
