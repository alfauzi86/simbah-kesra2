@php
    $appName = 'SIMBAH KESRA';
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="SIMBAH KESRA — Sistem Informasi dan Manajemen Hibah Bagian Kesejahteraan Rakyat Kabupaten Kediri.">
    <meta name="robots" content="noindex, nofollow">
    <title>Masuk &mdash; {{ $appName }}</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"
          integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="{{ asset('css/simbah.css') }}" rel="stylesheet">
</head>
<body class="login-body">
    <main class="login-shell">
        <section class="login-brand">
            <div class="brand-top">
                <svg class="brand-mark" viewBox="0 0 48 56" fill="none" xmlns="http://www.w3.org/2000/svg" role="img" aria-label="Lambang Kabupaten Kediri">
                    <path d="M24 1.5 45.5 9v18.2c0 12.6-8.5 21.8-21.5 27.3C11 49 2.5 39.8 2.5 27.2V9L24 1.5Z"
                          stroke="currentColor" stroke-width="2.2" fill="rgba(255,255,255,.06)"/>
                    <path d="M24 12l3.2 6.9 7.5 1-5.5 5.3 1.4 7.5L24 29l-6.6 3.7 1.4-7.5-5.5-5.3 7.5-1L24 12Z" fill="#c9a227"/>
                    <path d="M16 38.5h16" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"/>
                </svg>
                <div class="brand-identity">
                    <p class="brand-eyebrow">Pemerintah Kabupaten Kediri</p>
                    <p class="brand-office">Bagian Kesejahteraan Rakyat</p>
                </div>
            </div>

            <div class="brand-copy">
                <span class="brand-badge">Sistem Informasi Hibah</span>
                <h1>SIMBAH <span>KESRA</span></h1>
                <p>Sistem Informasi dan Manajemen Hibah Bagian Kesejahteraan Rakyat Kabupaten Kediri.</p>
                <ul class="brand-points">
                    <li><i class="bi bi-database-check" aria-hidden="true"></i> Data terpusat</li>
                    <li><i class="bi bi-shield-check" aria-hidden="true"></i> Akses terbatas</li>
                    <li><i class="bi bi-graph-up-arrow" aria-hidden="true"></i> Pelaporan tertata</li>
                </ul>
            </div>

            <p class="brand-foot">&copy; 2026 Bagian Kesejahteraan Rakyat &mdash; Kabupaten Kediri</p>
        </section>

        <section class="login-panel">
            <div class="login-card">
                <div class="mobile-brand">SIMBAH <span>KESRA</span></div>

                <header>
                    <h2>Masuk ke akun Anda</h2>
                    <p>Gunakan kredensial administrator untuk melanjutkan.</p>
                </header>

                @if ($errors->any())
                    <div class="login-alert" role="alert">
                        <i class="bi bi-exclamation-triangle-fill" aria-hidden="true"></i>
                        <span>{{ $errors->first() }}</span>
                    </div>
                @endif

                <form method="POST" action="{{ route('login') }}" id="loginForm" novalidate>
                    @csrf

                    <div class="mb-4">
                        <label for="username" class="form-label">Username</label>
                        <div class="input-group input-group-lg">
                            <span class="input-group-text"><i class="bi bi-person" aria-hidden="true"></i></span>
                            <input type="text"
                                   class="form-control @error('username') is-invalid @enderror"
                                   id="username"
                                   name="username"
                                   value="{{ old('username') }}"
                                   placeholder="admin@kesra"
                                   autocomplete="username"
                                   required
                                   autofocus>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label for="password" class="form-label">Password</label>
                        <div class="input-group input-group-lg">
                            <span class="input-group-text"><i class="bi bi-lock" aria-hidden="true"></i></span>
                            <input type="password"
                                   class="form-control @error('password') is-invalid @enderror"
                                   id="password"
                                   name="password"
                                   placeholder="Masukkan password"
                                   autocomplete="current-password"
                                   required>
                            <button class="btn btn-outline-secondary password-toggle"
                                    type="button"
                                    id="togglePassword"
                                    aria-label="Tampilkan password"
                                    aria-pressed="false">
                                <i class="bi bi-eye" aria-hidden="true"></i>
                            </button>
                        </div>
                    </div>

                    <div class="login-options">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="remember" id="remember"
                                   value="1" @checked(old('remember'))>
                            <label class="form-check-label" for="remember">Ingat saya</label>
                        </div>
                        <span class="secure-note"><i class="bi bi-shield-lock" aria-hidden="true"></i> Koneksi aman</span>
                    </div>

                    <button class="btn btn-login w-100" type="submit" id="loginButton">
                        <span class="btn-label">Masuk</span>
                        <i class="bi bi-arrow-right" aria-hidden="true"></i>
                    </button>
                </form>

                <p class="login-help">
                    Hanya untuk pegawai berwenang. Hubungi administrator apabila mengalami kendala akses.
                </p>
            </div>

            <footer class="panel-foot">
                {{ $appName }} &middot; Kabupaten Kediri
            </footer>
        </section>
    </main>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"
            integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>
    <script>
        (function () {
            const toggle = document.getElementById('togglePassword');
            const password = document.getElementById('password');
            const form = document.getElementById('loginForm');

            if (toggle && password) {
                toggle.addEventListener('click', function () {
                    const show = password.type === 'password';

                    password.type = show ? 'text' : 'password';
                    toggle.querySelector('i').className = show ? 'bi bi-eye-slash' : 'bi bi-eye';
                    toggle.setAttribute('aria-label', show ? 'Sembunyikan password' : 'Tampilkan password');
                    toggle.setAttribute('aria-pressed', show ? 'true' : 'false');
                    password.focus();
                });
            }

            if (form) {
                form.addEventListener('submit', function () {
                    const button = document.getElementById('loginButton');

                    if (button) {
                        button.disabled = true;
                        button.querySelector('.btn-label').textContent = 'Memproses…';
                    }
                });
            }
        })();
    </script>
</body>
</html>
