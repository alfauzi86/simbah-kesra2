@extends('layouts.app')

@section('title', 'Data Lembaga')

@push('styles')
    <link href="{{ asset('css/proposal.css') }}" rel="stylesheet">
    <link href="{{ asset('css/lembaga.css') }}" rel="stylesheet">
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

        $rekeningTampil = function (?string $rekening): string {
            $angka = preg_replace('/\D/', '', (string) $rekening);

            return $angka === '' ? '—' : trim(chunk_split($angka, 4, ' '));
        };

        $alamatLengkap = fn ($item): string => collect([
            $item->alamat,
            $item->desa,
            filled($item->kecamatan) ? 'Kec. '.$item->kecamatan : null,
        ])->filter(fn ($bagian): bool => filled($bagian))->implode(', ');

        $cariAktif = $kataKunci !== '';
        $adaHasil = $jumlahHasil > 0;
    @endphp

    <div class="page-shell">
        <div class="page-container">
            <header class="page-head">
                <div>
                    <p class="page-eyebrow">Manajemen Hibah</p>
                    <h1 class="page-title">Data Lembaga</h1>
                    <p class="page-subtitle">
                        Daftar lembaga pemohon hibah beserta jumlah proposal yang pernah diajukan.
                    </p>
                </div>
                <div class="page-head-actions">
                    <span class="proposal-chip">
                        <i class="bi bi-calendar3" aria-hidden="true"></i>
                        Data per {{ $tanggal }}
                    </span>
                </div>
            </header>

            <section class="proposal-stats" aria-label="Ringkasan Lembaga">
                <article class="proposal-stat is-masuk">
                    <span class="proposal-stat-icon" aria-hidden="true">
                        <i class="bi bi-buildings"></i>
                    </span>
                    <div class="proposal-stat-body">
                        <p class="proposal-stat-label">Total Lembaga</p>
                        <p class="proposal-stat-value">{{ number_format($totalLembaga, 0, ',', '.') }}<span>lembaga</span></p>
                        <p class="proposal-stat-detail">Lembaga terdaftar berdasarkan nomor SKT/IJOP</p>
                    </div>
                </article>

                <article class="proposal-stat is-progres">
                    <span class="proposal-stat-icon" aria-hidden="true">
                        <i class="bi bi-file-earmark-text"></i>
                    </span>
                    <div class="proposal-stat-body">
                        <p class="proposal-stat-label">Total Proposal</p>
                        <p class="proposal-stat-value">{{ number_format($totalProposal, 0, ',', '.') }}<span>proposal</span></p>
                        <p class="proposal-stat-detail">Seluruh proposal yang terhubung ke lembaga</p>
                    </div>
                </article>

                <article class="proposal-stat is-mendatang">
                    <span class="proposal-stat-icon" aria-hidden="true">
                        <i class="bi bi-cash-stack"></i>
                    </span>
                    <div class="proposal-stat-body">
                        <div class="proposal-stat-head">
                            <p class="proposal-stat-label">Total RAB Proposal</p>
                        </div>
                        <p class="proposal-stat-value lembaga-stat-amount" title="{{ $rupiah($totalRab) }}">
                            {{ $ringkas($totalRab) }}
                        </p>
                        <p class="proposal-stat-detail" title="{{ $rupiah($totalRab) }}">{{ $rupiah($totalRab) }}</p>
                    </div>
                </article>
            </section>

            <section class="proposal-toolbar" aria-labelledby="lembaga-list-title">
                <div class="proposal-toolbar-copy">
                    <h2 id="lembaga-list-title">Daftar Lembaga</h2>
                    <p>
                        @if ($cariAktif)
                            Hasil pencarian &ldquo;{{ $kataKunci }}&rdquo; &middot;
                            <span aria-live="polite">{{ number_format($jumlahHasil, 0, ',', '.') }} dari {{ number_format($totalLembaga, 0, ',', '.') }} lembaga</span> &middot;
                            Total RAB hasil {{ $rupiah($totalRabHasil) }}
                        @else
                            {{ number_format($totalLembaga, 0, ',', '.') }} lembaga &middot;
                            {{ number_format($totalProposal, 0, ',', '.') }} proposal
                        @endif
                    </p>
                </div>

                <form class="proposal-search" method="GET" action="{{ route('lembaga.index') }}" role="search">
                    <label class="visually-hidden" for="pencarianLembaga">Cari lembaga hibah</label>
                    <div class="search-field">
                        <i class="bi bi-search" aria-hidden="true"></i>
                        <input type="search" id="pencarianLembaga" name="q" value="{{ $kataKunci }}"
                               class="search-input" placeholder="Cari nama lembaga, SKT/IJOP, ketua&hellip;"
                               autocomplete="off" spellcheck="false">
                    </div>
                    <button type="submit" class="search-submit">Cari</button>
                    @if ($cariAktif)
                        <a class="search-reset" href="{{ route('lembaga.index') }}">Reset</a>
                    @endif
                </form>
            </section>

            @if ($cariAktif && ! $adaHasil)
                <section class="proposal-card proposal-empty-card" aria-live="polite">
                    <div class="proposal-empty">
                        <span class="proposal-empty-icon" aria-hidden="true">
                            <i class="bi bi-search"></i>
                        </span>
                        <p>Tidak ada lembaga yang cocok dengan pencarian &ldquo;{{ $kataKunci }}&rdquo;.</p>
                        <a href="{{ route('lembaga.index') }}">Reset pencarian</a>
                    </div>
                </section>
            @else
                {{-- Tabel untuk layar besar --}}
                <div class="d-none d-lg-block">
                    <section class="proposal-card">
                        <div class="table-responsive">
                            <table class="table proposal-table lembaga-table align-middle mb-0">
                                <caption class="visually-hidden">Daftar lembaga pemohon hibah</caption>
                                <thead>
                                    <tr>
                                        <th scope="col" class="col-no">No</th>
                                        <th scope="col">No. SKT/IJOP</th>
                                        <th scope="col">Nama Lembaga</th>
                                        <th scope="col">Jenis</th>
                                        <th scope="col">Ketua</th>
                                        <th scope="col">No. HP</th>
                                        <th scope="col">Alamat</th>
                                        <th scope="col">Rekening Bank Jatim</th>
                                        <th scope="col" class="text-end">Proposal</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($daftarLembaga as $item)
                                        <tr data-lembaga="{{ $item->nomor_skt_ijop }}">
                                            <td class="col-no text-muted">{{ $loop->iteration }}</td>
                                            <td><span class="doc-number">{{ $item->nomor_skt_ijop }}</span></td>
                                            <td>
                                                <span class="lembaga-name">{{ $item->nama_lembaga }}</span>
                                                <a class="lembaga-detail-btn lembaga-name-action"
                                                   href="{{ route('lembaga.show', $item) }}"
                                                   aria-label="Lihat detail lembaga {{ $item->nama_lembaga }}">
                                                    Detail
                                                    <i class="bi bi-arrow-right-short" aria-hidden="true"></i>
                                                </a>
                                            </td>
                                            <td>
                                                <span class="lembaga-jenis">{{ $item->jenis }}</span>
                                            </td>
                                            <td>{{ $item->ketua }}</td>
                                            <td class="lembaga-phone">{{ $item->nomor_hp ?: '—' }}</td>
                                            <td class="proposal-address">
                                                {{ $alamatLengkap($item) }}
                                            </td>
                                            <td><span class="doc-number">{{ $rekeningTampil($item->nomor_rekening_bank_jatim) }}</span></td>
                                            <td class="text-end">
                                                <span class="lembaga-count">{{ $item->proposals_count }} proposal</span>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </section>
                </div>

                {{-- Kartu bertumpuk untuk layar kecil --}}
                <section class="proposal-card lembaga-card-list d-lg-none">
                    <ul class="lembaga-list">
                        @foreach ($daftarLembaga as $item)
                            <li class="lembaga-item" data-lembaga="{{ $item->nomor_skt_ijop }}">
                                <div class="lembaga-item-head">
                                    <span class="lembaga-item-index" aria-hidden="true">{{ $loop->iteration }}</span>
                                    <div>
                                        <span class="lembaga-name">{{ $item->nama_lembaga }}</span>
                                        <span class="lembaga-jenis">{{ $item->jenis }}</span>
                                    </div>
                                    <span class="lembaga-count">{{ $item->proposals_count }} proposal</span>
                                </div>

                                <dl class="lembaga-fields">
                                    <div>
                                        <dt>No. SKT/IJOP</dt>
                                        <dd class="doc-number">{{ $item->nomor_skt_ijop }}</dd>
                                    </div>
                                    <div>
                                        <dt>Ketua</dt>
                                        <dd>{{ $item->ketua }}</dd>
                                    </div>
                                    <div>
                                        <dt>No. HP</dt>
                                        <dd>{{ $item->nomor_hp ?: '—' }}</dd>
                                    </div>
                                    <div>
                                        <dt>Alamat</dt>
                                        <dd>{{ $alamatLengkap($item) }}</dd>
                                    </div>
                                    <div>
                                        <dt>Rekening Bank Jatim</dt>
                                        <dd class="doc-number">{{ $rekeningTampil($item->nomor_rekening_bank_jatim) }}</dd>
                                    </div>
                                </dl>

                                <a class="lembaga-detail-btn lembaga-card-action"
                                   href="{{ route('lembaga.show', $item) }}"
                                   aria-label="Lihat detail lembaga {{ $item->nama_lembaga }}">
                                    Detail Lembaga
                                    <i class="bi bi-arrow-right-short" aria-hidden="true"></i>
                                </a>
                            </li>
                        @endforeach
                    </ul>
                </section>
            @endif

            <p class="proposal-note">
                <i class="bi bi-info-circle" aria-hidden="true"></i>
                <span>Data lembaga diambil dari tabel <strong>lembaga</strong>. Satu lembaga dapat memiliki beberapa proposal dan didaftarkan otomatis saat input proposal memakai nomor SKT/IJOP baru.</span>
            </p>
        </div>
    </div>
@endsection
