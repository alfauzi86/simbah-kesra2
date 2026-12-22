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
        $status = $proposal['progres'];
        $statusClassValue = $statusClass($status);
        $nilaiRealisasiEfektif = $proposal->nilaiRealisasiEfektif();
        $nilaiRealisasiMengikutiRab = $proposal->nilai_realisasi === null;
        $tahapSudahDiusulkan = \App\Models\Proposal::memerlukanNilaiRealisasi($status);
        $nilaiModalLama = preg_replace('/\D+/', '', (string) old('nilai_realisasi', ''));
        $nilaiModalTampil = $nilaiModalLama === '' ? '' : number_format((int) $nilaiModalLama, 0, ',', '.');

        $nomorRekening = $proposal['nomor_rekening_bank_jatim'];
        $rekeningTampil = $nomorRekening
            ? 'Bank Jatim '.trim(chunk_split(preg_replace('/\D/', '', $nomorRekening), 4, ' '))
            : null;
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

                        <div class="detail-progress-head">
                            <span class="status-badge {{ $statusClassValue }}">{{ $status }}</span>
                            <span class="progress-value">{{ $proposal['persen'] }}%</span>
                        </div>

                        <div class="progress-track detail-progress-track" role="progressbar"
                             aria-label="Progres proposal {{ $proposal['nama_lembaga'] }}"
                             aria-valuenow="{{ $proposal['persen'] }}"
                             aria-valuemin="0" aria-valuemax="100">
                            <span class="progress-fill {{ $statusClassValue }}"
                                  style="width: {{ $proposal['persen'] }}%"></span>
                        </div>

                        <ol class="progress-steps">
                            @foreach ($tahapProgres as $tahap)
                                @php
                                    $selesai = $proposal['persen'] >= \App\Models\Proposal::PROGRES[$tahap];
                                    $aktif = $tahap === $status;
                                    $tanggalTahap = $proposal->tanggalProgres($tahap);
                                    $nomorTahap = $proposal->nomorProgres($tahap);
                                @endphp
                                <li class="progress-step {{ $selesai ? 'is-done' : '' }} {{ $aktif ? 'is-current' : '' }}"
                                    @if ($aktif) aria-current="step" @endif>
                                    <span class="progress-step-main">
                                        <span class="progress-step-dot" aria-hidden="true">
                                            <i class="bi {{ $aktif || $selesai ? 'bi-check-lg' : 'bi-circle-fill' }}"></i>
                                        </span>
                                        <span class="progress-step-copy">
                                            <span class="progress-step-label">{{ $tahap }}</span>
                                            @if ($tanggalTahap || $nomorTahap || ($tahap === 'Diusulkan' && $tahapSudahDiusulkan))
                                                <span class="progress-step-meta">
                                                    @if ($tanggalTahap)
                                                        <span class="progress-step-date">
                                                            <i class="bi bi-calendar-event" aria-hidden="true"></i>
                                                            {{ $tanggalPanjang($tanggalTahap) }}
                                                        </span>
                                                    @endif
                                                    @if ($nomorTahap)
                                                        <span class="progress-step-nomor">No. {{ $tahap }}: {{ $nomorTahap }}</span>
                                                    @endif
                                                    @if ($tahap === 'Diusulkan' && $tahapSudahDiusulkan)
                                                        <span class="progress-step-nilai">Nilai Hibah: {{ $rupiah($nilaiRealisasiEfektif) }}</span>
                                                    @endif
                                                </span>
                                            @endif
                                        </span>
                                    </span>
                                    @unless ($aktif)
                                        <button type="button" class="progress-step-action"
                                                aria-label="Ubah progres ke tahap {{ $tahap }}"
                                                data-pilih-progres
                                                data-progres="{{ $tahap }}"
                                                data-tanggal="{{ $tanggalTahap?->format('Y-m-d') ?? now()->toDateString() }}"
                                                data-nomor="{{ $nomorTahap ?? '' }}"
                                                data-nilai="{{ $nilaiRealisasiEfektif }}">
                                            Pilih
                                        </button>
                                    @endunless
                                </li>
                            @endforeach
                        </ol>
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
         data-awal-nilai="{{ $adaGalatProgres ? $nilaiModalTampil : '' }}">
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

                function bukaDialog(tahap, tanggal, nomor, nilai) {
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
                            tombol.getAttribute('data-nilai') || ''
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

                form.addEventListener('submit', function (event) {
                    if (!tanggalInput.value) {
                        event.preventDefault();
                        tanggalInput.reportValidity();
                        return;
                    }

                    if (nilaiInput.required && !nilaiInput.value.trim()) {
                        event.preventDefault();
                        nilaiInput.reportValidity();
                    }
                });

                const awalProgres = modal.getAttribute('data-awal-progres');

                if (awalProgres) {
                    bukaDialog(
                        awalProgres,
                        modal.getAttribute('data-awal-tanggal') || '',
                        modal.getAttribute('data-awal-nomor') || '',
                        modal.getAttribute('data-awal-nilai') || ''
                    );
                } else if (!modal.hidden) {
                    tanggalInput.focus();
                }
            })();
        </script>
    @endpush
@endsection
