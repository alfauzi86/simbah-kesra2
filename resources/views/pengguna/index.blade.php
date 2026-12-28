@extends('layouts.app')

@section('title', 'Kelola Pengguna')

@push('styles')
    <link href="{{ asset('css/proposal.css') }}" rel="stylesheet">
    <link href="{{ asset('css/proposal-form.css') }}" rel="stylesheet">
    <link href="{{ asset('css/pengguna.css') }}" rel="stylesheet">
@endpush

@section('content')
    @php
        $formAkun = old('_form') === 'akun-saya';
        $formTambah = old('_form') === 'tambah-pengguna';
        $pesanAkun = $formAkun ? $errors->ubah : new \Illuminate\Support\MessageBag;
        $pesanTambah = $formTambah ? $errors->tambah : new \Illuminate\Support\MessageBag;
        $jumlahPengguna = $daftarPengguna->count();

        // Username tersimpan terenkripsi. Jika kunci enkripsi berubah atau data
        // lama rusak, tampilkan kosong alih-alih membuat seluruh halaman gagal.
        $usernameAman = function (\App\Models\User $pengguna): string {
            try {
                return (string) $pengguna->username;
            } catch (\Illuminate\Contracts\Encryption\DecryptException) {
                return '';
            }
        };

        $usernameAktif = $usernameAman($penggunaAktif);
    @endphp

    <div class="page-shell">
        <div class="page-container">
            <header class="page-head">
                <div>
                    <p class="page-eyebrow">Manajemen Akses</p>
                    <h1 class="page-title">Kelola Pengguna</h1>
                    <p class="page-subtitle">
                        Atur username dan password akun Anda, serta tambah, ubah, atau hapus pengguna lain yang dapat masuk ke aplikasi.
                    </p>
                </div>
                <div class="page-head-actions">
                    <span class="proposal-chip">
                        <i class="bi bi-people" aria-hidden="true"></i>
                        {{ number_format($jumlahPengguna, 0, ',', '.') }} pengguna
                    </span>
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

            <div class="pengguna-grid">
                {{-- Akun sendiri --}}
                <section class="form-card" aria-labelledby="akun-saya-title">
                    <header class="form-card-head">
                        <span class="form-step" aria-hidden="true"><i class="bi bi-person-gear"></i></span>
                        <div>
                            <h2 id="akun-saya-title">Akun Saya</h2>
                            <p>Perbarui nama, username, atau password akun yang sedang digunakan.</p>
                        </div>
                    </header>

                    <form class="proposal-form" method="POST" action="{{ route('pengguna.update', $penggunaAktif) }}" novalidate>
                        @csrf
                        @method('PATCH')
                        <input type="hidden" name="_form" value="akun-saya">

                        @if ($pesanAkun->any())
                            <div class="pengguna-form-alert">
                                <div class="form-alert" role="alert">
                                    <i class="bi bi-exclamation-triangle-fill" aria-hidden="true"></i>
                                    <div>{{ $pesanAkun->first() }}</div>
                                </div>
                            </div>
                        @endif

                        <div class="form-grid">
                            <div class="form-field is-wide">
                                <label for="akun-name" class="form-label">
                                    Nama <span class="required-mark" aria-hidden="true">*</span>
                                </label>
                                <input type="text"
                                       class="form-control @if ($pesanAkun->has('name')) is-invalid @endif"
                                       id="akun-name"
                                       name="name"
                                       value="{{ $formAkun ? old('name') : $penggunaAktif->name }}"
                                       maxlength="255"
                                       autocomplete="name"
                                       required>
                                @if ($pesanAkun->has('name'))
                                    <p class="form-error">{{ $pesanAkun->first('name') }}</p>
                                @endif
                            </div>

                            <div class="form-field">
                                <label for="akun-username" class="form-label">
                                    Username <span class="required-mark" aria-hidden="true">*</span>
                                </label>
                                <input type="text"
                                       class="form-control @if ($pesanAkun->has('username')) is-invalid @endif"
                                       id="akun-username"
                                       name="username"
                                       value="{{ $formAkun ? old('username') : $usernameAktif }}"
                                       maxlength="255"
                                       autocomplete="username"
                                       required>
                                @if ($pesanAkun->has('username'))
                                    <p class="form-error">{{ $pesanAkun->first('username') }}</p>
                                @elseif ($usernameAktif === '')
                                    <p class="form-help">Username lama tidak dapat dibaca. Masukkan username baru.</p>
                                @endif
                            </div>

                            <div class="form-field">
                                <label for="akun-password" class="form-label">Password Baru</label>
                                <input type="password"
                                       class="form-control @if ($pesanAkun->has('password')) is-invalid @endif"
                                       id="akun-password"
                                       name="password"
                                       placeholder="Kosongkan jika tidak diganti"
                                       minlength="8"
                                       autocomplete="new-password">
                                @if ($pesanAkun->has('password'))
                                    <p class="form-error">{{ $pesanAkun->first('password') }}</p>
                                @else
                                    <p class="form-help">Minimal 8 karakter. Kosongkan jika tidak ingin mengganti password.</p>
                                @endif
                            </div>

                            <div class="form-field is-wide">
                                <label for="akun-current-password" class="form-label">
                                    Password Saat Ini <span class="required-mark" aria-hidden="true">*</span>
                                </label>
                                <input type="password"
                                       class="form-control @if ($pesanAkun->has('current_password')) is-invalid @endif"
                                       id="akun-current-password"
                                       name="current_password"
                                       placeholder="Masukkan password Anda sekarang"
                                       autocomplete="current-password"
                                       required>
                                @if ($pesanAkun->has('current_password'))
                                    <p class="form-error">{{ $pesanAkun->first('current_password') }}</p>
                                @else
                                    <p class="form-help">Wajib diisi untuk mengonfirmasi perubahan pada akun Anda.</p>
                                @endif
                            </div>
                        </div>

                        <div class="pengguna-form-actions">
                            <button type="submit" class="btn-form-primary">
                                <i class="bi bi-check2" aria-hidden="true"></i>
                                Simpan Perubahan
                            </button>
                        </div>
                    </form>
                </section>

                {{-- Tambah pengguna --}}
                <section class="form-card" aria-labelledby="tambah-pengguna-title">
                    <header class="form-card-head">
                        <span class="form-step" aria-hidden="true"><i class="bi bi-person-plus"></i></span>
                        <div>
                            <h2 id="tambah-pengguna-title">Tambah Pengguna</h2>
                            <p>Buat akun baru yang dapat langsung digunakan untuk login.</p>
                        </div>
                    </header>

                    <form class="proposal-form" method="POST" action="{{ route('pengguna.store') }}" novalidate>
                        @csrf
                        <input type="hidden" name="_form" value="tambah-pengguna">

                        @if ($pesanTambah->any())
                            <div class="pengguna-form-alert">
                                <div class="form-alert" role="alert">
                                    <i class="bi bi-exclamation-triangle-fill" aria-hidden="true"></i>
                                    <div>{{ $pesanTambah->first() }}</div>
                                </div>
                            </div>
                        @endif

                        <div class="form-grid">
                            <div class="form-field is-wide">
                                <label for="tambah-name" class="form-label">
                                    Nama <span class="required-mark" aria-hidden="true">*</span>
                                </label>
                                <input type="text"
                                       class="form-control @if ($pesanTambah->has('name')) is-invalid @endif"
                                       id="tambah-name"
                                       name="name"
                                       value="{{ $formTambah ? old('name') : '' }}"
                                       maxlength="255"
                                       autocomplete="off"
                                       required>
                                @if ($pesanTambah->has('name'))
                                    <p class="form-error">{{ $pesanTambah->first('name') }}</p>
                                @endif
                            </div>

                            <div class="form-field">
                                <label for="tambah-username" class="form-label">
                                    Username <span class="required-mark" aria-hidden="true">*</span>
                                </label>
                                <input type="text"
                                       class="form-control @if ($pesanTambah->has('username')) is-invalid @endif"
                                       id="tambah-username"
                                       name="username"
                                       value="{{ $formTambah ? old('username') : '' }}"
                                       maxlength="255"
                                       autocomplete="off"
                                       required>
                                @if ($pesanTambah->has('username'))
                                    <p class="form-error">{{ $pesanTambah->first('username') }}</p>
                                @endif
                            </div>

                            <div class="form-field">
                                <label for="tambah-password" class="form-label">
                                    Password <span class="required-mark" aria-hidden="true">*</span>
                                </label>
                                <input type="password"
                                       class="form-control @if ($pesanTambah->has('password')) is-invalid @endif"
                                       id="tambah-password"
                                       name="password"
                                       placeholder="Minimal 8 karakter"
                                       minlength="8"
                                       autocomplete="new-password"
                                       required>
                                @if ($pesanTambah->has('password'))
                                    <p class="form-error">{{ $pesanTambah->first('password') }}</p>
                                @endif
                            </div>
                        </div>

                        <div class="pengguna-form-actions">
                            <button type="submit" class="btn-form-primary">
                                <i class="bi bi-plus-lg" aria-hidden="true"></i>
                                Tambah Pengguna
                            </button>
                        </div>
                    </form>
                </section>
            </div>

            {{-- Daftar pengguna --}}
            <section class="proposal-card pengguna-card" aria-labelledby="daftar-pengguna-title">
                <div class="proposal-head">
                    <div>
                        <h2 id="daftar-pengguna-title">Daftar Pengguna</h2>
                        <p>Semua akun yang dapat masuk ke SIMBAH KESRA.</p>
                    </div>
                </div>

                <div class="table-responsive">
                    <table class="pengguna-table">
                        <caption class="visually-hidden">Daftar pengguna aplikasi</caption>
                        <thead>
                            <tr>
                                <th scope="col" class="pengguna-col-no">No</th>
                                <th scope="col">Nama</th>
                                <th scope="col">Username</th>
                                <th scope="col" class="text-end">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($daftarPengguna as $item)
                                @php
                                    $akunSendiri = $penggunaAktif->is($item);
                                    $usernameItem = $usernameAman($item);
                                @endphp
                                <tr>
                                    <td class="pengguna-col-no text-muted">{{ $loop->iteration }}</td>
                                    <td>
                                        <span class="pengguna-name">{{ $item->name }}</span>
                                        @if ($akunSendiri)
                                            <span class="pengguna-badge">Anda</span>
                                        @endif
                                    </td>
                                    <td>
                                        <span class="pengguna-username">{{ $usernameItem !== '' ? $usernameItem : '—' }}</span>
                                        @if ($usernameItem === '')
                                            <span class="pengguna-hint d-block">Username tidak dapat dibaca</span>
                                        @endif
                                    </td>
                                    <td>
                                        <div class="pengguna-row-actions">
                                            @if ($akunSendiri)
                                                <span class="pengguna-hint">Ubah melalui formulir Akun Saya</span>
                                            @else
                                                <button type="button"
                                                        class="pengguna-btn pengguna-btn-ubah"
                                                        data-bs-toggle="modal"
                                                        data-bs-target="#modalUbah{{ $item->id }}">
                                                    <i class="bi bi-pencil-square" aria-hidden="true"></i>
                                                    Ubah
                                                </button>
                                                <form method="POST"
                                                      action="{{ route('pengguna.destroy', $item) }}"
                                                      onsubmit="return confirm('Hapus pengguna ini? Tindakan ini tidak dapat dibatalkan.');">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="pengguna-btn pengguna-btn-hapus">
                                                        <i class="bi bi-trash3" aria-hidden="true"></i>
                                                        Hapus
                                                    </button>
                                                </form>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </section>

            <p class="proposal-note">
                <i class="bi bi-info-circle" aria-hidden="true"></i>
                <span>Username disimpan terenkripsi dan password di-hash. Perubahan username atau password langsung berlaku untuk login berikutnya.</span>
            </p>
        </div>
    </div>

    {{-- Modal ubah pengguna lain --}}
    @foreach ($daftarPengguna as $item)
        @continue($penggunaAktif->is($item))

        @php
            $formModal = old('_form') === 'ubah-pengguna' && (int) old('_target_id') === $item->id;
            $pesanModal = $formModal ? $errors->ubah : new \Illuminate\Support\MessageBag;
            $usernameModal = $usernameAman($item);
        @endphp

        <div class="modal fade" id="modalUbah{{ $item->id }}" tabindex="-1"
             aria-labelledby="modalUbahJudul{{ $item->id }}" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content pengguna-modal">
                    <form class="proposal-form" method="POST" action="{{ route('pengguna.update', $item) }}" novalidate>
                        @csrf
                        @method('PATCH')
                        <input type="hidden" name="_form" value="ubah-pengguna">
                        <input type="hidden" name="_target_id" value="{{ $item->id }}">

                        <div class="modal-header">
                            <h2 class="modal-title" id="modalUbahJudul{{ $item->id }}">Ubah Pengguna</h2>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                        </div>

                        <div class="modal-body">
                            @if ($pesanModal->any())
                                <div class="form-alert" role="alert">
                                    <i class="bi bi-exclamation-triangle-fill" aria-hidden="true"></i>
                                    <div>{{ $pesanModal->first() }}</div>
                                </div>
                            @endif

                            <div class="form-grid pengguna-modal-grid">
                                <div class="form-field is-wide">
                                    <label for="ubah-name-{{ $item->id }}" class="form-label">
                                        Nama <span class="required-mark" aria-hidden="true">*</span>
                                    </label>
                                    <input type="text"
                                           class="form-control @if ($pesanModal->has('name')) is-invalid @endif"
                                           id="ubah-name-{{ $item->id }}"
                                           name="name"
                                           value="{{ $formModal ? old('name') : $item->name }}"
                                           maxlength="255"
                                           autocomplete="off"
                                           required>
                                    @if ($pesanModal->has('name'))
                                        <p class="form-error">{{ $pesanModal->first('name') }}</p>
                                    @endif
                                </div>

                                <div class="form-field is-wide">
                                    <label for="ubah-username-{{ $item->id }}" class="form-label">
                                        Username <span class="required-mark" aria-hidden="true">*</span>
                                    </label>
                                    <input type="text"
                                           class="form-control @if ($pesanModal->has('username')) is-invalid @endif"
                                           id="ubah-username-{{ $item->id }}"
                                           name="username"
                                           value="{{ $formModal ? old('username') : $usernameModal }}"
                                           maxlength="255"
                                           placeholder="{{ $usernameModal === '' ? 'Masukkan username baru' : '' }}"
                                           autocomplete="off"
                                           required>
                                    @if ($pesanModal->has('username'))
                                        <p class="form-error">{{ $pesanModal->first('username') }}</p>
                                    @elseif ($usernameModal === '')
                                        <p class="form-help">Username lama tidak dapat dibaca. Masukkan username baru.</p>
                                    @endif
                                </div>

                                <div class="form-field is-wide">
                                    <label for="ubah-password-{{ $item->id }}" class="form-label">Password Baru</label>
                                    <input type="password"
                                           class="form-control @if ($pesanModal->has('password')) is-invalid @endif"
                                           id="ubah-password-{{ $item->id }}"
                                           name="password"
                                           placeholder="Kosongkan jika tidak diganti"
                                           minlength="8"
                                           autocomplete="new-password">
                                    @if ($pesanModal->has('password'))
                                        <p class="form-error">{{ $pesanModal->first('password') }}</p>
                                    @else
                                        <p class="form-help">Minimal 8 karakter. Kosongkan jika tidak ingin mengganti password.</p>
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
@endsection

@push('scripts')
    @if (old('_form') === 'ubah-pengguna' && old('_target_id'))
        <script>
            document.addEventListener('DOMContentLoaded', function () {
                const modal = document.getElementById('modalUbah{{ (int) old('_target_id') }}');

                if (modal) {
                    bootstrap.Modal.getOrCreateInstance(modal).show();
                }
            });
        </script>
    @endif
@endpush
