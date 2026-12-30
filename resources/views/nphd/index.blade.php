@extends('layouts.app')

@section('title', 'Master NPHD')

@push('styles')
    <link href="{{ asset('css/proposal.css') }}" rel="stylesheet">
    <link href="{{ asset('css/proposal-form.css') }}" rel="stylesheet">
    <link href="{{ asset('css/nphd.css') }}" rel="stylesheet">
@endpush

@section('content')
    @php
        $isAdmin = auth()->user()->isAdmin();
        $formKepalaBagian = $modeEditKepalaBagian || $kepalaBagian === null;
        $formBendahara = $isAdmin && ($modeEditBendahara || $bendahara === null);
        $formDataSk = $isAdmin && ($modeEditDataSk || $dataSk === null);
        $tanggalSk = $dataSk?->tanggal_sk
            ?->locale('id')
            ->translatedFormat('d F Y');
        $pesanPerangkatDaerah = $errors->kodePerangkatDaerah;
        $pesanRekeningBelanja = $errors->kodeRekeningBelanja;
        $formPerangkatDaerah = $isAdmin
            && ($modeEditPerangkatDaerah
                || blank($kodeRekening?->kode_perangkat_daerah)
                || $pesanPerangkatDaerah->any());
        $formRekeningBelanja = $isAdmin
            && ($modeEditRekeningBelanja
                || blank($kodeRekening?->kode_rekening_belanja)
                || $pesanRekeningBelanja->any());
    @endphp

    <div class="page-shell">
        <div class="page-container">
            <header class="page-head">
                <div>
                    <p class="page-eyebrow">Manajemen Hibah</p>
                    <h1 class="page-title">Master NPHD</h1>
                    <p class="page-subtitle">
                        Halaman master data Naskah Perjanjian Hibah Daerah (NPHD).
                    </p>
                </div>
            </header>

            @if (session('status'))
                <div class="proposal-flash" role="status">
                    <i class="bi bi-check-circle-fill" aria-hidden="true"></i>
                    <span>{{ session('status') }}</span>
                </div>
            @endif

            @if (session('galat'))
                <div class="form-alert" role="alert">
                    <i class="bi bi-exclamation-triangle-fill" aria-hidden="true"></i>
                    <div><strong>Gagal</strong>{{ session('galat') }}</div>
                </div>
            @endif

            <div class="nphd-stack">
                <section class="form-card nphd-card" id="kepala-bagian" aria-labelledby="kepala-bagian-title">
                    <header class="form-card-head">
                        <span class="form-step" aria-hidden="true">
                            <i class="bi bi-person-badge"></i>
                        </span>
                        <div>
                            <h2 id="kepala-bagian-title">Kepala Bagian</h2>
                            <p>Data kepala bagian yang digunakan untuk dokumen NPHD.</p>
                        </div>
                        @if ($kepalaBagian && ! $formKepalaBagian && $isAdmin)
                            <a class="nphd-edit-button"
                               href="{{ route('nphd.index', ['edit' => 1]) }}#kepala-bagian">
                                <i class="bi bi-pencil-square" aria-hidden="true"></i>
                                Edit
                            </a>
                        @endif
                    </header>

                    @if ($formKepalaBagian && $isAdmin)
                        <form class="proposal-form" method="POST"
                              action="{{ $kepalaBagian ? route('nphd.kepala-bagian.update', $kepalaBagian) : route('nphd.kepala-bagian.store') }}"
                              novalidate>
                            @csrf
                            @if ($kepalaBagian)
                                @method('PATCH')
                            @endif

                            <div class="form-grid">
                                <div class="form-field">
                                    <label for="kepala-nama" class="form-label">
                                        Nama <span class="required-mark" aria-hidden="true">*</span>
                                    </label>
                                    <input type="text"
                                           class="form-control @error('nama') is-invalid @enderror"
                                           id="kepala-nama"
                                           name="nama"
                                           value="{{ $errors->default->has('nama') ? old('nama') : $kepalaBagian?->nama }}"
                                           maxlength="150"
                                           autocomplete="off"
                                           required>
                                    @error('nama')
                                        <p class="form-error">{{ $message }}</p>
                                    @enderror
                                </div>

                                <div class="form-field">
                                    <label for="kepala-nip" class="form-label">
                                        NIP <span class="required-mark" aria-hidden="true">*</span>
                                    </label>
                                    <input type="text"
                                           class="form-control @error('nip') is-invalid @enderror"
                                           id="kepala-nip"
                                           name="nip"
                                           value="{{ $errors->default->has('nip') ? old('nip') : $kepalaBagian?->nip }}"
                                           maxlength="30"
                                           autocomplete="off"
                                           required>
                                    @error('nip')
                                        <p class="form-error">{{ $message }}</p>
                                    @enderror
                                </div>

                                <div class="form-field">
                                    <label for="kepala-golongan-pangkat" class="form-label">
                                        Golongan/Pangkat <span class="required-mark" aria-hidden="true">*</span>
                                    </label>
                                    <input type="text"
                                           class="form-control @error('golongan_pangkat') is-invalid @enderror"
                                           id="kepala-golongan-pangkat"
                                           name="golongan_pangkat"
                                           value="{{ $errors->default->has('golongan_pangkat') ? old('golongan_pangkat') : $kepalaBagian?->golongan_pangkat }}"
                                           maxlength="100"
                                           autocomplete="off"
                                           required>
                                    @error('golongan_pangkat')
                                        <p class="form-error">{{ $message }}</p>
                                    @enderror
                                </div>

                                <div class="form-field">
                                    <label for="kepala-jabatan" class="form-label">
                                        Jabatan <span class="required-mark" aria-hidden="true">*</span>
                                    </label>
                                    <input type="text"
                                           class="form-control @error('jabatan') is-invalid @enderror"
                                           id="kepala-jabatan"
                                           name="jabatan"
                                           value="{{ $errors->default->has('jabatan') ? old('jabatan') : $kepalaBagian?->jabatan }}"
                                           maxlength="150"
                                           autocomplete="off"
                                           required>
                                    @error('jabatan')
                                        <p class="form-error">{{ $message }}</p>
                                    @enderror
                                </div>
                            </div>

                            <div class="nphd-form-actions">
                                <button type="submit" class="btn-form-primary">
                                    <i class="bi bi-check2" aria-hidden="true"></i>
                                    Simpan
                                </button>
                                @if ($kepalaBagian)
                                    <a class="btn-form-secondary"
                                       href="{{ route('nphd.index') }}#kepala-bagian">
                                        Batal
                                    </a>
                                @endif
                            </div>
                        </form>
                    @elseif ($kepalaBagian)
                        <dl class="detail-fields nphd-details">
                            <div class="detail-field">
                                <dt><i class="bi bi-person" aria-hidden="true"></i> Nama</dt>
                                <dd>{{ $kepalaBagian->nama }}</dd>
                            </div>
                            <div class="detail-field">
                                <dt><i class="bi bi-person-vcard" aria-hidden="true"></i> NIP</dt>
                                <dd>{{ $kepalaBagian->nip }}</dd>
                            </div>
                            <div class="detail-field">
                                <dt><i class="bi bi-award" aria-hidden="true"></i> Golongan/Pangkat</dt>
                                <dd>{{ $kepalaBagian->golongan_pangkat }}</dd>
                            </div>
                            <div class="detail-field">
                                <dt><i class="bi bi-briefcase" aria-hidden="true"></i> Jabatan</dt>
                                <dd>{{ $kepalaBagian->jabatan }}</dd>
                            </div>
                        </dl>
                    @else
                        <p class="nphd-empty">Belum ada data kepala bagian.</p>
                    @endif
                </section>

                <section class="form-card nphd-card" id="pptk" aria-labelledby="pptk-title">
                    <header class="form-card-head">
                        <span class="form-step" aria-hidden="true">
                            <i class="bi bi-people"></i>
                        </span>
                        <div>
                            <h2 id="pptk-title">PPTK</h2>
                            <p>Daftar PPTK yang digunakan untuk dokumen NPHD.</p>
                        </div>
                        @if ($isAdmin)
                            <button type="button" class="nphd-add-button"
                                    data-bs-toggle="modal"
                                    data-bs-target="#modalTambahPptk">
                                <i class="bi bi-plus-lg" aria-hidden="true"></i>
                                Tambah PPTK
                            </button>
                        @endif
                    </header>

                    @if ($daftarPptk->isEmpty())
                        <p class="nphd-empty">Belum ada data PPTK.</p>
                    @else
                        <div class="d-none d-lg-block">
                            <div class="table-responsive">
                                <table class="nphd-table">
                                    <caption class="visually-hidden">Daftar PPTK</caption>
                                    <thead>
                                        <tr>
                                            <th scope="col" class="nphd-col-no">No</th>
                                            <th scope="col">Nama</th>
                                            <th scope="col">NIP</th>
                                            @if ($isAdmin)
                                                <th scope="col" class="text-end">Aksi</th>
                                            @endif
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach ($daftarPptk as $item)
                                            <tr>
                                                <td class="nphd-col-no text-muted">{{ $loop->iteration }}</td>
                                                <td><span class="nphd-name">{{ $item->nama }}</span></td>
                                                <td><span class="nphd-nip">{{ $item->nip }}</span></td>
                                                @if ($isAdmin)
                                                    <td>
                                                        <div class="nphd-row-actions">
                                                            <button type="button" class="nphd-btn nphd-btn-edit"
                                                                    data-bs-toggle="modal"
                                                                    data-bs-target="#modalUbahPptk{{ $item->id }}"
                                                                    aria-label="Edit PPTK {{ $item->nama }}">
                                                                <i class="bi bi-pencil-square" aria-hidden="true"></i>
                                                                Edit
                                                            </button>
                                                            <form method="POST"
                                                                  action="{{ route('nphd.pptk.destroy', $item) }}"
                                                                  onsubmit="return confirm('Hapus data PPTK ini? Tindakan ini tidak dapat dibatalkan.');">
                                                                @csrf
                                                                @method('DELETE')
                                                                <button type="submit" class="nphd-btn nphd-btn-hapus"
                                                                        aria-label="Hapus PPTK {{ $item->nama }}">
                                                                    <i class="bi bi-trash3" aria-hidden="true"></i>
                                                                    Hapus
                                                                </button>
                                                            </form>
                                                        </div>
                                                    </td>
                                                @endif
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </div>

                        <ul class="nphd-mobile-list d-lg-none">
                            @foreach ($daftarPptk as $item)
                                <li class="nphd-mobile-item">
                                    <div class="nphd-mobile-head">
                                        <span class="nphd-mobile-index" aria-hidden="true">{{ $loop->iteration }}</span>
                                        <div>
                                            <span class="nphd-name">{{ $item->nama }}</span>
                                        </div>
                                    </div>

                                    <dl class="nphd-mobile-fields">
                                        <div>
                                            <dt>NIP</dt>
                                            <dd>{{ $item->nip }}</dd>
                                        </div>
                                    </dl>

                                    @if ($isAdmin)
                                        <div class="nphd-row-actions nphd-mobile-actions">
                                            <button type="button" class="nphd-btn nphd-btn-edit"
                                                    data-bs-toggle="modal"
                                                    data-bs-target="#modalUbahPptk{{ $item->id }}"
                                                    aria-label="Edit PPTK {{ $item->nama }}">
                                                <i class="bi bi-pencil-square" aria-hidden="true"></i>
                                                Edit
                                            </button>
                                            <form method="POST"
                                                  action="{{ route('nphd.pptk.destroy', $item) }}"
                                                  onsubmit="return confirm('Hapus data PPTK ini? Tindakan ini tidak dapat dibatalkan.');">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="nphd-btn nphd-btn-hapus"
                                                        aria-label="Hapus PPTK {{ $item->nama }}">
                                                    <i class="bi bi-trash3" aria-hidden="true"></i>
                                                    Hapus
                                                </button>
                                            </form>
                                        </div>
                                    @endif
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </section>

                <section class="form-card nphd-card" id="bendahara" aria-labelledby="bendahara-title">
                    <header class="form-card-head">
                        <span class="form-step" aria-hidden="true">
                            <i class="bi bi-cash-coin"></i>
                        </span>
                        <div>
                            <h2 id="bendahara-title">Bendahara Pengeluaran Pembantu</h2>
                            <p>Data bendahara pengeluaran pembantu yang digunakan untuk dokumen NPHD.</p>
                        </div>
                        @if ($isAdmin && $bendahara && ! $formBendahara)
                            <a class="nphd-edit-button"
                               href="{{ route('nphd.index', ['edit' => 'bendahara']) }}#bendahara">
                                <i class="bi bi-pencil-square" aria-hidden="true"></i>
                                Edit
                            </a>
                        @endif
                    </header>

                    @if ($formBendahara)
                        @php
                            $pesanBendahara = $errors->bendahara;
                        @endphp
                        <form class="proposal-form" method="POST"
                              action="{{ $bendahara ? route('nphd.bendahara.update', $bendahara) : route('nphd.bendahara.store') }}"
                              novalidate>
                            @csrf
                            @if ($bendahara)
                                @method('PATCH')
                            @endif

                            <div class="form-grid">
                                <div class="form-field">
                                    <label for="bendahara-nama" class="form-label">
                                        Nama <span class="required-mark" aria-hidden="true">*</span>
                                    </label>
                                    <input type="text"
                                           class="form-control @if ($pesanBendahara->has('nama')) is-invalid @endif"
                                           id="bendahara-nama"
                                           name="nama"
                                           value="{{ $pesanBendahara->has('nama') ? old('nama') : $bendahara?->nama }}"
                                           maxlength="150"
                                           autocomplete="off"
                                           required>
                                    @if ($pesanBendahara->has('nama'))
                                        <p class="form-error">{{ $pesanBendahara->first('nama') }}</p>
                                    @endif
                                </div>

                                <div class="form-field">
                                    <label for="bendahara-nip" class="form-label">
                                        NIP <span class="required-mark" aria-hidden="true">*</span>
                                    </label>
                                    <input type="text"
                                           class="form-control @if ($pesanBendahara->has('nip')) is-invalid @endif"
                                           id="bendahara-nip"
                                           name="nip"
                                           value="{{ $pesanBendahara->has('nip') ? old('nip') : $bendahara?->nip }}"
                                           maxlength="30"
                                           autocomplete="off"
                                           required>
                                    @if ($pesanBendahara->has('nip'))
                                        <p class="form-error">{{ $pesanBendahara->first('nip') }}</p>
                                    @endif
                                </div>
                            </div>

                            <div class="nphd-form-actions">
                                <button type="submit" class="btn-form-primary">
                                    <i class="bi bi-check2" aria-hidden="true"></i>
                                    Simpan
                                </button>
                                @if ($bendahara)
                                    <a class="btn-form-secondary"
                                       href="{{ route('nphd.index') }}#bendahara">
                                        Batal
                                    </a>
                                @endif
                            </div>
                        </form>
                    @elseif ($bendahara)
                        <dl class="detail-fields nphd-details">
                            <div class="detail-field">
                                <dt><i class="bi bi-person" aria-hidden="true"></i> Nama</dt>
                                <dd>{{ $bendahara->nama }}</dd>
                            </div>
                            <div class="detail-field">
                                <dt><i class="bi bi-person-vcard" aria-hidden="true"></i> NIP</dt>
                                <dd>{{ $bendahara->nip }}</dd>
                            </div>
                        </dl>
                    @else
                        <p class="nphd-empty">Belum ada data bendahara pengeluaran pembantu.</p>
                    @endif
                </section>

                <section class="form-card nphd-card" id="data-sk" aria-labelledby="data-sk-title">
                    <header class="form-card-head">
                        <span class="form-step" aria-hidden="true">
                            <i class="bi bi-file-earmark-text"></i>
                        </span>
                        <div>
                            <h2 id="data-sk-title">Data SK</h2>
                            <p>Nomor, tanggal, dan perihal surat keputusan yang digunakan untuk dokumen NPHD.</p>
                        </div>
                        @if ($isAdmin && $dataSk && ! $formDataSk)
                            <a class="nphd-edit-button"
                               href="{{ route('nphd.index', ['edit' => 'sk']) }}#data-sk">
                                <i class="bi bi-pencil-square" aria-hidden="true"></i>
                                Edit
                            </a>
                        @endif
                    </header>

                    @if ($formDataSk)
                        @php
                            $pesanDataSk = $errors->dataSk;
                        @endphp
                        <form class="proposal-form" method="POST"
                              action="{{ $dataSk ? route('nphd.sk.update', $dataSk) : route('nphd.sk.store') }}"
                              novalidate>
                            @csrf
                            @if ($dataSk)
                                @method('PATCH')
                            @endif

                            <div class="form-grid">
                                <div class="form-field">
                                    <label for="data-sk-nomor" class="form-label">
                                        Nomor SK <span class="required-mark" aria-hidden="true">*</span>
                                    </label>
                                    <input type="text"
                                           class="form-control @if ($pesanDataSk->has('nomor_sk')) is-invalid @endif"
                                           id="data-sk-nomor"
                                           name="nomor_sk"
                                           value="{{ $pesanDataSk->has('nomor_sk') ? old('nomor_sk') : $dataSk?->nomor_sk }}"
                                           maxlength="100"
                                           autocomplete="off"
                                           required>
                                    @if ($pesanDataSk->has('nomor_sk'))
                                        <p class="form-error">{{ $pesanDataSk->first('nomor_sk') }}</p>
                                    @endif
                                </div>

                                <div class="form-field">
                                    <label for="data-sk-tanggal" class="form-label">
                                        Tanggal SK <span class="required-mark" aria-hidden="true">*</span>
                                    </label>
                                    <input type="date"
                                           class="form-control @if ($pesanDataSk->has('tanggal_sk')) is-invalid @endif"
                                           id="data-sk-tanggal"
                                           name="tanggal_sk"
                                           value="{{ $pesanDataSk->has('tanggal_sk') ? old('tanggal_sk') : $dataSk?->tanggal_sk?->format('Y-m-d') }}"
                                           required>
                                    @if ($pesanDataSk->has('tanggal_sk'))
                                        <p class="form-error">{{ $pesanDataSk->first('tanggal_sk') }}</p>
                                    @endif
                                </div>

                                <div class="form-field is-wide">
                                    <label for="data-sk-tentang" class="form-label">
                                        Tentang SK <span class="required-mark" aria-hidden="true">*</span>
                                    </label>
                                    <input type="text"
                                           class="form-control @if ($pesanDataSk->has('tentang_sk')) is-invalid @endif"
                                           id="data-sk-tentang"
                                           name="tentang_sk"
                                           value="{{ $pesanDataSk->has('tentang_sk') ? old('tentang_sk') : $dataSk?->tentang_sk }}"
                                           maxlength="255"
                                           autocomplete="off"
                                           required>
                                    @if ($pesanDataSk->has('tentang_sk'))
                                        <p class="form-error">{{ $pesanDataSk->first('tentang_sk') }}</p>
                                    @endif
                                </div>
                            </div>

                            <div class="nphd-form-actions">
                                <button type="submit" class="btn-form-primary">
                                    <i class="bi bi-check2" aria-hidden="true"></i>
                                    Simpan
                                </button>
                                @if ($dataSk)
                                    <a class="btn-form-secondary"
                                       href="{{ route('nphd.index') }}#data-sk">
                                        Batal
                                    </a>
                                @endif
                            </div>
                        </form>
                    @elseif ($dataSk)
                        <dl class="detail-fields nphd-details">
                            <div class="detail-field">
                                <dt><i class="bi bi-hash" aria-hidden="true"></i> Nomor SK</dt>
                                <dd>{{ $dataSk->nomor_sk }}</dd>
                            </div>
                            <div class="detail-field">
                                <dt><i class="bi bi-calendar3" aria-hidden="true"></i> Tanggal SK</dt>
                                <dd>{{ $tanggalSk ?? '—' }}</dd>
                            </div>
                            <div class="detail-field">
                                <dt><i class="bi bi-card-text" aria-hidden="true"></i> Tentang SK</dt>
                                <dd>{{ $dataSk->tentang_sk }}</dd>
                            </div>
                        </dl>
                    @else
                        <p class="nphd-empty">Belum ada data SK.</p>
                    @endif
                </section>

                <section class="form-card nphd-card" id="kode-rekening" aria-labelledby="kode-rekening-title">
                    <header class="form-card-head">
                        <span class="form-step" aria-hidden="true">
                            <i class="bi bi-upc-scan"></i>
                        </span>
                        <div>
                            <h2 id="kode-rekening-title">Kode Rekening</h2>
                            <p>Kode perangkat daerah, kode rekening belanja, dan daftar sub kegiatan untuk dokumen NPHD.</p>
                        </div>
                    </header>

                    <div class="nphd-kode-grid">
                        <div class="nphd-kode-item">
                            <div class="nphd-kode-head">
                                <h3 class="nphd-kode-title">Kode Perangkat Daerah</h3>
                                @if ($isAdmin && ! $formPerangkatDaerah && filled($kodeRekening?->kode_perangkat_daerah))
                                    <a class="nphd-btn nphd-btn-edit"
                                       href="{{ route('nphd.index', ['edit' => 'perangkat-daerah']) }}#kode-rekening">
                                        <i class="bi bi-pencil-square" aria-hidden="true"></i>
                                        Edit
                                    </a>
                                @endif
                            </div>

                            @if ($formPerangkatDaerah)
                                <form class="proposal-form" method="POST"
                                      action="{{ route('nphd.kode-rekening.perangkat-daerah.update') }}"
                                      novalidate>
                                    @csrf
                                    @method('PATCH')
                                    <label for="kode-perangkat-daerah" class="visually-hidden">Kode Perangkat Daerah</label>
                                    <input type="text"
                                           class="form-control @if ($pesanPerangkatDaerah->has('kode_perangkat_daerah')) is-invalid @endif"
                                           id="kode-perangkat-daerah"
                                           name="kode_perangkat_daerah"
                                           value="{{ old('kode_perangkat_daerah', $kodeRekening?->kode_perangkat_daerah) }}"
                                           maxlength="100"
                                           autocomplete="off"
                                           required>
                                    @if ($pesanPerangkatDaerah->has('kode_perangkat_daerah'))
                                        <p class="form-error">{{ $pesanPerangkatDaerah->first('kode_perangkat_daerah') }}</p>
                                    @endif
                                    <div class="nphd-inline-actions">
                                        <button type="submit" class="btn-form-primary">
                                            <i class="bi bi-check2" aria-hidden="true"></i>
                                            Simpan
                                        </button>
                                        @if (filled($kodeRekening?->kode_perangkat_daerah))
                                            <a class="btn-form-secondary"
                                               href="{{ route('nphd.index') }}#kode-rekening">Batal</a>
                                        @endif
                                    </div>
                                </form>
                            @elseif (filled($kodeRekening?->kode_perangkat_daerah))
                                <p class="nphd-kode-value">{{ $kodeRekening->kode_perangkat_daerah }}</p>
                            @else
                                <p class="nphd-empty-inline">Belum ada data kode perangkat daerah.</p>
                            @endif
                        </div>

                        <div class="nphd-kode-item">
                            <div class="nphd-kode-head">
                                <h3 class="nphd-kode-title">Kode Rekening Belanja</h3>
                                @if ($isAdmin && ! $formRekeningBelanja && filled($kodeRekening?->kode_rekening_belanja))
                                    <a class="nphd-btn nphd-btn-edit"
                                       href="{{ route('nphd.index', ['edit' => 'belanja']) }}#kode-rekening">
                                        <i class="bi bi-pencil-square" aria-hidden="true"></i>
                                        Edit
                                    </a>
                                @endif
                            </div>

                            @if ($formRekeningBelanja)
                                <form class="proposal-form" method="POST"
                                      action="{{ route('nphd.kode-rekening.belanja.update') }}"
                                      novalidate>
                                    @csrf
                                    @method('PATCH')
                                    <label for="kode-rekening-belanja" class="visually-hidden">Kode Rekening Belanja</label>
                                    <input type="text"
                                           class="form-control @if ($pesanRekeningBelanja->has('kode_rekening_belanja')) is-invalid @endif"
                                           id="kode-rekening-belanja"
                                           name="kode_rekening_belanja"
                                           value="{{ old('kode_rekening_belanja', $kodeRekening?->kode_rekening_belanja) }}"
                                           maxlength="100"
                                           autocomplete="off"
                                           required>
                                    @if ($pesanRekeningBelanja->has('kode_rekening_belanja'))
                                        <p class="form-error">{{ $pesanRekeningBelanja->first('kode_rekening_belanja') }}</p>
                                    @endif
                                    <div class="nphd-inline-actions">
                                        <button type="submit" class="btn-form-primary">
                                            <i class="bi bi-check2" aria-hidden="true"></i>
                                            Simpan
                                        </button>
                                        @if (filled($kodeRekening?->kode_rekening_belanja))
                                            <a class="btn-form-secondary"
                                               href="{{ route('nphd.index') }}#kode-rekening">Batal</a>
                                        @endif
                                    </div>
                                </form>
                            @elseif (filled($kodeRekening?->kode_rekening_belanja))
                                <p class="nphd-kode-value">{{ $kodeRekening->kode_rekening_belanja }}</p>
                            @else
                                <p class="nphd-empty-inline">Belum ada data kode rekening belanja.</p>
                            @endif
                        </div>
                    </div>

                    <div class="nphd-subhead" id="sub-kegiatan">
                        <div>
                            <h3 class="nphd-kode-title">Sub Kegiatan</h3>
                            <p class="nphd-subhead-note">Daftar kode dan nama sub kegiatan.</p>
                        </div>
                        @if ($isAdmin)
                            <button type="button" class="nphd-add-button"
                                    data-bs-toggle="modal"
                                    data-bs-target="#modalTambahSubKegiatan">
                                <i class="bi bi-plus-lg" aria-hidden="true"></i>
                                Tambah Sub Kegiatan
                            </button>
                        @endif
                    </div>

                    @if ($daftarSubKegiatan->isEmpty())
                        <p class="nphd-empty">Belum ada data sub kegiatan.</p>
                    @else
                        <div class="d-none d-lg-block">
                            <div class="table-responsive">
                                <table class="nphd-table">
                                    <caption class="visually-hidden">Daftar kode sub kegiatan</caption>
                                    <thead>
                                        <tr>
                                            <th scope="col" class="nphd-col-no">No</th>
                                            <th scope="col">Kode Sub Kegiatan</th>
                                            <th scope="col">Nama Sub Kegiatan</th>
                                            @if ($isAdmin)
                                                <th scope="col" class="text-end">Aksi</th>
                                            @endif
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach ($daftarSubKegiatan as $subKegiatan)
                                            <tr>
                                                <td class="nphd-col-no text-muted">{{ $loop->iteration }}</td>
                                                <td><span class="nphd-nip">{{ $subKegiatan->kode }}</span></td>
                                                <td><span class="nphd-name">{{ $subKegiatan->nama }}</span></td>
                                                @if ($isAdmin)
                                                    <td>
                                                        <div class="nphd-row-actions">
                                                            <button type="button" class="nphd-btn nphd-btn-edit"
                                                                    data-bs-toggle="modal"
                                                                    data-bs-target="#modalUbahSubKegiatan{{ $subKegiatan->id }}"
                                                                    aria-label="Edit sub kegiatan {{ $subKegiatan->kode }}">
                                                                <i class="bi bi-pencil-square" aria-hidden="true"></i>
                                                                Edit
                                                            </button>
                                                            <form method="POST"
                                                                  action="{{ route('nphd.sub-kegiatan.destroy', $subKegiatan) }}"
                                                                  onsubmit="return confirm('Hapus data sub kegiatan ini? Tindakan ini tidak dapat dibatalkan.');">
                                                                @csrf
                                                                @method('DELETE')
                                                                <button type="submit" class="nphd-btn nphd-btn-hapus"
                                                                        aria-label="Hapus sub kegiatan {{ $subKegiatan->kode }}">
                                                                    <i class="bi bi-trash3" aria-hidden="true"></i>
                                                                    Hapus
                                                                </button>
                                                            </form>
                                                        </div>
                                                    </td>
                                                @endif
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </div>

                        <ul class="nphd-mobile-list d-lg-none">
                            @foreach ($daftarSubKegiatan as $subKegiatan)
                                <li class="nphd-mobile-item">
                                    <div class="nphd-mobile-head">
                                        <span class="nphd-mobile-index" aria-hidden="true">{{ $loop->iteration }}</span>
                                        <div>
                                            <span class="nphd-name">{{ $subKegiatan->nama }}</span>
                                        </div>
                                    </div>

                                    <dl class="nphd-mobile-fields">
                                        <div>
                                            <dt>Kode Sub Kegiatan</dt>
                                            <dd>{{ $subKegiatan->kode }}</dd>
                                        </div>
                                    </dl>

                                    @if ($isAdmin)
                                        <div class="nphd-row-actions nphd-mobile-actions">
                                            <button type="button" class="nphd-btn nphd-btn-edit"
                                                    data-bs-toggle="modal"
                                                    data-bs-target="#modalUbahSubKegiatan{{ $subKegiatan->id }}"
                                                    aria-label="Edit sub kegiatan {{ $subKegiatan->kode }}">
                                                <i class="bi bi-pencil-square" aria-hidden="true"></i>
                                                Edit
                                            </button>
                                            <form method="POST"
                                                  action="{{ route('nphd.sub-kegiatan.destroy', $subKegiatan) }}"
                                                  onsubmit="return confirm('Hapus data sub kegiatan ini? Tindakan ini tidak dapat dibatalkan.');">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="nphd-btn nphd-btn-hapus"
                                                        aria-label="Hapus sub kegiatan {{ $subKegiatan->kode }}">
                                                    <i class="bi bi-trash3" aria-hidden="true"></i>
                                                    Hapus
                                                </button>
                                            </form>
                                        </div>
                                    @endif
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </section>
            </div>
        </div>
    </div>

    @if ($isAdmin)
        @php
            $formTambahPptk = old('_form') === 'tambah-pptk';
            $pesanTambahPptk = $formTambahPptk ? $errors->pptkTambah : new \Illuminate\Support\MessageBag;
        @endphp

        <div class="modal fade" id="modalTambahPptk" tabindex="-1"
             aria-labelledby="modalTambahPptkJudul" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content nphd-modal">
                    <form class="proposal-form" method="POST" action="{{ route('nphd.pptk.store') }}" novalidate>
                        @csrf
                        <input type="hidden" name="_form" value="tambah-pptk">

                        <div class="modal-header">
                            <h2 class="modal-title" id="modalTambahPptkJudul">Tambah PPTK</h2>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                        </div>

                        <div class="modal-body">
                            @if ($pesanTambahPptk->any())
                                <div class="form-alert" role="alert">
                                    <i class="bi bi-exclamation-triangle-fill" aria-hidden="true"></i>
                                    <div>{{ $pesanTambahPptk->first() }}</div>
                                </div>
                            @endif

                            <div class="form-grid nphd-modal-grid">
                                <div class="form-field is-wide">
                                    <label for="pptk-tambah-nama" class="form-label">
                                        Nama <span class="required-mark" aria-hidden="true">*</span>
                                    </label>
                                    <input type="text"
                                           class="form-control @if ($pesanTambahPptk->has('nama')) is-invalid @endif"
                                           id="pptk-tambah-nama"
                                           name="nama"
                                           value="{{ $formTambahPptk ? old('nama') : '' }}"
                                           maxlength="150"
                                           autocomplete="off"
                                           required>
                                    @if ($pesanTambahPptk->has('nama'))
                                        <p class="form-error">{{ $pesanTambahPptk->first('nama') }}</p>
                                    @endif
                                </div>

                                <div class="form-field is-wide">
                                    <label for="pptk-tambah-nip" class="form-label">
                                        NIP <span class="required-mark" aria-hidden="true">*</span>
                                    </label>
                                    <input type="text"
                                           class="form-control @if ($pesanTambahPptk->has('nip')) is-invalid @endif"
                                           id="pptk-tambah-nip"
                                           name="nip"
                                           value="{{ $formTambahPptk ? old('nip') : '' }}"
                                           maxlength="30"
                                           autocomplete="off"
                                           required>
                                    @if ($pesanTambahPptk->has('nip'))
                                        <p class="form-error">{{ $pesanTambahPptk->first('nip') }}</p>
                                    @endif
                                </div>
                            </div>
                        </div>

                        <div class="modal-footer">
                            <button type="button" class="btn-form-secondary" data-bs-dismiss="modal">Batal</button>
                            <button type="submit" class="btn-form-primary">
                                <i class="bi bi-check2" aria-hidden="true"></i>
                                Simpan
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        @foreach ($daftarPptk as $item)
            @php
                $formUbahPptk = old('_form') === 'ubah-pptk' && (int) old('_target_id') === $item->id;
                $pesanUbahPptk = $formUbahPptk ? $errors->pptkUbah : new \Illuminate\Support\MessageBag;
            @endphp

            <div class="modal fade" id="modalUbahPptk{{ $item->id }}" tabindex="-1"
                 aria-labelledby="modalUbahPptkJudul{{ $item->id }}" aria-hidden="true">
                <div class="modal-dialog modal-dialog-centered">
                    <div class="modal-content nphd-modal">
                        <form class="proposal-form" method="POST"
                              action="{{ route('nphd.pptk.update', $item) }}" novalidate>
                            @csrf
                            @method('PATCH')
                            <input type="hidden" name="_form" value="ubah-pptk">
                            <input type="hidden" name="_target_id" value="{{ $item->id }}">

                            <div class="modal-header">
                                <h2 class="modal-title" id="modalUbahPptkJudul{{ $item->id }}">Edit PPTK</h2>
                                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                            </div>

                            <div class="modal-body">
                                @if ($pesanUbahPptk->any())
                                    <div class="form-alert" role="alert">
                                        <i class="bi bi-exclamation-triangle-fill" aria-hidden="true"></i>
                                        <div>{{ $pesanUbahPptk->first() }}</div>
                                    </div>
                                @endif

                                <div class="form-grid nphd-modal-grid">
                                    <div class="form-field is-wide">
                                        <label for="pptk-ubah-nama-{{ $item->id }}" class="form-label">
                                            Nama <span class="required-mark" aria-hidden="true">*</span>
                                        </label>
                                        <input type="text"
                                               class="form-control @if ($pesanUbahPptk->has('nama')) is-invalid @endif"
                                               id="pptk-ubah-nama-{{ $item->id }}"
                                               name="nama"
                                               value="{{ $formUbahPptk ? old('nama') : $item->nama }}"
                                               maxlength="150"
                                               autocomplete="off"
                                               required>
                                        @if ($pesanUbahPptk->has('nama'))
                                            <p class="form-error">{{ $pesanUbahPptk->first('nama') }}</p>
                                        @endif
                                    </div>

                                    <div class="form-field is-wide">
                                        <label for="pptk-ubah-nip-{{ $item->id }}" class="form-label">
                                            NIP <span class="required-mark" aria-hidden="true">*</span>
                                        </label>
                                        <input type="text"
                                               class="form-control @if ($pesanUbahPptk->has('nip')) is-invalid @endif"
                                               id="pptk-ubah-nip-{{ $item->id }}"
                                               name="nip"
                                               value="{{ $formUbahPptk ? old('nip') : $item->nip }}"
                                               maxlength="30"
                                               autocomplete="off"
                                               required>
                                        @if ($pesanUbahPptk->has('nip'))
                                            <p class="form-error">{{ $pesanUbahPptk->first('nip') }}</p>
                                        @endif
                                    </div>
                                </div>
                            </div>

                            <div class="modal-footer">
                                <button type="button" class="btn-form-secondary" data-bs-dismiss="modal">Batal</button>
                                <button type="submit" class="btn-form-primary">
                                    <i class="bi bi-check2" aria-hidden="true"></i>
                                    Simpan Perubahan
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        @endforeach

        @php
            $formTambahSubKegiatan = old('_form') === 'tambah-sub-kegiatan';
            $pesanTambahSubKegiatan = $formTambahSubKegiatan ? $errors->subKegiatanTambah : new \Illuminate\Support\MessageBag;
        @endphp

        <div class="modal fade" id="modalTambahSubKegiatan" tabindex="-1"
             aria-labelledby="modalTambahSubKegiatanJudul" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content nphd-modal">
                    <form class="proposal-form" method="POST" action="{{ route('nphd.sub-kegiatan.store') }}" novalidate>
                        @csrf
                        <input type="hidden" name="_form" value="tambah-sub-kegiatan">

                        <div class="modal-header">
                            <h2 class="modal-title" id="modalTambahSubKegiatanJudul">Tambah Sub Kegiatan</h2>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                        </div>

                        <div class="modal-body">
                            @if ($pesanTambahSubKegiatan->any())
                                <div class="form-alert" role="alert">
                                    <i class="bi bi-exclamation-triangle-fill" aria-hidden="true"></i>
                                    <div>{{ $pesanTambahSubKegiatan->first() }}</div>
                                </div>
                            @endif

                            <div class="form-grid nphd-modal-grid">
                                <div class="form-field is-wide">
                                    <label for="sub-kegiatan-tambah-kode" class="form-label">
                                        Kode Sub Kegiatan <span class="required-mark" aria-hidden="true">*</span>
                                    </label>
                                    <input type="text"
                                           class="form-control @if ($pesanTambahSubKegiatan->has('kode')) is-invalid @endif"
                                           id="sub-kegiatan-tambah-kode"
                                           name="kode"
                                           value="{{ $formTambahSubKegiatan ? old('kode') : '' }}"
                                           maxlength="50"
                                           autocomplete="off"
                                           required>
                                    @if ($pesanTambahSubKegiatan->has('kode'))
                                        <p class="form-error">{{ $pesanTambahSubKegiatan->first('kode') }}</p>
                                    @endif
                                </div>

                                <div class="form-field is-wide">
                                    <label for="sub-kegiatan-tambah-nama" class="form-label">
                                        Nama Sub Kegiatan <span class="required-mark" aria-hidden="true">*</span>
                                    </label>
                                    <input type="text"
                                           class="form-control @if ($pesanTambahSubKegiatan->has('nama')) is-invalid @endif"
                                           id="sub-kegiatan-tambah-nama"
                                           name="nama"
                                           value="{{ $formTambahSubKegiatan ? old('nama') : '' }}"
                                           maxlength="255"
                                           autocomplete="off"
                                           required>
                                    @if ($pesanTambahSubKegiatan->has('nama'))
                                        <p class="form-error">{{ $pesanTambahSubKegiatan->first('nama') }}</p>
                                    @endif
                                </div>
                            </div>
                        </div>

                        <div class="modal-footer">
                            <button type="button" class="btn-form-secondary" data-bs-dismiss="modal">Batal</button>
                            <button type="submit" class="btn-form-primary">
                                <i class="bi bi-check2" aria-hidden="true"></i>
                                Simpan
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        @foreach ($daftarSubKegiatan as $subKegiatan)
            @php
                $formUbahSubKegiatan = old('_form') === 'ubah-sub-kegiatan'
                    && (int) old('_target_id') === $subKegiatan->id;
                $pesanUbahSubKegiatan = $formUbahSubKegiatan ? $errors->subKegiatanUbah : new \Illuminate\Support\MessageBag;
            @endphp

            <div class="modal fade" id="modalUbahSubKegiatan{{ $subKegiatan->id }}" tabindex="-1"
                 aria-labelledby="modalUbahSubKegiatanJudul{{ $subKegiatan->id }}" aria-hidden="true">
                <div class="modal-dialog modal-dialog-centered">
                    <div class="modal-content nphd-modal">
                        <form class="proposal-form" method="POST"
                              action="{{ route('nphd.sub-kegiatan.update', $subKegiatan) }}" novalidate>
                            @csrf
                            @method('PATCH')
                            <input type="hidden" name="_form" value="ubah-sub-kegiatan">
                            <input type="hidden" name="_target_id" value="{{ $subKegiatan->id }}">

                            <div class="modal-header">
                                <h2 class="modal-title" id="modalUbahSubKegiatanJudul{{ $subKegiatan->id }}">Edit Sub Kegiatan</h2>
                                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                            </div>

                            <div class="modal-body">
                                @if ($pesanUbahSubKegiatan->any())
                                    <div class="form-alert" role="alert">
                                        <i class="bi bi-exclamation-triangle-fill" aria-hidden="true"></i>
                                        <div>{{ $pesanUbahSubKegiatan->first() }}</div>
                                    </div>
                                @endif

                                <div class="form-grid nphd-modal-grid">
                                    <div class="form-field is-wide">
                                        <label for="sub-kegiatan-ubah-kode-{{ $subKegiatan->id }}" class="form-label">
                                            Kode Sub Kegiatan <span class="required-mark" aria-hidden="true">*</span>
                                        </label>
                                        <input type="text"
                                               class="form-control @if ($pesanUbahSubKegiatan->has('kode')) is-invalid @endif"
                                               id="sub-kegiatan-ubah-kode-{{ $subKegiatan->id }}"
                                               name="kode"
                                               value="{{ $formUbahSubKegiatan ? old('kode') : $subKegiatan->kode }}"
                                               maxlength="50"
                                               autocomplete="off"
                                               required>
                                        @if ($pesanUbahSubKegiatan->has('kode'))
                                            <p class="form-error">{{ $pesanUbahSubKegiatan->first('kode') }}</p>
                                        @endif
                                    </div>

                                    <div class="form-field is-wide">
                                        <label for="sub-kegiatan-ubah-nama-{{ $subKegiatan->id }}" class="form-label">
                                            Nama Sub Kegiatan <span class="required-mark" aria-hidden="true">*</span>
                                        </label>
                                        <input type="text"
                                               class="form-control @if ($pesanUbahSubKegiatan->has('nama')) is-invalid @endif"
                                               id="sub-kegiatan-ubah-nama-{{ $subKegiatan->id }}"
                                               name="nama"
                                               value="{{ $formUbahSubKegiatan ? old('nama') : $subKegiatan->nama }}"
                                               maxlength="255"
                                               autocomplete="off"
                                               required>
                                        @if ($pesanUbahSubKegiatan->has('nama'))
                                            <p class="form-error">{{ $pesanUbahSubKegiatan->first('nama') }}</p>
                                        @endif
                                    </div>
                                </div>
                            </div>

                            <div class="modal-footer">
                                <button type="button" class="btn-form-secondary" data-bs-dismiss="modal">Batal</button>
                                <button type="submit" class="btn-form-primary">
                                    <i class="bi bi-check2" aria-hidden="true"></i>
                                    Simpan Perubahan
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        @endforeach
    @endif
