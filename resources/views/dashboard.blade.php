@extends('layouts.app')

@section('title', 'Dasbor Hibah')

@push('styles')
    <link href="{{ asset('css/dashboard.css') }}" rel="stylesheet">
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
            'Tersalurkan', 'Disetujui' => 'is-success',
            'Proses Pencairan' => 'is-warning',
            'Verifikasi' => 'is-info',
            default => 'is-neutral',
        };

        $iconKategori = fn (string $kategori): string => match ($kategori) {
            'Keagamaan & Sosial' => 'bi-heart',
            'Sosial Kemanusiaan' => 'bi-bandaid',
            'Kepemudaan' => 'bi-people',
            'Keolahragaan' => 'bi-trophy',
            default => 'bi-building',
        };
    @endphp

    <div class="dashboard">
        <div class="dashboard-container">
            <header class="dashboard-head">
                <div>
                    <p class="dashboard-eyebrow">Bagian Kesejahteraan Rakyat</p>
                    <h1>Dasbor Hibah</h1>
                    <p class="dashboard-subtitle">
                        Rekapitulasi penerima hibah Kabupaten Kediri tahun {{ $tahunAwal }}&ndash;{{ $tahunBerjalan }}.
                    </p>
                </div>
                <div class="dashboard-meta">
                    <span class="meta-chip">
                        <i class="bi bi-calendar3" aria-hidden="true"></i>
                        Data per {{ $tanggal }}
                    </span>
                </div>
            </header>

            <div class="row g-3">
                <div class="col-12 col-sm-6 col-xl-3">
                    <article class="stat-card">
                        <span class="stat-icon" aria-hidden="true"><i class="bi bi-people"></i></span>
                        <div>
                            <p class="stat-label">Penerima Terdaftar</p>
                            <p class="stat-value">{{ number_format($totalPenerima, 0, ',', '.') }}<span class="stat-unit">Lembaga</span></p>
                            <p class="stat-detail">Lembaga penerima hibah</p>
                        </div>
                    </article>
                </div>

                <div class="col-12 col-sm-6 col-xl-3">
                    <article class="stat-card">
                        <span class="stat-icon is-gold" aria-hidden="true"><i class="bi bi-journal-check"></i></span>
                        <div>
                            <p class="stat-label">Total Penyaluran</p>
                            <p class="stat-value">{{ number_format($totalPenyaluran, 0, ',', '.') }}<span class="stat-unit">Kegiatan</span></p>
                            <p class="stat-detail">Sejak {{ $tahunAwal }} hingga {{ $tahunBerjalan }}</p>
                        </div>
                    </article>
                </div>

                <div class="col-12 col-sm-6 col-xl-3">
                    <article class="stat-card">
                        <span class="stat-icon is-teal" aria-hidden="true"><i class="bi bi-cash-stack"></i></span>
                        <div>
                            <p class="stat-label">Total Dana Hibah</p>
                            <p class="stat-value" title="{{ $rupiah($totalDana) }}">{{ $ringkas($totalDana) }}</p>
                            <p class="stat-detail">{{ $rupiah($totalDana) }}</p>
                        </div>
                    </article>
                </div>

                <div class="col-12 col-sm-6 col-xl-3">
                    <article class="stat-card">
                        <span class="stat-icon is-slate" aria-hidden="true"><i class="bi bi-clipboard2-check"></i></span>
                        <div>
                            <p class="stat-label">Calon Penerima</p>
                            <p class="stat-value">{{ number_format($totalCalon, 0, ',', '.') }}<span class="stat-unit">Usulan</span></p>
                            <p class="stat-detail">Perencanaan {{ $tahunCalon[0] }} &amp; {{ $tahunCalon[1] }}</p>
                        </div>
                    </article>
                </div>
            </div>

            <div class="row g-3 mt-1">
                <div class="col-12 col-xl-8">
                    <section class="panel-card h-100">
                        <div class="panel-head">
                            <div>
                                <h2>Tren Dana Hibah</h2>
                                <p>Realisasi anggaran hibah per tahun ({{ $tahunAwal }}&ndash;{{ $tahunBerjalan }}).</p>
                            </div>
                        </div>
                        <div class="chart-body">
                            <canvas id="chartTren" role="img" aria-label="Grafik batang tren dana hibah per tahun"></canvas>
                        </div>
                    </section>
                </div>

                <div class="col-12 col-xl-4">
                    <section class="panel-card h-100">
                        <div class="panel-head">
                            <div>
                                <h2>Komposisi Kategori</h2>
                                <p>Jumlah penyaluran menurut kategori penerima.</p>
                            </div>
                        </div>
                        <div class="chart-body">
                            <canvas id="chartKategori" role="img" aria-label="Grafik donat komposisi penyaluran per kategori"></canvas>
                        </div>
                    </section>
                </div>
            </div>

            <section class="panel-card recipients-card mt-3" id="daftar-penerima">
                <div class="panel-head recipients-head">
                    <div>
                        <h2>Daftar Penerima Hibah</h2>
                        <p>
                            Tahun {{ $tahun }} &middot;
                            {{ number_format($penerima->count(), 0, ',', '.') }} penerima &middot;
                            {{ $rupiah($totalDanaTahun) }}
                        </p>
                    </div>
                    <div class="recipients-tools">
                        <form method="GET" action="{{ route('dashboard').'#daftar-penerima' }}" class="year-filter">
                            <label class="visually-hidden" for="tahun">Tahun anggaran</label>
                            <span class="year-control">
                                <i class="bi bi-calendar3" aria-hidden="true"></i>
                                <select id="tahun" name="tahun" class="form-select year-select" data-auto-submit>
                                    @foreach ($tahunTersedia as $tahunOpsi)
                                        <option value="{{ $tahunOpsi }}" @selected($tahunOpsi === $tahun)>{{ $tahunOpsi }}</option>
                                    @endforeach
                                </select>
                            </span>
                            <button type="submit" class="year-submit">Tampilkan</button>
                        </form>

                        <div class="recipient-search">
                            <div class="search-field">
                                <i class="bi bi-search" aria-hidden="true"></i>
                                <label class="visually-hidden" for="pencarianPenerima">Cari penerima hibah</label>
                                <input type="search" id="pencarianPenerima" class="search-input"
                                       placeholder="Cari nama, jenis, atau kecamatan&hellip;"
                                       autocomplete="off" aria-controls="tabel-penerima"
                                       data-search-target="tabel-penerima"
                                       data-count-target="jumlah-penerima" data-count-label="penerima">
                            </div>
                            <span class="search-count" id="jumlah-penerima" aria-live="polite">
                                {{ $penerima->count() }} penerima
                            </span>
                        </div>
                    </div>
                </div>

                <div class="table-responsive">
                    <table class="table hibah-table align-middle mb-0" id="tabel-penerima">
                        <caption class="visually-hidden">Daftar penerima hibah tahun {{ $tahun }}</caption>
                        <thead>
                            <tr>
                                <th scope="col" class="col-no">No</th>
                                <th scope="col">Penerima</th>
                                <th scope="col">Jenis</th>
                                <th scope="col">Kategori</th>
                                <th scope="col" class="text-end">Nominal</th>
                                <th scope="col" class="text-end">Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($penerima as $index => $item)
                                <tr data-search="{{ $item['nama'].' '.$item['jenis'].' '.$item['kategori'].' '.$item['kecamatan'].' '.$item['status'] }}">
                                    <td class="col-no text-muted">{{ $index + 1 }}</td>
                                    <td>
                                        <span class="recipient-name">{{ $item['nama'] }}</span>
                                        <span class="recipient-loc">{{ $item['kecamatan'] }}</span>
                                    </td>
                                    <td>{{ $item['jenis'] }}</td>
                                    <td><span class="category-pill">{{ $item['kategori'] }}</span></td>
                                    <td class="text-end amount">{{ $rupiah($item['dana']) }}</td>
                                    <td class="text-end">
                                        <span class="status-badge {{ $statusClass($item['status']) }}">{{ $item['status'] }}</span>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6">
                                        <div class="empty-state">
                                            <i class="bi bi-inbox" aria-hidden="true"></i>
                                            Belum ada data penerima untuk tahun ini.
                                        </div>
                                    </td>
                                </tr>
                            @endforelse
                            <tr data-search-empty hidden>
                                <td colspan="6">
                                    <div class="empty-state">
                                        <i class="bi bi-search" aria-hidden="true"></i>
                                        Tidak ada penerima yang cocok dengan pencarian.
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </section>

            <section class="candidates">
                <div class="section-head">
                    <div>
                        <p class="dashboard-eyebrow">Perencanaan</p>
                        <h2>Calon Penerima Hibah {{ $tahunCalon[0] }}&ndash;{{ $tahunCalon[1] }}</h2>
                    </div>
                    <span class="meta-chip">
                        <i class="bi bi-hourglass-split" aria-hidden="true"></i>
                        Tahap usulan &amp; verifikasi
                    </span>
                </div>

                <div class="row g-3">
                    @foreach ($calonPerTahun as $tahunUsulan => $daftarCalon)
                        <div class="col-12 col-lg-6">
                            <article class="panel-card candidate-card h-100">
                                <div class="candidate-head">
                                    <h3>Tahun {{ $tahunUsulan }}</h3>
                                    <span>
                                        {{ $daftarCalon->count() }} calon &middot;
                                        {{ $rupiah($totalDanaCalon[$tahunUsulan]) }}
                                    </span>
                                </div>
                                <div class="candidate-toolbar">
                                    <div class="search-field">
                                        <i class="bi bi-search" aria-hidden="true"></i>
                                        <label class="visually-hidden" for="pencarianCalon{{ $tahunUsulan }}">Cari calon penerima {{ $tahunUsulan }}</label>
                                        <input type="search" id="pencarianCalon{{ $tahunUsulan }}" class="search-input"
                                               placeholder="Cari calon {{ $tahunUsulan }}&hellip;"
                                               autocomplete="off" aria-controls="calon-{{ $tahunUsulan }}"
                                               data-search-target="calon-{{ $tahunUsulan }}"
                                               data-count-target="jumlah-calon-{{ $tahunUsulan }}" data-count-label="calon">
                                    </div>
                                    <span class="search-count" id="jumlah-calon-{{ $tahunUsulan }}" aria-live="polite">
                                        {{ $daftarCalon->count() }} calon
                                    </span>
                                </div>
                                <ul class="candidate-list" id="calon-{{ $tahunUsulan }}">
                                    @foreach ($daftarCalon as $calon)
                                        <li data-search="{{ $calon['nama'].' '.$calon['jenis'].' '.$calon['kategori'].' '.$calon['kecamatan'].' '.$calon['status'] }}">
                                            <span class="candidate-mark" aria-hidden="true">
                                                <i class="bi {{ $iconKategori($calon['kategori']) }}"></i>
                                            </span>
                                            <div class="candidate-info">
                                                <span class="name">{{ $calon['nama'] }}</span>
                                                <span class="meta">{{ $calon['jenis'] }} &middot; {{ $calon['kecamatan'] }}</span>
                                            </div>
                                            <div class="candidate-side">
                                                <span class="amount">{{ $rupiah($calon['dana']) }}</span>
                                                <span class="status-badge {{ $statusClass($calon['status']) }}">{{ $calon['status'] }}</span>
                                            </div>
                                        </li>
                                    @endforeach
                                    <li class="candidate-empty" data-search-empty hidden>
                                        <i class="bi bi-search" aria-hidden="true"></i>
                                        Tidak ada calon yang cocok dengan pencarian.
                                    </li>
                                </ul>
                            </article>
                        </div>
                    @endforeach
                </div>
            </section>

            <p class="data-note">
                <i class="bi bi-info-circle" aria-hidden="true"></i>
                <span>Data pada dasbor ini masih berupa placeholder (ilustrasi). Angka dan daftar penerima akan diperbarui melalui fitur pengelolaan hibah.</span>
            </p>
        </div>
    </div>
