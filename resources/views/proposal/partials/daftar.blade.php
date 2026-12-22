@php
    $pesanKosong = $pesanKosong ?? 'Belum ada proposal pada kelompok ini.';
    $alamatLengkap = fn ($item): string => collect([
        $item['alamat'] ?? null,
        $item['desa'] ?? null,
        filled($item['kecamatan'] ?? null) ? 'Kec. '.$item['kecamatan'] : null,
    ])->filter(fn ($bagian): bool => filled($bagian))->implode(', ');
@endphp

@if ($daftarProposal->isEmpty())
    <div class="proposal-empty">
        <i class="bi bi-inbox" aria-hidden="true"></i>
        <p>{{ $pesanKosong }}</p>
    </div>
@else
    {{-- Tabel untuk layar besar --}}
    <div class="d-none d-lg-block">
        <div class="table-responsive">
            <table class="table proposal-table align-middle mb-0">
                <caption class="visually-hidden">Daftar proposal</caption>
                <thead>
                    <tr>
                        <th scope="col" class="col-no">No</th>
                        <th scope="col">Nama Lembaga</th>
                        <th scope="col">No. SKT/IJOP</th>
                        <th scope="col">Alamat</th>
                        <th scope="col">Ketua Lembaga</th>
                        <th scope="col" class="text-end">Nilai RAB</th>
                        <th scope="col" class="text-end">Nilai Realisasi</th>
                        <th scope="col">Peruntukan</th>
                        <th scope="col">Progres</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($daftarProposal as $item)
                        <tr data-proposal-id="{{ $item['id'] }}">
                            <td class="col-no text-muted">{{ $loop->iteration }}</td>
                            <td>
                                <span class="lembaga-name">{{ $item['nama_lembaga'] }}</span>
                                <a class="detail-link" href="{{ route('proposal.show', $item) }}"
                                   aria-label="Lihat detail proposal {{ $item['nama_lembaga'] }}">
                                    Lihat detail
                                    <i class="bi bi-arrow-right-short" aria-hidden="true"></i>
                                </a>
                            </td>
                            <td><span class="doc-number">{{ $item['nomor_skt_ijop'] }}</span></td>
                            <td class="proposal-address">{{ $alamatLengkap($item) }}</td>
                            <td>{{ $item['ketua'] }}</td>
                            <td class="text-end amount">{{ $rupiah($item['nilai_rab']) }}</td>
                            <td class="text-end amount" title="{{ $item->nilai_realisasi === null ? 'Mengikuti nilai RAB' : 'Nilai realisasi' }}">
                                {{ $rupiah($item->nilaiRealisasiEfektif()) }}
                            </td>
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
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    {{-- Kartu bertumpuk untuk layar kecil --}}
    <ul class="proposal-list d-lg-none">
        @foreach ($daftarProposal as $item)
            <li class="proposal-item" data-proposal-id="{{ $item['id'] }}">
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
                        <dd>{{ $alamatLengkap($item) }}</dd>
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
                        <dt>Nilai Realisasi</dt>
                        <dd class="amount">{{ $rupiah($item->nilaiRealisasiEfektif()) }}</dd>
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
        @endforeach
    </ul>
@endif
