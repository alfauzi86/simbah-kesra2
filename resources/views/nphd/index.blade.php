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
                                           value="{{ old('nama', $kepalaBagian?->nama) }}"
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
                                           value="{{ old('nip', $kepalaBagian?->nip) }}"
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
                                           value="{{ old('golongan_pangkat', $kepalaBagian?->golongan_pangkat) }}"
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
                                           value="{{ old('jabatan', $kepalaBagian?->jabatan) }}"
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
    @endif
@endpush
