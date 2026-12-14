@extends('layouts.app')

@section('title', 'Data Proposal')

@push('styles')
    <link href="{{ asset('css/proposal.css') }}" rel="stylesheet">
@endpush

@section('content')
    @php
        $rupiah = fn (int $nominal): string => 'Rp '.number_format($nominal, 0, ',', '.');

        $ringkas = function (int $nominal): string {
            if ($nominal >= 1_000_000_000) {
                return 'Rp '.number_format($nominal / 1_000_000_000, 1, ',', '.').' M';
            }

            return 'Rp '.number_format($nominal / 1_000_000, 0, ',', '.').' jt';
        };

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
        $tampilkanMasuk = ! $cariAktif || $grup['masuk']->isNotEmpty();
        $tampilkanProgres = ! $cariAktif || $grup['progres']->isNotEmpty();
        $tampilkanMendatang = ! $cariAktif || $grup['mendatang']->isNotEmpty();
        $tampilkanRealisasi = ! $cariAktif || $grup['realisasi']->isNotEmpty();
    @endphp

    <div class="page-shell">
        <div class="page-container">
            <header class="page-head">
                <div>
                    <p class="page-eyebrow">Manajemen Hibah</p>
                    <h1 class="page-title">Data Proposal</h1>
                    <p class="page-subtitle">
                        Proposal masuk, progres {{ $tahunBerjalan }},
                        rencana {{ $tahunMendatang[0] }}&ndash;{{ $tahunMendatang[1] }},
                        dan realisasi {{ $tahunAwal }}&ndash;{{ $tahunAkhirRealisasi }}.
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

            <section class="proposal-stats" aria-label="Ringkasan Proposal">
                <article class="proposal-stat is-masuk">
                    <span class="proposal-stat-icon" aria-hidden="true">
                        <i class="bi bi-inbox"></i>
                    </span>
                    <div>
                        <p class="proposal-stat-label">Proposal Masuk</p>
                        <p class="proposal-stat-value">{{ $jumlahGrup($grup['masuk']) }}<span>proposal</span></p>
                        <p class="proposal-stat-detail" title="{{ $rupiah($totalRabGrup($grup['masuk'])) }}">RAB {{ $ringkas($totalRabGrup($grup['masuk'])) }}</p>
                    </div>
                </article>

                <article class="proposal-stat is-progres">
                    <span class="proposal-stat-icon" aria-hidden="true">
                        <i class="bi bi-hourglass-split"></i>
                    </span>
                    <div>
                        <p class="proposal-stat-label">Progres Tahun Ini</p>
                        <p class="proposal-stat-value">{{ $jumlahGrup($grup['progres']) }}<span>proposal</span></p>
                        <p class="proposal-stat-detail" title="{{ $rupiah($totalRabGrup($grup['progres'])) }}">
                            Tahun {{ $tahunBerjalan }} &middot; RAB {{ $ringkas($totalRabGrup($grup['progres'])) }}
                        </p>
                    </div>
                </article>

                <article class="proposal-stat is-mendatang">
                    <span class="proposal-stat-icon" aria-hidden="true">
                        <i class="bi bi-calendar-plus"></i>
                    </span>
                    <div>
                        <p class="proposal-stat-label">Rencana 2 Tahun Mendatang</p>
                        <p class="proposal-stat-value">{{ $jumlahGrup($grup['mendatang']) }}<span>proposal</span></p>
                        <p class="proposal-stat-detail" title="{{ $rupiah($totalRabGrup($grup['mendatang'])) }}">
                            {{ $tahunMendatang[0] }}&ndash;{{ $tahunMendatang[1] }} &middot; RAB {{ $ringkas($totalRabGrup($grup['mendatang'])) }}
                        </p>
                    </div>
                </article>

                <article class="proposal-stat is-realisasi">
                    <span class="proposal-stat-icon" aria-hidden="true">
                        <i class="bi bi-clipboard-check"></i>
                    </span>
                    <div>
                        <p class="proposal-stat-label">Realisasi {{ $tahunAwal }}&ndash;{{ $tahunAkhirRealisasi }}</p>
                        <p class="proposal-stat-value">{{ $jumlahGrup($grup['realisasi']) }}<span>proposal</span></p>
                        <p class="proposal-stat-detail" title="{{ $rupiah($totalRabGrup($grup['realisasi'])) }}">RAB {{ $ringkas($totalRabGrup($grup['realisasi'])) }}</p>
                    </div>
                </article>
            </section>

            <section class="proposal-toolbar" aria-labelledby="proposal-list-title">
                <div class="proposal-toolbar-copy">
                    <h2 id="proposal-list-title">Daftar Proposal</h2>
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
            </section>

            @if ($cariAktif && ! $adaHasil)
                <section class="proposal-card proposal-empty-card" aria-live="polite">
                    <div class="proposal-empty">
                        <span class="proposal-empty-icon" aria-hidden="true">
                            <i class="bi bi-search"></i>
                        </span>
                        <p>Tidak ada proposal yang cocok dengan pencarian &ldquo;{{ $kataKunci }}&rdquo;.</p>
                        <a href="{{ route('proposal.index') }}">Reset pencarian</a>
                    </div>
                </section>
            @else
                <div class="proposal-groups">
                    @if ($tampilkanMasuk)
                        <details class="proposal-group is-masuk" id="proposal-masuk" open>
                            <summary class="proposal-group-summary">
                                <span class="proposal-group-icon" aria-hidden="true">
                                    <i class="bi bi-inbox"></i>
                                </span>
                                <span class="proposal-group-copy">
                                    <span class="proposal-group-title">{{ $infoKelompok['masuk']['judul'] }}</span>
                                    <span class="proposal-group-desc">{{ $infoKelompok['masuk']['deskripsi'] }}</span>
                                </span>
                                <span class="proposal-group-meta">
                                    <span class="proposal-group-count">{{ $jumlahGrup($grup['masuk']) }} proposal</span>
                                    <span class="proposal-group-amount">{{ $rupiah($totalRabGrup($grup['masuk'])) }}</span>
                                    <i class="bi bi-chevron-down proposal-group-chevron" aria-hidden="true"></i>
                                </span>
                            </summary>
                            <div class="proposal-group-body">
                                @include('proposal.partials.daftar', [
                                    'daftarProposal' => $grup['masuk'],
                                    'pesanKosong' => 'Belum ada proposal masuk yang menunggu tindak lanjut.',
                                ])
                            </div>
                        </details>
                    @endif

                    @if ($tampilkanProgres)
                        <details class="proposal-group is-progres" id="proposal-progres" open>
                            <summary class="proposal-group-summary">
                                <span class="proposal-group-icon" aria-hidden="true">
                                    <i class="bi bi-hourglass-split"></i>
                                </span>
                                <span class="proposal-group-copy">
                                    <span class="proposal-group-title">{{ $infoKelompok['progres']['judul'] }}</span>
                                    <span class="proposal-group-desc">{{ $infoKelompok['progres']['deskripsi'] }}</span>
                                </span>
                                <span class="proposal-group-meta">
                                    <span class="proposal-group-count">{{ $jumlahGrup($grup['progres']) }} proposal</span>
                                    <span class="proposal-group-amount">{{ $rupiah($totalRabGrup($grup['progres'])) }}</span>
                                    <i class="bi bi-chevron-down proposal-group-chevron" aria-hidden="true"></i>
                                </span>
                            </summary>
                            <div class="proposal-group-body">
                                @include('proposal.partials.daftar', [
                                    'daftarProposal' => $grup['progres'],
                                    'pesanKosong' => 'Belum ada proposal tahun ini yang sedang diproses.',
                                ])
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
                                            <div class="proposal-year-main">
                                                <h3 class="proposal-year-pill" id="tahun-mendatang-{{ $tahun }}">
                                                    <i class="bi bi-calendar3" aria-hidden="true"></i>
                                                    Tahun {{ $tahun }}
                                                </h3>
                                                <span class="proposal-year-count">{{ $jumlahGrup($daftarTahun) }} proposal</span>
                                            </div>
                                            <span class="proposal-year-amount">{{ $rupiah($totalRabGrup($daftarTahun)) }}</span>
                                        </header>
                                        @include('proposal.partials.daftar', [
                                            'daftarProposal' => $daftarTahun,
                                            'pesanKosong' => 'Belum ada proposal untuk tahun ini.',
                                        ])
                                    </section>
                                @empty
                                    <div class="proposal-empty">
                                        <span class="proposal-empty-icon" aria-hidden="true">
                                            <i class="bi bi-calendar-x"></i>
                                        </span>
                                        <p>Belum ada proposal untuk dua tahun mendatang.</p>
                                    </div>
                                @endforelse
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
                                    <span class="proposal-group-title">Realisasi {{ $tahunAwal }}&ndash;{{ $tahunAkhirRealisasi }}</span>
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
                                            <div class="proposal-year-main">
                                                <h3 class="proposal-year-pill" id="tahun-realisasi-{{ $tahun }}">
                                                    <i class="bi bi-calendar3" aria-hidden="true"></i>
                                                    Tahun {{ $tahun }}
                                                </h3>
                                                <span class="proposal-year-count">{{ $jumlahGrup($daftarTahun) }} proposal</span>
                                            </div>
                                            <span class="proposal-year-amount">{{ $rupiah($totalRabGrup($daftarTahun)) }}</span>
                                        </header>
                                        @include('proposal.partials.daftar', [
                                            'daftarProposal' => $daftarTahun,
                                            'pesanKosong' => 'Belum ada proposal yang ditindaklanjuti pada tahun ini.',
                                        ])
                                    </section>
                                @empty
                                    <div class="proposal-empty">
                                        <span class="proposal-empty-icon" aria-hidden="true">
                                            <i class="bi bi-inbox"></i>
                                        </span>
                                        <p>Belum ada proposal realisasi pada rentang tahun ini.</p>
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