@endsection

@push('scripts')
    @if (old('_form') === 'tambah-pptk')
        <script>
            document.addEventListener('DOMContentLoaded', function () {
                const modal = document.getElementById('modalTambahPptk');

                if (modal) {
                    bootstrap.Modal.getOrCreateInstance(modal).show();
                }
            });
        </script>
    @elseif (old('_form') === 'ubah-pptk' && old('_target_id'))
        <script>
            document.addEventListener('DOMContentLoaded', function () {
                const modal = document.getElementById('modalUbahPptk{{ (int) old('_target_id') }}');

                if (modal) {
                    bootstrap.Modal.getOrCreateInstance(modal).show();
                }
            });
        </script>
    @elseif (old('_form') === 'tambah-sub-kegiatan')
        <script>
            document.addEventListener('DOMContentLoaded', function () {
                const modal = document.getElementById('modalTambahSubKegiatan');

                if (modal) {
                    bootstrap.Modal.getOrCreateInstance(modal).show();
                }
            });
        </script>
    @elseif (old('_form') === 'ubah-sub-kegiatan' && old('_target_id'))
        <script>
            document.addEventListener('DOMContentLoaded', function () {
                const modal = document.getElementById('modalUbahSubKegiatan{{ (int) old('_target_id') }}');

                if (modal) {
                    bootstrap.Modal.getOrCreateInstance(modal).show();
                }
            });
        </script>
    @endif
@endpush
