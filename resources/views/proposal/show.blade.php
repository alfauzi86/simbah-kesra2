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
                                <p>Tahapan pemrosesan proposal saat ini. Klik tahap lain untuk mengubah progres.</p>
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
                                @endphp
                                <li class="progress-step {{ $selesai ? 'is-done' : '' }} {{ $aktif ? 'is-current' : '' }}"
                                    @if ($aktif) aria-current="step" @endif>
                                    @if ($aktif)
                                        <span class="progress-step-static">
                                            <span class="progress-step-dot" aria-hidden="true">
                                                <i class="bi bi-check-lg"></i>
                                            </span>
                                            <span class="progress-step-label">{{ $tahap }}</span>
                                        </span>
                                    @else
                                        <form class="progress-step-form" method="POST"
                                              action="{{ route('proposal.progres.update', $proposal) }}"
                                              data-konfirmasi="Ubah progres proposal menjadi {{ $tahap }}?">
                                            @csrf
                                            @method('PATCH')
                                            <input type="hidden" name="progres" value="{{ $tahap }}">
                                            <button type="submit" class="progress-step-button"
                                                    aria-label="Ubah progres ke tahap {{ $tahap }}">
                                                <span class="progress-step-dot" aria-hidden="true">
                                                    <i class="bi {{ $selesai ? 'bi-check-lg' : 'bi-circle-fill' }}"></i>
                                                </span>
                                                <span class="progress-step-label">{{ $tahap }}</span>
                                            </button>
                                        </form>
                                    @endif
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

    @push('scripts')
        <script>
            (function () {
                const forms = Array.from(document.querySelectorAll('form[data-konfirmasi]'));

                forms.forEach(function (form) {
                    form.addEventListener('submit', function (event) {
                        if (!window.confirm(form.getAttribute('data-konfirmasi'))) {
                            event.preventDefault();
                        }
                    });
                });
            })();
        </script>
    @endpush
@endsection
