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

        $statusClass = fn (string $status): string => \App\Models\Proposal::kelasProgres($status);

        $jumlahGrup = fn ($daftar): string => number_format($daftar->count(), 0, ',', '.');
        $totalRabGrup = fn ($daftar): int => (int) $daftar->sum('nilai_rab');
        $totalRealisasiGrup = fn ($daftar): int => (int) $daftar->sum(
            fn ($item): int => $item->nilaiRealisasiEfektif(),
        );

        $infoKelompok = \App\Support\ProposalKelompok::KELOMPOK;
        $cariAktif = $kataKunci !== '';
        $adaHasil = $jumlahHasil > 0;
        $tampilkanMasuk = ! $cariAktif || $grup['masuk']->isNotEmpty();
        $tampilkanProgres = ! $cariAktif || $grup['progres']->isNotEmpty();
        $tampilkanMendatang = ! $cariAktif || $grup['mendatang']->isNotEmpty();
        $tampilkanRealisasi = ! $cariAktif || $grup['realisasi']->isNotEmpty();
        $tabAwal = $tampilkanMasuk ? 'masuk' : ($tampilkanProgres ? 'progres' : ($tampilkanMendatang ? 'mendatang' : 'realisasi'));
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

            @if (session('status'))
                <div class="proposal-flash" role="status">
                    <i class="bi bi-check-circle-fill" aria-hidden="true"></i>
                    <span>{{ session('status') }}</span>
                </div>
            @endif

            <section class="proposal-stats" aria-label="Ringkasan Proposal">
                <article class="proposal-stat is-masuk">
                    <span class="proposal-stat-icon" aria-hidden="true">
                        <i class="bi bi-inbox"></i>
                    </span>
                    <div class="proposal-stat-body">
                        <p class="proposal-stat-label">Proposal Masuk</p>
                        <p class="proposal-stat-value">{{ $jumlahGrup($grup['masuk']) }}<span>proposal</span></p>
                        <p class="proposal-stat-detail" title="{{ $rupiah($totalRabGrup($grup['masuk'])) }}">RAB {{ $ringkas($totalRabGrup($grup['masuk'])) }}</p>
                    </div>
                </article>

                <article class="proposal-stat is-progres">
                    <span class="proposal-stat-icon" aria-hidden="true">
                        <i class="bi bi-hourglass-split"></i>
                    </span>
                    <div class="proposal-stat-body">
                        <div class="proposal-stat-head">
                            <p class="proposal-stat-label">Progres Tahun Ini</p>
                            <span class="proposal-stat-tahun">Tahun {{ $tahunBerjalan }}</span>
                        </div>
                        <p class="proposal-stat-value">{{ $jumlahGrup($grup['progres']) }}<span>proposal</span></p>
                        <p class="proposal-stat-detail" title="{{ $rupiah($totalRabGrup($grup['progres'])) }}">
                            RAB {{ $rupiah($totalRabGrup($grup['progres'])) }}
                        </p>

                        <div class="proposal-stat-meter">
                            <div class="proposal-stat-meter-head">
                                <span>Realisasi</span>
                                <strong>{{ $persentaseRealisasi }}%</strong>
                            </div>
                            <div class="progress-track" role="progressbar"
                                 aria-label="Persentase realisasi tahun {{ $tahunBerjalan }}"
                                 aria-valuenow="{{ $persentaseRealisasi }}" aria-valuemin="0" aria-valuemax="100">
                                <span class="progress-fill is-warning" style="width: {{ $persentaseRealisasi }}%"></span>
                            </div>
                        </div>
                    </div>
                </article>

                <article class="proposal-stat is-mendatang">
                    <span class="proposal-stat-icon" aria-hidden="true">
                        <i class="bi bi-calendar-plus"></i>
                    </span>
                    <div class="proposal-stat-body">
                        <p class="proposal-stat-label">Rencana 2 Tahun Mendatang</p>
                        <p class="proposal-stat-value">{{ $jumlahGrup($grup['mendatang']) }}<span>proposal</span></p>

                        <ul class="proposal-stat-years">
                            @forelse ($mendatangPerTahun as $tahun => $daftarTahun)
                                <li class="proposal-stat-year">
                                    <span class="proposal-stat-year-label">{{ $tahun }}</span>
                                    <span class="proposal-stat-year-count">{{ $jumlahGrup($daftarTahun) }} proposal</span>
                                    <span class="proposal-stat-year-amount" title="{{ $rupiah($totalRabGrup($daftarTahun)) }}">
                                        {{ $rupiah($totalRabGrup($daftarTahun)) }}
                                    </span>
                                </li>
                            @empty
                                <li class="proposal-stat-year is-empty">Belum ada rencana proposal.</li>
                            @endforelse
                        </ul>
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

                <div class="proposal-toolbar-actions">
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

                    @if (! ($cariAktif && ! $adaHasil))
                        @php
                            $parameterExport = array_filter([
                                'kategori' => $tabAwal,
                                'q' => $kataKunci !== '' ? $kataKunci : null,
                            ], fn ($nilai): bool => $nilai !== null && $nilai !== '');
                        @endphp
                        @can('admin')
                        <div class="proposal-export" data-export>
                            <button type="button" class="proposal-export-toggle" id="tombolExport"
                                    aria-haspopup="true" aria-expanded="false" aria-controls="menuExport">
                                <i class="bi bi-download" aria-hidden="true"></i>
                                <span>Export</span>
                                <i class="bi bi-chevron-down proposal-export-caret" aria-hidden="true"></i>
                            </button>
                            <div class="proposal-export-menu" id="menuExport" role="menu" aria-labelledby="tombolExport" hidden>
                                <a class="proposal-export-item" role="menuitem" data-format="xlsx"
                                   href="{{ route('proposal.export', ['format' => 'xlsx', ...$parameterExport]) }}">
                                    <i class="bi bi-file-earmark-spreadsheet" aria-hidden="true"></i>
                                    <span>
                                        <strong>XLSX</strong>
                                        <small>Microsoft Excel</small>
                                    </span>
                                </a>
                                <a class="proposal-export-item" role="menuitem" data-format="csv"
                                   href="{{ route('proposal.export', ['format' => 'csv', ...$parameterExport]) }}">
                                    <i class="bi bi-filetype-csv" aria-hidden="true"></i>
                                    <span>
                                        <strong>CSV</strong>
                                        <small>Nilai dipisah titik koma</small>
                                    </span>
                                </a>
                            </div>
                        </div>
                        @endcan
                    @endif
                </div>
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
                <div class="proposal-tabs" role="tablist" aria-label="Kategori proposal">
                    @if ($tampilkanMasuk)
                        <button type="button" class="proposal-tab is-masuk @if ($tabAwal === 'masuk') is-active @endif"
                                id="tab-masuk" role="tab" aria-selected="{{ $tabAwal === 'masuk' ? 'true' : 'false' }}"
                                aria-controls="proposal-masuk" tabindex="{{ $tabAwal === 'masuk' ? '0' : '-1' }}">
                            <i class="bi bi-inbox" aria-hidden="true"></i>
                            <span class="proposal-tab-label">{{ $infoKelompok['masuk']['judul'] }}</span>
                            <span class="proposal-tab-count">{{ $jumlahGrup($grup['masuk']) }}</span>
                        </button>
                    @endif

                    @if ($tampilkanProgres)
                        <button type="button" class="proposal-tab is-progres @if ($tabAwal === 'progres') is-active @endif"
                                id="tab-progres" role="tab" aria-selected="{{ $tabAwal === 'progres' ? 'true' : 'false' }}"
                                aria-controls="proposal-progres" tabindex="{{ $tabAwal === 'progres' ? '0' : '-1' }}">
                            <i class="bi bi-hourglass-split" aria-hidden="true"></i>
                            <span class="proposal-tab-label">{{ $infoKelompok['progres']['judul'] }}</span>
                            <span class="proposal-tab-count">{{ $jumlahGrup($grup['progres']) }}</span>
                        </button>
                    @endif

                    @if ($tampilkanMendatang)
                        <button type="button" class="proposal-tab is-mendatang @if ($tabAwal === 'mendatang') is-active @endif"
                                id="tab-mendatang" role="tab" aria-selected="{{ $tabAwal === 'mendatang' ? 'true' : 'false' }}"
                                aria-controls="proposal-mendatang" tabindex="{{ $tabAwal === 'mendatang' ? '0' : '-1' }}">
                            <i class="bi bi-calendar-plus" aria-hidden="true"></i>
                            <span class="proposal-tab-label">Rencana {{ $tahunMendatang[0] }}&ndash;{{ $tahunMendatang[1] }}</span>
                            <span class="proposal-tab-count">{{ $jumlahGrup($grup['mendatang']) }}</span>
                        </button>
                    @endif

                    @if ($tampilkanRealisasi)
                        <button type="button" class="proposal-tab is-realisasi @if ($tabAwal === 'realisasi') is-active @endif"
                                id="tab-realisasi" role="tab" aria-selected="{{ $tabAwal === 'realisasi' ? 'true' : 'false' }}"
                                aria-controls="proposal-realisasi" tabindex="{{ $tabAwal === 'realisasi' ? '0' : '-1' }}">
                            <i class="bi bi-clipboard-check" aria-hidden="true"></i>
                            <span class="proposal-tab-label">Realisasi {{ $tahunAwal }}&ndash;{{ $tahunAkhirRealisasi }}</span>
                            <span class="proposal-tab-count">{{ $jumlahGrup($grup['realisasi']) }}</span>
                        </button>
                    @endif
                </div>

                <div class="proposal-tab-panels">
                    @if ($tampilkanMasuk)
                        <section class="proposal-panel is-masuk" id="proposal-masuk" role="tabpanel"
                                 aria-labelledby="tab-masuk" tabindex="0" @if ($tabAwal !== 'masuk') hidden @endif>
                            <header class="proposal-panel-head">
                                <span class="proposal-panel-icon" aria-hidden="true">
                                    <i class="bi bi-inbox"></i>
                                </span>
                                <div class="proposal-panel-copy">
                                    <h2 class="proposal-panel-title">{{ $infoKelompok['masuk']['judul'] }}</h2>
                                    <p class="proposal-panel-desc">{{ $infoKelompok['masuk']['deskripsi'] }}</p>
                                </div>
                                <div class="proposal-panel-meta">
                                    <span class="proposal-panel-count">{{ $jumlahGrup($grup['masuk']) }} proposal</span>
                                    <span class="proposal-panel-amount">{{ $rupiah($totalRabGrup($grup['masuk'])) }}</span>
                                </div>
                            </header>
                            <div class="proposal-panel-body">
                                @include('proposal.partials.daftar', [
                                    'daftarProposal' => $grup['masuk'],
                                    'pesanKosong' => 'Belum ada proposal masuk yang menunggu tindak lanjut.',
                                ])
                            </div>
                        </section>
                    @endif

                    @if ($tampilkanProgres)
                        <section class="proposal-panel is-progres" id="proposal-progres" role="tabpanel"
                                 aria-labelledby="tab-progres" tabindex="0" @if ($tabAwal !== 'progres') hidden @endif>
                            <header class="proposal-panel-head">
                                <span class="proposal-panel-icon" aria-hidden="true">
                                    <i class="bi bi-hourglass-split"></i>
                                </span>
                                <div class="proposal-panel-copy">
                                    <h2 class="proposal-panel-title">{{ $infoKelompok['progres']['judul'] }}</h2>
                                    <p class="proposal-panel-desc">{{ $infoKelompok['progres']['deskripsi'] }}</p>
                                </div>
                                <div class="proposal-panel-meta">
                                    <span class="proposal-panel-count">{{ $jumlahGrup($grup['progres']) }} proposal</span>
                                    <span class="proposal-panel-amount">{{ $rupiah($totalRabGrup($grup['progres'])) }}</span>
                                </div>
                            </header>
                            <div class="proposal-panel-body">
                                @include('proposal.partials.daftar', [
                                    'daftarProposal' => $grup['progres'],
                                    'pesanKosong' => 'Belum ada proposal tahun ini yang sedang diproses.',
                                ])
                            </div>
                        </section>
                    @endif

                    @if ($tampilkanMendatang)
                        <section class="proposal-panel is-mendatang" id="proposal-mendatang" role="tabpanel"
                                 aria-labelledby="tab-mendatang" tabindex="0" @if ($tabAwal !== 'mendatang') hidden @endif>
                            <header class="proposal-panel-head">
                                <span class="proposal-panel-icon" aria-hidden="true">
                                    <i class="bi bi-calendar-plus"></i>
                                </span>
                                <div class="proposal-panel-copy">
                                    <h2 class="proposal-panel-title">Rencana {{ $tahunMendatang[0] }}&ndash;{{ $tahunMendatang[1] }}</h2>
                                    <p class="proposal-panel-desc">{{ $infoKelompok['mendatang']['deskripsi'] }}</p>
                                </div>
                                <div class="proposal-panel-meta">
                                    <span class="proposal-panel-count">{{ $jumlahGrup($grup['mendatang']) }} proposal</span>
                                    <span class="proposal-panel-amount">{{ $rupiah($totalRabGrup($grup['mendatang'])) }}</span>
                                </div>
                            </header>
                            <div class="proposal-panel-body">
                                @if ($mendatangPerTahun->count() > 1)
                                    <div class="proposal-year-filter" role="group" aria-label="Filter tahun rencana"
                                         data-filter-key="mendatang">
                                        <button type="button" class="proposal-year-button is-active"
                                                data-tahun-filter="semua" aria-pressed="true">
                                            Semua Tahun
                                            <span class="proposal-year-button-count">{{ $jumlahGrup($grup['mendatang']) }}</span>
                                        </button>
                                        @foreach ($mendatangPerTahun as $tahun => $daftarTahun)
                                            <button type="button" class="proposal-year-button"
                                                    data-tahun-filter="{{ $tahun }}" aria-pressed="false"
                                                    aria-controls="tahun-mendatang-{{ $tahun }}"
                                                    title="{{ $rupiah($totalRabGrup($daftarTahun)) }}">
                                                Tahun {{ $tahun }}
                                                <span class="proposal-year-button-count">{{ $jumlahGrup($daftarTahun) }}</span>
                                            </button>
                                        @endforeach
                                    </div>
                                @endif
                                @forelse ($mendatangPerTahun as $tahun => $daftarTahun)
                                    <section class="proposal-year" data-tahun-mendatang="{{ $tahun }}"
                                             aria-labelledby="tahun-mendatang-{{ $tahun }}">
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
                        </section>
                    @endif

                    @if ($tampilkanRealisasi)
                        <section class="proposal-panel is-realisasi" id="proposal-realisasi" role="tabpanel"
                                 aria-labelledby="tab-realisasi" tabindex="0" @if ($tabAwal !== 'realisasi') hidden @endif>
                            <header class="proposal-panel-head">
                                <span class="proposal-panel-icon" aria-hidden="true">
                                    <i class="bi bi-clipboard-check"></i>
                                </span>
                                <div class="proposal-panel-copy">
                                    <h2 class="proposal-panel-title">Realisasi {{ $tahunAwal }}&ndash;{{ $tahunAkhirRealisasi }}</h2>
                                    <p class="proposal-panel-desc">{{ $infoKelompok['realisasi']['deskripsi'] }}</p>
                                </div>
                                <div class="proposal-panel-meta">
                                    <span class="proposal-panel-count">{{ $jumlahGrup($grup['realisasi']) }} proposal</span>
                                    <span class="proposal-panel-amount">{{ $rupiah($totalRealisasiGrup($grup['realisasi'])) }}</span>
                                </div>
                            </header>
                            <div class="proposal-panel-body">
                                @if ($realisasiPerTahun->count() > 1)
                                    <div class="proposal-year-filter" role="group" aria-label="Filter tahun realisasi"
                                         data-filter-key="realisasi">
                                        <button type="button" class="proposal-year-button is-active"
                                                data-tahun-filter="semua" aria-pressed="true">
                                            Semua Tahun
                                            <span class="proposal-year-button-count">{{ $jumlahGrup($grup['realisasi']) }}</span>
                                        </button>
                                        @foreach ($realisasiPerTahun as $tahun => $daftarTahun)
                                            <button type="button" class="proposal-year-button"
                                                    data-tahun-filter="{{ $tahun }}" aria-pressed="false"
                                                    aria-controls="tahun-realisasi-{{ $tahun }}"
                                                    title="{{ $rupiah($totalRealisasiGrup($daftarTahun)) }}">
                                                Tahun {{ $tahun }}
                                                <span class="proposal-year-button-count">{{ $jumlahGrup($daftarTahun) }}</span>
                                            </button>
                                        @endforeach
                                    </div>
                                @endif
                                @forelse ($realisasiPerTahun as $tahun => $daftarTahun)
                                    <section class="proposal-year" id="tahun-realisasi-{{ $tahun }}"
                                             data-tahun-realisasi="{{ $tahun }}"
                                             aria-labelledby="judul-tahun-realisasi-{{ $tahun }}">
                                        <header class="proposal-year-head">
                                            <div class="proposal-year-main">
                                                <h3 class="proposal-year-pill" id="judul-tahun-realisasi-{{ $tahun }}">
                                                    <i class="bi bi-calendar3" aria-hidden="true"></i>
                                                    Tahun {{ $tahun }}
                                                </h3>
                                                <span class="proposal-year-count">{{ $jumlahGrup($daftarTahun) }} proposal</span>
                                            </div>
                                            <span class="proposal-year-amount">{{ $rupiah($totalRealisasiGrup($daftarTahun)) }}</span>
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
                        </section>
                    @endif
                </div>
            @endif

            <p class="proposal-note">
                <i class="bi bi-info-circle" aria-hidden="true"></i>
                <span>Data proposal ditampilkan dari database dan masih berupa placeholder (ilustrasi). Gunakan tombol <strong>Input Proposal</strong> untuk menambah data baru atau tautan <strong>Lihat detail</strong> untuk membuka rinciannya.</span>
            </p>
        </div>
    </div>

    @push('scripts')
        <script>
            (function () {
                const tablist = document.querySelector('.proposal-tabs');
                if (!tablist) {
                    return;
                }

                const tabs = Array.from(tablist.querySelectorAll('[role="tab"]'));

                const activate = function (tab, focus) {
                    tabs.forEach(function (item) {
                        const selected = item === tab;
                        item.classList.toggle('is-active', selected);
                        item.setAttribute('aria-selected', selected ? 'true' : 'false');
                        item.setAttribute('tabindex', selected ? '0' : '-1');

                        const panel = document.getElementById(item.getAttribute('aria-controls'));
                        if (panel) {
                            panel.hidden = !selected;
                        }
                    });

                    if (focus) {
                        tab.focus();
                    }
                };

                tabs.forEach(function (tab) {
                    tab.addEventListener('click', function () {
                        activate(tab, false);
                    });

                    tab.addEventListener('keydown', function (event) {
                        const index = tabs.indexOf(tab);
                        let next = null;

                        if (event.key === 'ArrowRight') {
                            next = tabs[(index + 1) % tabs.length];
                        } else if (event.key === 'ArrowLeft') {
                            next = tabs[(index - 1 + tabs.length) % tabs.length];
                        } else if (event.key === 'Home') {
                            next = tabs[0];
                        } else if (event.key === 'End') {
                            next = tabs[tabs.length - 1];
                        }

                        if (next) {
                            event.preventDefault();
                            activate(next, true);
                        }
                    });
                });
            })();
            (function () {
                const filters = Array.from(document.querySelectorAll('.proposal-year-filter[data-filter-key]'));

                filters.forEach(function (filter) {
                    const key = filter.getAttribute('data-filter-key');
                    const scope = filter.closest('[role="tabpanel"]') || document;
                    const buttons = Array.from(filter.querySelectorAll('[data-tahun-filter]'));
                    const tahunSections = Array.from(scope.querySelectorAll('[data-tahun-' + key + ']'));

                    const activate = function (button) {
                        const target = button.getAttribute('data-tahun-filter');

                        buttons.forEach(function (item) {
                            const active = item === button;
                            item.classList.toggle('is-active', active);
                            item.setAttribute('aria-pressed', active ? 'true' : 'false');
                        });

                        tahunSections.forEach(function (section) {
                            const cocok = target === 'semua'
                                || section.getAttribute('data-tahun-' + key) === target;
                            section.hidden = !cocok;
                        });
                    };

                    buttons.forEach(function (button) {
                        button.addEventListener('click', function () {
                            activate(button);
                        });
                    });
                });
            })();
            (function () {
                const wadah = document.querySelector('[data-export]');
                if (!wadah) {
                    return;
                }

                const tombol = wadah.querySelector('.proposal-export-toggle');
                const menu = wadah.querySelector('.proposal-export-menu');
                const tautan = Array.from(wadah.querySelectorAll('a[data-format]'));

                const aturMenu = function (terbuka) {
                    menu.hidden = !terbuka;
                    tombol.setAttribute('aria-expanded', terbuka ? 'true' : 'false');
                };

                tombol.addEventListener('click', function () {
                    aturMenu(menu.hidden);
                });

                document.addEventListener('click', function (event) {
                    if (!wadah.contains(event.target)) {
                        aturMenu(false);
                    }
                });

                document.addEventListener('keydown', function (event) {
                    if (event.key === 'Escape' && !menu.hidden) {
                        aturMenu(false);
                        tombol.focus();
                    }
                });

                const perbaruiTautan = function () {
                    const tab = document.querySelector('.proposal-tabs [role="tab"][aria-selected="true"]');
                    if (!tab) {
                        return;
                    }

                    const panel = document.getElementById(tab.getAttribute('aria-controls'));
                    const kategori = tab.id.replace(/^tab-/, '');
                    const tombolTahun = panel
                        ? panel.querySelector('.proposal-year-filter [data-tahun-filter][aria-pressed="true"]')
                        : null;
                    const nilaiTahun = tombolTahun ? tombolTahun.getAttribute('data-tahun-filter') : 'semua';
                    const tahun = nilaiTahun && nilaiTahun !== 'semua' ? nilaiTahun : null;

                    tautan.forEach(function (link) {
                        const url = new URL(link.getAttribute('href'), window.location.origin);
                        url.searchParams.set('kategori', kategori);

                        if (tahun) {
                            url.searchParams.set('tahun', tahun);
                        } else {
                            url.searchParams.delete('tahun');
                        }

                        link.setAttribute('href', url.toString());
                    });
                };

                document.addEventListener('click', function (event) {
                    if (event.target.closest('.proposal-tab, .proposal-year-button')) {
                        perbaruiTautan();
                    }
                });

                document.addEventListener('keydown', function (event) {
                    if (event.target.closest('.proposal-tab')
                        && ['ArrowRight', 'ArrowLeft', 'Home', 'End'].includes(event.key)) {
                        perbaruiTautan();
                    }
                });

                perbaruiTautan();
            })();
        </script>
    @endpush
@endsection
