@extends('layouts.app')

@section('title', 'Data Proposal')

@push('styles')
    <link href="{{ asset('css/proposal.css') }}" rel="stylesheet">
@endpush

@section('content')
    @php
        $rupiah = fn (int $nominal): string => 'Rp '.number_format($nominal, 0, ',', '.');

        $statusClass = fn (string $status): string => match ($status) {
            'Disetujui' => 'is-success',
            'Survey Lokasi' => 'is-warning',
            'Verifikasi' => 'is-info',
            default => 'is-neutral',
        };

        $jumlahGrup = fn ($daftar): string => number_format($daftar->count(), 0, ',', '.');
        $totalRabGrup = fn ($daftar): int => (int) $daftar->sum('nilai_rab');

        $infoKelompok = \App\Support\ProposalKelompok::KELOMPOK;
        $cariAktif = $kataKunci !== '';
        $adaHasil = $jumlahHasil > 0;
        $tampilkanBaru = ! $cariAktif || $grup['baru']->isNotEmpty();
        $tampilkanRealisasi = ! $cariAktif || $grup['realisasi']->isNotEmpty();
        $tampilkanMendatang = ! $cariAktif || $grup['mendatang']->isNotEmpty();
    @endphp

    <div class="page-shell">
        <div class="page-container">
            <header class="page-head">
                <div>
                    <p class="page-eyebrow">Manajemen Hibah</p>
                    <h1 class="page-title">Data Proposal</h1>
                    <p class="page-subtitle">
                        Proposal baru, realisasi {{ $tahunAwal }}&ndash;{{ $tahunBerjalan }},
                        dan rencana {{ $tahunMendatang[0] }}&ndash;{{ $tahunMendatang[1] }}.
                    </p>
                </div>
                <div class="page-head-actions">
                    <span class="proposal-chip">
                        <i class="bi bi-calendar3" aria-hidden="true"></i>
                        Data per {{ $tanggal }}
                    </span>
                    <a class="btn-input-proposal" href="{{ route('proposal.create') }}">
                        <i class="bi bi-plus-lg" aria-hidden="true"></i>
                        Input Proposal
                    </a>
                </div>
            </header>

            <section class="proposal-card proposal-summary-card" aria-labelledby="proposal-list-title">
                <div class="proposal-head">
                    <div>
                        <h2 id="proposal-list-title">Ringkasan Proposal</h2>
                        <p>
                            @if ($cariAktif)
                                Hasil pencarian &ldquo;{{ $kataKunci }}&rdquo; &middot;
                                <span aria-live="polite">{{ number_format($jumlahHasil, 0, ',', '.') }} dari {{ number_format($totalProposal, 0, ',', '.') }} proposal</span> &middot;
                                Total RAB hasil {{ $rupiah($totalRabHasil) }}
                            @else
                                {{ number_format($totalProposal, 0, ',', '.') }} proposal &middot;
                                Total RAB {{ $rupiah($totalRab) }}
                            @endif
                        </p>
                    </div>

                    <form class="proposal-search" method="GET" action="{{ route('proposal.index') }}" role="search">
                        <label class="visually-hidden" for="pencarianProposal">Cari proposal hibah</label>
                        <div class="search-field">
                            <i class="bi bi-search" aria-hidden="true"></i>
                            <input type="search" id="pencarianProposal" name="q" value="{{ $kataKunci }}"
                                   class="search-input" placeholder="Cari nama lembaga, nomor, alamat&hellip;"
                                   autocomplete="off" spellcheck="false">
                        </div>
                        <button type="submit" class="search-submit">Cari</button>
                        @if ($cariAktif)
                            <a class="search-reset" href="{{ route('proposal.index') }}">Reset</a>
                        @endif
                    </form>
                </div>
            </section>

            @if ($cariAktif && ! $adaHasil)
                <section class="proposal-card proposal-empty-card" aria-live="polite">
                    <div class="proposal-empty">
                        <i class="bi bi-search" aria-hidden="true"></i>
                        <p>Tidak ada proposal yang cocok dengan pencarian &ldquo;{{ $kataKunci }}&rdquo;.</p>
                        <a href="{{ route('proposal.index') }}">Reset pencarian</a>
                    </div>
                </section>
            @else
                <div class="proposal-groups">
                    @if ($tampilkanBaru)
                        <details class="proposal-group is-baru" id="proposal-baru" @if (! $cariAktif) open @endif>
                            <summary class="proposal-group-summary">
                                <span class="proposal-group-icon" aria-hidden="true">
                                    <i class="bi bi-inbox"></i>
                                </span>
                                <span class="proposal-group-copy">
                                    <span class="proposal-group-title">{{ $infoKelompok['baru']['judul'] }}</span>
                                    <span class="proposal-group-desc">{{ $infoKelompok['baru']['deskripsi'] }}</span>
                                </span>
                                <span class="proposal-group-meta">
                                    <span class="proposal-group-count">{{ $jumlahGrup($grup['baru']) }} proposal</span>
                                    <span class="proposal-group-amount">{{ $rupiah($totalRabGrup($grup['baru'])) }}</span>
                                    <i class="bi bi-chevron-down proposal-group-chevron" aria-hidden="true"></i>
                                </span>
                            </summary>
                            <div class="proposal-group-body">
                                @include('proposal.partials.daftar', [
                                    'daftarProposal' => $grup['baru'],
                                    'pesanKosong' => 'Belum ada proposal baru yang menunggu tindak lanjut.',
                                ])
                            </div>
                        </details>
                    @endif

                    @if ($tampilkanRealisasi)
                        <details class="proposal-group is-realisasi" id="proposal-realisasi" @if ($cariAktif) open @endif>
                            <summary class="proposal-group-summary">
                                <span class="proposal-group-icon" aria-hidden="true">
                                    <i class="bi bi-clipboard-check"></i>
                                </span>
                                <span class="proposal-group-copy">
                                    <span class="proposal-group-title">Realisasi {{ $tahunAwal }}&ndash;{{ $tahunBerjalan }}</span>
                                    <span class="proposal-group-desc">{{ $infoKelompok['realisasi']['deskripsi'] }}</span>
                                </span>
                                <span class="proposal-group-meta">
                                    <span class="proposal-group-count">{{ $jumlahGrup($grup['realisasi']) }} proposal</span>
                                    <span class="proposal-group-amount">{{ $rupiah($totalRabGrup($grup['realisasi'])) }}</span>
                                    <i class="bi bi-chevron-down proposal-group-chevron" aria-hidden="true"></i>
                                </span>
                            </summary>
                            <div class="proposal-group-body">
                                @forelse ($realisasiPerTahun as $tahun => $daftarTahun)
                                    <section class="proposal-year" aria-labelledby="tahun-realisasi-{{ $tahun }}">
                                        <header class="proposal-year-head">
                                            <h3 id="tahun-realisasi-{{ $tahun }}">Tahun {{ $tahun }}</h3>
                                            <span>{{ $jumlahGrup($daftarTahun) }} proposal &middot; {{ $rupiah($totalRabGrup($daftarTahun)) }}</span>
                                        </header>
                                        @include('proposal.partials.daftar', [
                                            'daftarProposal' => $daftarTahun,
                                            'pesanKosong' => 'Belum ada proposal yang ditindaklanjuti pada tahun ini.',
                                        ])
                                    </section>
                                @empty
                                    <div class="proposal-empty">
                                        <i class="bi bi-inbox" aria-hidden="true"></i>
                                        <p>Belum ada proposal realisasi pada rentang tahun ini.</p>
                                    </div>
                                @endforelse
                            </div>
                        </details>
                    @endif

                    @if ($tampilkanMendatang)
                        <details class="proposal-group is-mendatang" id="proposal-mendatang" @if ($cariAktif) open @endif>
                            <summary class="proposal-group-summary">
                                <span class="proposal-group-icon" aria-hidden="true">
                                    <i class="bi bi-calendar-plus"></i>
                                </span>
                                <span class="proposal-group-copy">
                                    <span class="proposal-group-title">Rencana {{ $tahunMendatang[0] }}&ndash;{{ $tahunMendatang[1] }}</span>
                                    <span class="proposal-group-desc">{{ $infoKelompok['mendatang']['deskripsi'] }}</span>
                                </span>
                                <span class="proposal-group-meta">
                                    <span class="proposal-group-count">{{ $jumlahGrup($grup['mendatang']) }} proposal</span>
                                    <span class="proposal-group-amount">{{ $rupiah($totalRabGrup($grup['mendatang'])) }}</span>
                                    <i class="bi bi-chevron-down proposal-group-chevron" aria-hidden="true"></i>
                                </span>
                            </summary>
                            <div class="proposal-group-body">
                                @forelse ($mendatangPerTahun as $tahun => $daftarTahun)
                                    <section class="proposal-year" aria-labelledby="tahun-mendatang-{{ $tahun }}">
                                        <header class="proposal-year-head">
                                            <h3 id="tahun-mendatang-{{ $tahun }}">Tahun {{ $tahun }}</h3>
                                            <span>{{ $jumlahGrup($daftarTahun) }} proposal &middot; {{ $rupiah($totalRabGrup($daftarTahun)) }}</span>
                                        </header>
                                        @include('proposal.partials.daftar', [
                                            'daftarProposal' => $daftarTahun,
                                            'pesanKosong' => 'Belum ada proposal untuk tahun ini.',
                                        ])
                                    </section>
                                @empty
                                    <div class="proposal-empty">
                                        <i class="bi bi-calendar-x" aria-hidden="true"></i>
                                        <p>Belum ada proposal untuk dua tahun mendatang.</p>
                                    </div>
                                @endforelse
                            </div>
                        </details>
                    @endif
                </div>
            @endif

            <p class="proposal-note">
                <i class="bi bi-info-circle" aria-hidden="true"></i>
                <span>Data proposal ditampilkan dari database dan masih berupa placeholder (ilustrasi). Gunakan tombol <strong>Input Proposal</strong> untuk menambah data baru atau tautan <strong>Lihat detail</strong> untuk membuka rinciannya.</span>
            </p>
        </div>
    </div>
@endsection