@endsection

@push('scripts')
    <script id="hibah-chart-data" type="application/json">{!! json_encode($chart, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) !!}</script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.6.3/dist/chart.umd.min.js"
            integrity="sha384-15+MaZPOQzB6LgzespevqKOM2SRE6r5627BhWsFOtm0OQQS0adbw35Gsmt3mxPVE"
            crossorigin="anonymous"></script>
    <script>
        (function () {
            const dataElement = document.getElementById('hibah-chart-data');
            const trendCanvas = document.getElementById('chartTren');
            const categoryCanvas = document.getElementById('chartKategori');

            if (!dataElement || !trendCanvas || !categoryCanvas) {
                return;
            }

            const chartData = JSON.parse(dataElement.textContent);
            const rupiah = new Intl.NumberFormat('id-ID', {
                style: 'currency',
                currency: 'IDR',
                maximumFractionDigits: 0,
            });

            if (!window.Chart) {
                document.querySelectorAll('.chart-body').forEach(function (element) {
                    element.innerHTML = '<p class="chart-fallback">Grafik tidak dapat dimuat. Periksa koneksi internet Anda.</p>';
                });

                return;
            }

            Chart.defaults.font.family = getComputedStyle(document.body).fontFamily;
            Chart.defaults.color = '#627d98';

            const context = trendCanvas.getContext('2d');
            const gradient = context.createLinearGradient(0, 0, 0, 300);
            gradient.addColorStop(0, '#146c94');
            gradient.addColorStop(1, '#0b3b60');

            new Chart(trendCanvas, {
                type: 'bar',
                data: {
                    labels: chartData.tahun,
                    datasets: [{
                        label: 'Dana hibah',
                        data: chartData.dana,
                        backgroundColor: gradient,
                        hoverBackgroundColor: '#1779a6',
                        borderRadius: 8,
                        maxBarThickness: 54,
                    }],
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { display: false },
                        tooltip: {
                            callbacks: {
                                label: function (context) {
                                    return ' ' + rupiah.format(context.raw);
                                },
                            },
                        },
                    },
                    scales: {
                        x: {
                            grid: { display: false },
                            border: { display: false },
                            ticks: { font: { size: 11, weight: '600' } },
                        },
                        y: {
                            beginAtZero: true,
                            border: { display: false },
                            grid: { color: 'rgba(16, 42, 67, 0.07)' },
                            ticks: {
                                font: { size: 11 },
                                callback: function (value) {
                                    if (value === 0) {
                                        return 'Rp 0';
                                    }

                                    if (value >= 1_000_000_000) {
                                        return 'Rp ' + (value / 1_000_000_000).toLocaleString('id-ID', { maximumFractionDigits: 1 }) + ' M';
                                    }

                                    return 'Rp ' + (value / 1_000_000).toLocaleString('id-ID', { maximumFractionDigits: 0 }) + ' jt';
                                },
                            },
                        },
                    },
                },
            });

            new Chart(categoryCanvas, {
                type: 'doughnut',
                data: {
                    labels: chartData.kategoriLabels,
                    datasets: [{
                        data: chartData.kategoriData,
                        backgroundColor: ['#0b3b60', '#146c94', '#c9a227', '#2c7a7b', '#7b8fa3', '#a65d2e'],
                        borderColor: '#ffffff',
                        borderWidth: 2,
                        hoverOffset: 6,
                    }],
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    cutout: '62%',
                    plugins: {
                        legend: {
                            position: 'bottom',
                            labels: {
                                usePointStyle: true,
                                pointStyle: 'rectRounded',
                                boxWidth: 8,
                                boxHeight: 8,
                                padding: 14,
                                font: { size: 11 },
                            },
                        },
                        tooltip: {
                            callbacks: {
                                label: function (context) {
                                    return ' ' + context.label + ': ' + context.parsed + ' penyaluran';
                                },
                            },
                        },
                    },
                },
            });
        })();
    </script>
    <script>
        (function () {
            const normalize = function (value) {
                return value.toLocaleLowerCase('id-ID').replace(/\s+/g, ' ').trim();
            };

            document.querySelectorAll('select[data-auto-submit]').forEach(function (select) {
                select.addEventListener('change', function () {
                    if (select.form) {
                        select.form.requestSubmit();
                    }
                });
            });

            document.querySelectorAll('input[data-search-target]').forEach(function (input) {
                const target = document.getElementById(input.dataset.searchTarget);

                if (!target) {
                    return;
                }

                const items = Array.from(target.querySelectorAll('[data-search]'));
                const empty = target.querySelector('[data-search-empty]');
                const count = input.dataset.countTarget
                    ? document.getElementById(input.dataset.countTarget)
                    : null;
                const label = input.dataset.countLabel || 'data';

                const update = function () {
                    const terms = normalize(input.value).split(' ').filter(Boolean);
                    let matches = 0;

                    items.forEach(function (item) {
                        const haystack = normalize(item.dataset.search || item.textContent);
                        const visible = terms.every(function (term) {
                            return haystack.includes(term);
                        });

                        item.hidden = !visible;

                        if (visible) {
                            matches += 1;
                        }
                    });

                    if (empty) {
                        empty.hidden = matches !== 0;
                    }

                    if (count) {
                        count.textContent = matches === items.length
                            ? matches + ' ' + label
                            : matches + ' dari ' + items.length + ' ' + label;
                    }
                };

                input.addEventListener('input', update);
                update();
            });
        })();
    </script>
@endpush
