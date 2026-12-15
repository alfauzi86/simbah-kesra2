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

        $maksDanaKecamatan = max(1, ...array_values(array_map(fn (array $item): int => $item['dana'], $sebaranKecamatan)));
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
                    <form method="GET" action="{{ route('dashboard') }}" class="header-filter">
                        <label class="filter-label" for="tahun">Tahun anggaran</label>
                        <span class="year-control">
                            <i class="bi bi-funnel" aria-hidden="true"></i>
                            <select id="tahun" name="tahun" class="form-select year-select" data-auto-submit>
                                @foreach ($tahunTersedia as $tahunOpsi)
                                    <option value="{{ $tahunOpsi }}" @selected($tahunOpsi === $tahun)>{{ $tahunOpsi }}</option>
                                @endforeach
                            </select>
                        </span>
                        <button type="submit" class="year-submit">Tampilkan</button>
                    </form>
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
                            <p class="stat-detail">Rencana {{ $tahunRencana[0] }} &amp; {{ $tahunRencana[1] }}</p>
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
                                <h2>Rencana 2 Tahun ke Depan</h2>
                                <p>Proposal dan RAB tahun {{ $tahunRencana[0] }} &amp; {{ $tahunRencana[1] }}.</p>
                            </div>
                        </div>
                        <div class="chart-body">
                            <canvas id="chartRencana" role="img" aria-label="Grafik donat RAB rencana dua tahun ke depan"></canvas>
                        </div>
                    </section>
                </div>
            </div>

            <div class="row g-3 mt-1">
                <div class="col-12 col-lg-6 col-xl-4">
                    <section class="panel-card h-100">
                        <div class="panel-head">
                            <div>
                                <h2>Progres Penyaluran</h2>
                                <p>Realisasi pencairan dana hibah tahun {{ $tahun }}.</p>
                            </div>
                        </div>
                        <div class="panel-body">
                            <div class="progress-summary">
                                <span class="progress-value">{{ $progres['tersalurkan']['persen'] }}%</span>
                                <span class="progress-caption">
                                    {{ $ringkas($progres['tersalurkan']['dana']) }} dari {{ $ringkas($progres['totalDana']) }}
                                </span>
                            </div>
                            <div class="progress-track" role="progressbar"
                                 aria-label="Persentase dana tersalurkan tahun {{ $tahun }}"
                                 aria-valuenow="{{ $progres['tersalurkan']['persen'] }}" aria-valuemin="0" aria-valuemax="100">
                                <span class="progress-fill" style="width: {{ $progres['tersalurkan']['persen'] }}%"></span>
                            </div>
                            <ul class="status-list">
                                <li>
                                    <span class="status-badge is-success">Tersalurkan</span>
                                    <span class="status-meta">
                                        {{ $progres['tersalurkan']['kegiatan'] }} kegiatan &middot;
                                        {{ $progres['tersalurkan']['lembaga'] }} lembaga
                                    </span>
                                    <span class="amount">{{ $rupiah($progres['tersalurkan']['dana']) }}</span>
                                </li>
                                <li>
                                    <span class="status-badge is-warning">Proses Pencairan</span>
                                    <span class="status-meta">
                                        {{ $progres['proses']['kegiatan'] }} kegiatan &middot;
                                        {{ $progres['proses']['lembaga'] }} lembaga
                                    </span>
                                    <span class="amount">{{ $rupiah($progres['proses']['dana']) }}</span>
                                </li>
                            </ul>
                            <p class="panel-note">
                                <i class="bi bi-info-circle" aria-hidden="true"></i>
                                {{ number_format($progres['totalKegiatan'], 0, ',', '.') }} kegiatan penyaluran tercatat pada tahun {{ $tahun }}.
                            </p>
                        </div>
                    </section>
                </div>

                <div class="col-12 col-lg-6 col-xl-4">
                    <section class="panel-card h-100">
                        <div class="panel-head">
                            <div>
                                <h2>Komposisi Jenis Lembaga</h2>
                                <p>Porsi alokasi dana menurut jenis lembaga tahun {{ $tahun }}.</p>
                            </div>
                        </div>
                        <div class="chart-body">
                            <canvas id="chartJenis" role="img" aria-label="Grafik donat porsi alokasi dana per jenis lembaga"></canvas>
                        </div>
                    </section>
                </div>

                <div class="col-12 col-xl-4">
                    <section class="panel-card h-100">
                        <div class="panel-head">
                            <div>
                                <h2>Sebaran per Kecamatan</h2>
                                <p>Alokasi dana menurut kecamatan penerima tahun {{ $tahun }}.</p>
                            </div>
                        </div>
                        <div class="panel-body">
                            <ul class="bar-list">
                                @forelse ($sebaranKecamatan as $kecamatan => $item)
                                    <li class="bar-row is-compact">
                                        <div class="bar-main">
                                            <div class="bar-label">
                                                <span class="bar-name">{{ $kecamatan }}</span>
                                                <span class="bar-value">{{ $item['jumlah'] }} lembaga &middot; {{ $ringkas($item['dana']) }}</span>
                                            </div>
                                            <div class="bar-track">
                                                <span class="bar-fill is-gold" style="width: {{ (int) round($item['dana'] / $maksDanaKecamatan * 100) }}%"></span>
                                            </div>
                                        </div>
                                    </li>
                                @empty
                                    <li class="bar-empty">Belum ada data kecamatan untuk tahun ini.</li>
                                @endforelse
                            </ul>
                        </div>
                    </section>
                </div>
            </div>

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
            const rencanaCanvas = document.getElementById('chartRencana');
            const jenisCanvas = document.getElementById('chartJenis');

            if (!dataElement || !trendCanvas || !rencanaCanvas || !jenisCanvas) {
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

            const totalRab = chartData.rencana.reduce(function (jumlah, item) {
                return jumlah + item.rab;
            }, 0);

            const ringkasRupiah = function (nilai) {
                if (nilai >= 1_000_000_000) {
                    return 'Rp ' + (nilai / 1_000_000_000).toLocaleString('id-ID', { maximumFractionDigits: 1 }) + ' M';
                }

                return 'Rp ' + (nilai / 1_000_000).toLocaleString('id-ID', { maximumFractionDigits: 0 }) + ' jt';
            };

            new Chart(rencanaCanvas, {
                type: 'doughnut',
                data: {
                    labels: chartData.rencana.map(function (item) {
                        return String(item.tahun);
                    }),
                    datasets: [{
                        data: chartData.rencana.map(function (item) {
                            return item.rab;
                        }),
                        backgroundColor: ['#0b3b60', '#c9a227'],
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
                                padding: 12,
                                font: { size: 11 },
                                generateLabels: function (chart) {
                                    return chart.data.labels.map(function (label, index) {
                                        const item = chartData.rencana[index];

                                        return {
                                            text: label + ' · ' + item.proposal + ' proposal · ' + ringkasRupiah(item.rab),
                                            fillStyle: chart.data.datasets[0].backgroundColor[index],
                                            strokeStyle: chart.data.datasets[0].backgroundColor[index],
                                            lineWidth: 0,
                                            pointStyle: 'rectRounded',
                                            hidden: false,
                                            index: index,
                                        };
                                    });
                                },
                            },
                        },
                        tooltip: {
                            callbacks: {
                                label: function (context) {
                                    const item = chartData.rencana[context.dataIndex];
                                    const persen = totalRab > 0
                                        ? (item.rab / totalRab * 100).toLocaleString('id-ID', { maximumFractionDigits: 1 })
                                        : '0';

                                    return ' Tahun ' + item.tahun + ': ' + rupiah.format(item.rab)
                                        + ' (' + persen + '%) · ' + item.proposal + ' proposal';
                                },
                            },
                        },
                    },
                },
            });

            new Chart(jenisCanvas, {
                type: 'doughnut',
                data: {
                    labels: chartData.jenisLabels,
                    datasets: [{
                        data: chartData.jenisData,
                        backgroundColor: [
                            '#0b3b60', '#146c94', '#2c7a7b', '#3f8f8a', '#c9a227',
                            '#d8b545', '#7b8fa3', '#a65d2e', '#5d7fa3',
                        ],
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
                                padding: 12,
                                font: { size: 11 },
                            },
                        },
                        tooltip: {
                            callbacks: {
                                label: function (context) {
                                    const total = context.dataset.data.reduce(function (jumlah, nilai) {
                                        return jumlah + nilai;
                                    }, 0);
                                    const persen = total > 0
                                        ? (context.parsed / total * 100).toLocaleString('id-ID', { maximumFractionDigits: 1 })
                                        : '0';

                                    return ' ' + context.label + ': ' + rupiah.format(context.parsed) + ' (' + persen + '%)';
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
            document.querySelectorAll('select[data-auto-submit]').forEach(function (select) {
                select.addEventListener('change', function () {
                    if (select.form) {
                        select.form.requestSubmit();
                    }
                });
            });
        })();
    </script>
@endpush
