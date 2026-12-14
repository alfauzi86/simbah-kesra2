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
    @endphp

    <div class="page-shell">
        <div class="page-container">
            <header class="page-head">
                <div>
                    <p class="page-eyebrow">Manajemen Hibah</p>
                    <h1 class="page-title">Data Proposal</h1>
                    <p class="page-subtitle">
                        Daftar proposal hibah yang masuk beserta kelengkapan berkas dan progres verifikasinya.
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

            <section class="proposal-card" aria-labelledby="proposal-list-title">
                <div class="proposal-head">
                    <div>
                        <h2 id="proposal-list-title">Daftar Proposal Masuk</h2>
                        <p>
                            @if ($kataKunci !== '')
                                Hasil pencarian &ldquo;{{ $kataKunci }}&rdquo; &middot;
                                <span aria-live="polite">{{ number_format($daftarProposal->count(), 0, ',', '.') }} dari {{ number_format($totalProposal, 0, ',', '.') }} proposal</span> &middot;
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
                        @if ($kataKunci !== '')
                            <a class="search-reset" href="{{ route('proposal.index') }}">Reset</a>
                        @endif
                    </form>
                </div>

                {{-- Tabel untuk layar besar --}}
                <div class="d-none d-lg-block">
                    <div class="table-responsive">
                        <table class="table proposal-table align-middle mb-0">
                            <caption class="visually-hidden">Daftar proposal hibah yang masuk</caption>
                            <thead>
                                <tr>
                                    <th scope="col" class="col-no">No</th>
                                    <th scope="col">Nama Lembaga</th>
                                    <th scope="col">No. SKT/IJOP</th>
                                    <th scope="col">Alamat</th>
                                    <th scope="col">Ketua Lembaga</th>
                                    <th scope="col" class="text-end">Nilai RAB</th>
                                    <th scope="col">Peruntukan</th>
                                    <th scope="col">Progres</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($daftarProposal as $index => $item)
                                    <tr data-proposal-id="{{ $item['nomor_skt_ijop'] }}">
                                        <td class="col-no text-muted">{{ $index + 1 }}</td>
                                        <td>
                                            <span class="lembaga-name">{{ $item['nama_lembaga'] }}</span>
                                            <a class="detail-link" href="{{ route('proposal.show', $item) }}"
                                               aria-label="Lihat detail proposal {{ $item['nama_lembaga'] }}">
                                                Lihat detail
                                                <i class="bi bi-arrow-right-short" aria-hidden="true"></i>
                                            </a>
                                        </td>
                                        <td><span class="doc-number">{{ $item['nomor_skt_ijop'] }}</span></td>
                                        <td class="proposal-address">{{ $item['alamat'] }}, {{ $item['desa'] }}, Kec. {{ $item['kecamatan'] }}</td>
                                        <td>{{ $item['ketua'] }}</td>
                                        <td class="text-end amount">{{ $rupiah($item['nilai_rab']) }}</td>
                                        <td class="proposal-use">{{ $item['peruntukan'] }}</td>
                                        <td class="proposal-progress">
                                            <span class="status-badge {{ $statusClass($item['progres']) }}">{{ $item['progres'] }}</span>
                                            <div class="progress-track" role="progressbar"
                                                 aria-label="Progres {{ $item['nama_lembaga'] }}"
                                                 aria-valuenow="{{ $item['persen'] }}"
                                                 aria-valuemin="0" aria-valuemax="100">
                                                <span class="progress-fill {{ $statusClass($item['progres']) }}"
                                                      style="width: {{ $item['persen'] }}%"></span>
                                            </div>
                                            <span class="progress-value">{{ $item['persen'] }}%</span>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="8" class="proposal-empty">
                                            <i class="bi bi-search" aria-hidden="true"></i>
                                            <p>
                                                @if ($kataKunci !== '')
                                                    Tidak ada proposal yang cocok dengan pencarian &ldquo;{{ $kataKunci }}&rdquo;.
                                                @else
                                                    Belum ada proposal yang masuk.
                                                @endif
                                            </p>
                                            @if ($kataKunci !== '')
                                                <a href="{{ route('proposal.index') }}">Reset pencarian</a>
                                            @endif
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>

                {{-- Kartu bertumpuk untuk layar kecil --}}
                <ul class="proposal-list d-lg-none">
                    @forelse ($daftarProposal as $item)
                        <li class="proposal-item" data-proposal-id="{{ $item['nomor_skt_ijop'] }}">
                            <div class="proposal-item-head">
                                <span class="proposal-item-index" aria-hidden="true">{{ $loop->iteration }}</span>
                                <div>
                                    <span class="lembaga-name">{{ $item['nama_lembaga'] }}</span>
                                    <a class="detail-link" href="{{ route('proposal.show', $item) }}"
                                       aria-label="Lihat detail proposal {{ $item['nama_lembaga'] }}">
                                        Lihat detail
                                        <i class="bi bi-arrow-right-short" aria-hidden="true"></i>
                                    </a>
                                </div>
                            </div>

                            <dl class="proposal-fields">
                                <div>
                                    <dt>No. SKT/IJOP</dt>
                                    <dd class="doc-number">{{ $item['nomor_skt_ijop'] }}</dd>
                                </div>
                                <div>
                                    <dt>Alamat</dt>
                                    <dd>{{ $item['alamat'] }}, {{ $item['desa'] }}, Kec. {{ $item['kecamatan'] }}</dd>
                                </div>
                                <div>
                                    <dt>Ketua Lembaga</dt>
                                    <dd>{{ $item['ketua'] }}</dd>
                                </div>
                                <div>
                                    <dt>Nilai RAB</dt>
                                    <dd class="amount">{{ $rupiah($item['nilai_rab']) }}</dd>
                                </div>
                                <div>
                                    <dt>Peruntukan</dt>
                                    <dd>{{ $item['peruntukan'] }}</dd>
                                </div>
                            </dl>

                            <div class="proposal-item-progress">
                                <span class="status-badge {{ $statusClass($item['progres']) }}">{{ $item['progres'] }}</span>
                                <div class="progress-track" role="progressbar"
                                     aria-label="Progres {{ $item['nama_lembaga'] }}"
                                     aria-valuenow="{{ $item['persen'] }}"
                                     aria-valuemin="0" aria-valuemax="100">
                                    <span class="progress-fill {{ $statusClass($item['progres']) }}"
                                          style="width: {{ $item['persen'] }}%"></span>
                                </div>
                                <span class="progress-value">{{ $item['persen'] }}%</span>
                            </div>
                        </li>
                    @empty
                        <li class="proposal-empty">
                            <i class="bi bi-search" aria-hidden="true"></i>
                            <p>
                                @if ($kataKunci !== '')
                                    Tidak ada proposal yang cocok dengan pencarian &ldquo;{{ $kataKunci }}&rdquo;.
                                @else
                                    Belum ada proposal yang masuk.
                                @endif
                            </p>
                            @if ($kataKunci !== '')
                                <a href="{{ route('proposal.index') }}">Reset pencarian</a>
                            @endif
                        </li>
                    @endforelse
                </ul>
            </section>

            <p class="proposal-note">
                <i class="bi bi-info-circle" aria-hidden="true"></i>
                <span>Data proposal ditampilkan dari database. Gunakan tombol <strong>Input Proposal</strong> untuk menambah data baru atau tautan <strong>Lihat detail</strong> untuk membuka rinciannya.</span>
            </p>
        </div>
    </div>
@endsection
