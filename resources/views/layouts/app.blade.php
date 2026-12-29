@php($appName = 'SIMBAH KESRA')
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>@yield('title', 'Dasbor') &mdash; {{ $appName }}</title>

    <link rel="icon" type="image/png" sizes="32x32" href="{{ asset('images/favicon-32x32.png') }}">
    <link rel="icon" type="image/png" sizes="16x16" href="{{ asset('images/favicon-16x16.png') }}">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"
          integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="{{ asset('css/simbah.css') }}" rel="stylesheet">
    @stack('styles')
</head>
<body class="app-body">
    <a class="skip-link" href="#main-content">Langsung ke konten</a>

    <nav class="navbar navbar-expand-lg app-navbar sticky-top" aria-label="Navigasi utama">
        <div class="container-fluid app-container">
            <a class="navbar-brand app-brand" href="{{ route('dashboard') }}">
                <img class="app-brand-mark" src="{{ asset('images/lambang-kabupaten-kediri.png') }}"
                     alt="" width="24" height="30" aria-hidden="true" decoding="async">
                <span class="app-brand-text">SIMBAH <span>KESRA</span></span>
            </a>

            <button class="navbar-toggler app-navbar-toggler" type="button"
                    data-bs-toggle="collapse" data-bs-target="#appNavbar"
                    aria-controls="appNavbar" aria-expanded="false" aria-label="Buka menu navigasi">
                <span class="navbar-toggler-icon"></span>
            </button>

            <div class="collapse navbar-collapse app-navbar-collapse" id="appNavbar">
                <ul class="navbar-nav app-nav">
                    <li class="nav-item">
                        <a class="nav-link app-nav-link {{ request()->routeIs('dashboard') ? 'is-active' : '' }}"
                           href="{{ route('dashboard') }}"
                           @if (request()->routeIs('dashboard')) aria-current="page" @endif>
                            <i class="bi bi-grid-1x2" aria-hidden="true"></i>
                            <span>Dasbor</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link app-nav-link {{ request()->routeIs('proposal.index', 'proposal.show') ? 'is-active' : '' }}"
                           href="{{ route('proposal.index') }}"
                           @if (request()->routeIs('proposal.index', 'proposal.show')) aria-current="page" @endif>
                            <i class="bi bi-file-earmark-text" aria-hidden="true"></i>
                            <span>Data Proposal</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link app-nav-link {{ request()->routeIs('lembaga.index') ? 'is-active' : '' }}"
                           href="{{ route('lembaga.index') }}"
                           @if (request()->routeIs('lembaga.index')) aria-current="page" @endif>
                            <i class="bi bi-buildings" aria-hidden="true"></i>
                            <span>Data Lembaga</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link app-nav-link {{ request()->routeIs('nphd.*') ? 'is-active' : '' }}"
                           href="{{ route('nphd.index') }}"
                           @if (request()->routeIs('nphd.*')) aria-current="page" @endif>
                            <i class="bi bi-file-earmark-check" aria-hidden="true"></i>
                            <span>Master NPHD</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link app-nav-link {{ request()->routeIs('proposal.create') ? 'is-active' : '' }}"
                           href="{{ route('proposal.create') }}"
                           @if (request()->routeIs('proposal.create')) aria-current="page" @endif>
                            <i class="bi bi-plus-square" aria-hidden="true"></i>
                            <span>Input Proposal</span>
                        </a>
                    </li>
                </ul>

                <div class="app-user dropdown ms-lg-auto">
                    <button class="btn user-menu dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                        <span class="user-avatar" aria-hidden="true">{{ strtoupper(mb_substr(auth()->user()->name, 0, 1)) }}</span>
                        <span class="user-name">{{ auth()->user()->name }}</span>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end shadow-sm">
                        <li>
                            <span class="dropdown-item-text user-meta">
                                <span class="d-block fw-semibold text-dark">{{ auth()->user()->name }}</span>
                                <span class="d-block small text-secondary">{{ auth()->user()->usernameTerbaca() }}</span>
                            </span>
                        </li>
                        @can('admin')
                            <li>
                                <a class="dropdown-item" href="{{ route('pengguna.index') }}">
                                    <i class="bi bi-people me-2" aria-hidden="true"></i>Kelola Pengguna
                                </a>
                            </li>
                        @endcan
                        <li><hr class="dropdown-divider"></li>
                        <li>
                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <button type="submit" class="dropdown-item text-danger">
                                    <i class="bi bi-box-arrow-right me-2" aria-hidden="true"></i>Keluar
                                </button>
                            </form>
                        </li>
                    </ul>
                </div>
            </div>
        </div>
    </nav>

    <main class="app-main" id="main-content" tabindex="-1">
        @yield('content')
    </main>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"
            integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>
    @stack('scripts')
</body>
</html>
