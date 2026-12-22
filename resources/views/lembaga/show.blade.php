@extends('layouts.app')

@section('title', 'Detail Lembaga')

@push('styles')
    <link href="{{ asset('css/proposal.css') }}" rel="stylesheet">
    <link href="{{ asset('css/lembaga.css') }}" rel="stylesheet">
@endpush

@section('content')
    @php
        $rupiah = fn (int $nominal): string => 'Rp '.number_format($nominal, 0, ',', '.');

        $statusClass = fn (string $status): string => \App\Models\Proposal::kelasProgres($status);

        $tanggalPanjang = fn ($tanggal): string => blank($tanggal)
            ? '—'
            : \Illuminate\Support\Carbon::parse($tanggal)->locale('id')->translatedFormat('d F Y');

        $tanggalSingkat = fn ($tanggal): string => blank($tanggal)
            ? '—'
            : \Illuminate\Support\Carbon::parse($tanggal)->locale('id')->translatedFormat('d M Y');

        $nomorRekening = $lembaga->nomor_rekening_bank_jatim;
        $rekeningTampil = $nomorRekening
            ? 'Bank Jatim '.trim(chunk_split(preg_replace('/\D/', '', $nomorRekening), 4, ' '))
            : null;
    @endphp

    <div class="page-shell">
        <div class="page-container">
            <nav class="detail-breadcrumb" aria-label="Breadcrumb">
                <ol class="breadcrumb">
                    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Dasbor</a></li>
                    <li class="breadcrumb-item"><a href="{{ route('lembaga.index') }}">Data Lembaga</a></li>
                    <li class="breadcrumb-item active" aria-current="page">Detail Lembaga</li>
                </ol>
            </nav>

            <div class="detail-topbar">
                <a class="back-link" href="{{ route('lembaga.index') }}">
                    <i class="bi bi-arrow-left" aria-hidden="true"></i>
                    Kembali ke Data Lembaga
                </a>
                <span class="proposal-chip">
                    <i class="bi bi-calendar3" aria-hidden="true"></i>
                    Data per {{ $tanggal }}
                </span>
            </div>

            <section class="detail-hero" aria-labelledby="detail-lembaga-title">
                <div class="detail-hero-copy">
                    <p class="detail-eyebrow">Lembaga Pemohon Hibah</p>
                    <h1 id="detail-lembaga-title">{{ $lembaga->nama_lembaga }}</h1>
                    <div class="detail-hero-meta">
                        <span class="detail-meta-item">
                            <i class="bi bi-buildings" aria-hidden="true"></i>
                            {{ $lembaga->jenis }}
                        </span>
                        <span class="detail-meta-item">
                            <i class="bi bi-patch-check" aria-hidden="true"></i>
                            {{ $lembaga->nomor_skt_ijop }}
                        </span>
                    </div>
                </div>
                <div class="detail-hero-status">
                    <span class="detail-status-label">Jumlah proposal</span>
                    <span class="detail-hero-percent">{{ $jumlahProposal }} proposal</span>
                </div>
            </section>

            <div class="detail-grid">
                <div class="detail-col-main">
                    <section class="detail-card" aria-labelledby="identitas-lembaga-title">
                        <header class="detail-card-head">
                            <span class="detail-card-icon" aria-hidden="true">
                                <i class="bi bi-buildings"></i>
                            </span>
                            <div>
                                <h2 id="identitas-lembaga-title">Identitas Lembaga</h2>
                                <p>Data lembaga dan kontak pengurus yang terdaftar.</p>
                            </div>
                        </header>

                        <dl class="detail-fields">
                            <div class="detail-field is-wide">
                                <dt><i class="bi bi-patch-check" aria-hidden="true"></i> Nomor SKT/IJOP</dt>
                                <dd class="doc-number">{{ $lembaga->nomor_skt_ijop }}</dd>
                            </div>
                            <div class="detail-field is-wide">
                                <dt><i class="bi bi-building" aria-hidden="true"></i> Nama Lembaga</dt>
                                <dd>{{ $lembaga->nama_lembaga }}</dd>
                            </div>
                            <div class="detail-field">
                                <dt><i class="bi bi-tags" aria-hidden="true"></i> Jenis Lembaga</dt>
                                <dd>{{ $lembaga->jenis }}</dd>
                            </div>
                            <div class="detail-field">
                                <dt><i class="bi bi-person-badge" aria-hidden="true"></i> Ketua Lembaga</dt>
                                <dd>{{ $lembaga->ketua }}</dd>
                            </div>
                            <div class="detail-field">
                                <dt><i class="bi bi-telephone" aria-hidden="true"></i> Nomor HP</dt>
                                <dd>{{ $lembaga->nomor_hp ?: '—' }}</dd>
                            </div>
                            <div class="detail-field">
                                <dt><i class="bi bi-geo-alt" aria-hidden="true"></i> Alamat</dt>
                                <dd>{{ $lembaga->alamat }}</dd>
                            </div>
                            <div class="detail-field">
                                <dt><i class="bi bi-houses" aria-hidden="true"></i> Desa</dt>
                                <dd>{{ filled($lembaga->desa) ? $lembaga->desa : '—' }}</dd>
                            </div>
                            <div class="detail-field">
                                <dt><i class="bi bi-map" aria-hidden="true"></i> Kecamatan</dt>
                                <dd>{{ $lembaga->kecamatan }}</dd>
                            </div>
                            <div class="detail-field is-wide">
                                <dt><i class="bi bi-credit-card" aria-hidden="true"></i> Nomor Rekening Bank Jatim</dt>
                                <dd class="doc-number">{{ $rekeningTampil ?: 'Belum diisi' }}</dd>
                            </div>
                        </dl>
                    </section>
                </div>

                <aside class="detail-col-side">
                    <section class="detail-card detail-summary" aria-labelledby="ringkasan-lembaga-title">
                        <header class="detail-card-head">
                            <span class="detail-card-icon" aria-hidden="true">
                                <i class="bi bi-cash-coin"></i>
                            </span>
                            <div>
                                <h2 id="ringkasan-lembaga-title">Ringkasan Proposal</h2>
                                <p>Akumulasi proposal dan nilai RAB milik lembaga.</p>
                            </div>
                        </header>

                        <div class="detail-amount">
                            <span>Total Nilai RAB</span>
                            <strong>{{ $rupiah($totalRab) }}</strong>
                        </div>

                        <dl class="detail-fields detail-fields-single">
                            <div class="detail-field">
                                <dt><i class="bi bi-file-earmark-text" aria-hidden="true"></i> Jumlah Proposal</dt>
                                <dd>{{ $jumlahProposal }} proposal</dd>
                            </div>
                            <div class="detail-field">
                                <dt><i class="bi bi-check2-circle" aria-hidden="true"></i> Realisasi</dt>
                                <dd>{{ $jumlahRealisasi }} proposal &middot; {{ $rupiah($totalRealisasi) }}</dd>
                            </div>
                            <div class="detail-field">
                                <dt><i class="bi bi-hourglass-split" aria-hidden="true"></i> Masih Diproses</dt>
                                <dd>{{ $jumlahDiproses }} proposal</dd>
                            </div>
                            <div class="detail-field">
                                <dt><i class="bi bi-clock-history" aria-hidden="true"></i> Proposal Terakhir</dt>
                                <dd>
                                    @if ($proposalTerakhir)
                                        {{ $proposalTerakhir->nomor_proposal }}
                                        <br>
                                        <span class="lembaga-muted">Masuk {{ $tanggalPanjang($proposalTerakhir->tanggal_masuk) }}</span>
                                    @else
                                        —
                                    @endif
                                </dd>
                            </div>
                        </dl>
                    </section>
                </aside>
            </div>

            <section class="detail-card lembaga-history-card" aria-labelledby="riwayat-proposal-title">
                <header class="detail-card-head">
                    <span class="detail-card-icon" aria-hidden="true">
                        <i class="bi bi-clock-history"></i>
                    </span>
                    <div>
                        <h2 id="riwayat-proposal-title">Riwayat Proposal</h2>
                        <p>Seluruh proposal yang pernah diajukan oleh lembaga ini, diurutkan dari yang terbaru.</p>
                    </div>
                </header>

                @if ($proposals->isEmpty())
                    <div class="proposal-empty">
                        <i class="bi bi-inbox" aria-hidden="true"></i>
                        <p>Belum ada proposal yang tercatat untuk lembaga ini.</p>
                    </div>
                @else
                    {{-- Tabel untuk layar besar --}}
                    <div class="d-none d-lg-block">
                        <div class="table-responsive">
                            <table class="table proposal-table lembaga-history-table align-middle mb-0">
                                <caption class="visually-hidden">Riwayat proposal lembaga {{ $lembaga->nama_lembaga }}</caption>
                                <thead>
                                    <tr>
                                        <th scope="col" class="col-no">No</th>
                                        <th scope="col">Nomor Proposal</th>
                                        <th scope="col">Tanggal Proposal</th>
                                        <th scope="col">Tanggal Masuk</th>
                                        <th scope="col">Peruntukan</th>
                                        <th scope="col" class="text-end">Nilai RAB</th>
                                        <th scope="col" class="text-end">Nilai Realisasi</th>
                                        <th scope="col">Progres</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($proposals as $proposal)
                                        <tr data-proposal-id="{{ $proposal->id }}">
                                            <td class="col-no text-muted">{{ $loop->iteration }}</td>
                                            <td>
                                                <span class="doc-number">{{ $proposal->nomor_proposal }}</span>
                                                <a class="lembaga-detail-btn lembaga-name-action"
                                                   href="{{ route('proposal.show', $proposal) }}"
                                                   aria-label="Lihat detail proposal {{ $proposal->nomor_proposal }}">
                                                    Detail Proposal
                                                    <i class="bi bi-arrow-right-short" aria-hidden="true"></i>
                                                </a>
                                            </td>
                                            <td class="lembaga-date">{{ $tanggalSingkat($proposal->tanggal_proposal) }}</td>
                                            <td class="lembaga-date">{{ $tanggalSingkat($proposal->tanggal_masuk) }}</td>
                                            <td class="proposal-use">{{ $proposal->peruntukan }}</td>
                                            <td class="text-end amount">{{ $rupiah($proposal->nilai_rab) }}</td>
                                            <td class="text-end amount" title="{{ $proposal->nilai_realisasi === null ? 'Mengikuti nilai RAB' : 'Nilai realisasi' }}">
                                                {{ $rupiah($proposal->nilaiRealisasiEfektif()) }}
                                            </td>
                                            <td class="proposal-progress">
                                                <span class="status-badge {{ $statusClass($proposal->progres) }}">{{ $proposal->progres }}</span>
                                                <div class="progress-track" role="progressbar"
                                                     aria-label="Progres proposal {{ $proposal->nomor_proposal }}"
                                                     aria-valuenow="{{ $proposal->persen }}"
                                                     aria-valuemin="0" aria-valuemax="100">
                                                    <span class="progress-fill {{ $statusClass($proposal->progres) }}"
                                                          style="width: {{ $proposal->persen }}%"></span>
                                                </div>
                                                <span class="progress-value">{{ $proposal->persen }}%</span>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>

                    {{-- Kartu bertumpuk untuk layar kecil --}}
                    <ul class="lembaga-history-list d-lg-none">
                        @foreach ($proposals as $proposal)
                            <li class="lembaga-history-item" data-proposal-id="{{ $proposal->id }}">
                                <div class="lembaga-history-item-head">
                                    <span class="lembaga-item-index" aria-hidden="true">{{ $loop->iteration }}</span>
                                    <div>
                                        <span class="lembaga-name">{{ $proposal->nomor_proposal }}</span>
                                        <span class="lembaga-history-use">{{ $proposal->peruntukan }}</span>
                                    </div>
                                </div>

                                <dl class="lembaga-fields">
                                    <div>
                                        <dt>Tanggal Proposal</dt>
                                        <dd>{{ $tanggalSingkat($proposal->tanggal_proposal) }}</dd>
                                    </div>
                                    <div>
                                        <dt>Tanggal Masuk</dt>
                                        <dd>{{ $tanggalSingkat($proposal->tanggal_masuk) }}</dd>
                                    </div>
                                    <div>
                                        <dt>Nilai RAB</dt>
                                        <dd class="amount">{{ $rupiah($proposal->nilai_rab) }}</dd>
                                    </div>
                                    <div>
                                        <dt>Nilai Realisasi</dt>
                                        <dd class="amount">{{ $rupiah($proposal->nilaiRealisasiEfektif()) }}</dd>
                                    </div>
                                    <div>
                                        <dt>Progres</dt>
                                        <dd>
                                            <span class="status-badge {{ $statusClass($proposal->progres) }}">{{ $proposal->progres }}</span>
                                        </dd>
                                    </div>
                                </dl>

                                <a class="lembaga-detail-btn lembaga-card-action"
                                   href="{{ route('proposal.show', $proposal) }}"
                                   aria-label="Lihat detail proposal {{ $proposal->nomor_proposal }}">
                                    Detail Proposal
                                    <i class="bi bi-arrow-right-short" aria-hidden="true"></i>
                                </a>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </section>

            <p class="proposal-note">
                <i class="bi bi-info-circle" aria-hidden="true"></i>
                <span>Gunakan tombol <strong>Detail Proposal</strong> pada riwayat untuk membuka rincian masing-masing proposal, atau <strong>Kembali ke Data Lembaga</strong> untuk melihat daftar lembaga lainnya.</span>
            </p>
        </div>
    </div>
@endsection
