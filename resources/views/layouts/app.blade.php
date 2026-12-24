<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard - '.config('app.name'))</title>

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <link rel="stylesheet" href="{{ asset('css/dpupr-v4.css') }}">
    <link rel="stylesheet" href="{{ asset('css/siper-ui-v5.css') }}">
</head>
<body>
    <div class="app-shell">
        <nav class="navbar navbar-expand-lg app-navbar sticky-top" data-bs-theme="dark">
            <div class="container-fluid px-3 px-lg-4">
                <a class="navbar-brand d-flex align-items-center gap-2" href="{{ route(auth()->user()->dashboardRouteName() ?? 'dashboard') }}">
                    <img
                        src="{{ asset('images/logo-pu-wikipedia.jpg') }}"
                        alt="Logo Kementerian Pekerjaan Umum"
                        class="brand-mark-sm"
                    >
                    <span>
                        <strong class="d-block lh-1 text-white fs-6">{{ config('app.name') }}</strong>
                        <small class="brand-subtitle">Dinas PUPR Kota Palembang</small>
                    </span>
                </a>

                <button
                    class="navbar-toggler border-0 shadow-none"
                    type="button"
                    data-bs-toggle="collapse"
                    data-bs-target="#mainNavigation"
                    aria-controls="mainNavigation"
                    aria-expanded="false"
                    aria-label="Buka navigasi"
                >
                    <span class="navbar-toggler-icon"></span>
                </button>

                <div class="collapse navbar-collapse" id="mainNavigation">
                    <div class="ms-auto d-lg-flex align-items-lg-center gap-lg-3 pt-3 pt-lg-0">
                        <a class="btn btn-outline-light btn-sm position-relative rounded-pill px-3" href="{{ route('notifications.index') }}">
                            <i class="bi bi-bell"></i>
                            <span>Notifikasi</span>
                            @if(auth()->user()->unreadNotifications()->count())
                                <span class="badge text-bg-warning rounded-pill">{{ auth()->user()->unreadNotifications()->count() }}</span>
                            @endif
                        </a>

                        <div class="user-profile-badge d-flex align-items-center gap-2 my-2 my-lg-0">
                            <div class="rounded-circle bg-white text-primary d-flex align-items-center justify-content-center fw-bold" style="width: 2rem; height: 2rem; font-size: 0.8rem;">
                                {{ strtoupper(substr(auth()->user()->name, 0, 2)) }}
                            </div>
                            <div class="text-white lh-sm text-start pe-1">
                                <span class="d-block fw-semibold" style="font-size: 0.85rem;">{{ auth()->user()->name }}</span>
                                <small class="text-white-50" style="font-size: 0.725rem;">{{ auth()->user()->roleLabel() }}</small>
                            </div>
                        </div>

                        <form method="POST" action="{{ route('logout') }}" class="d-inline">
                            @csrf
                            <button type="submit" class="btn btn-outline-light btn-sm rounded-pill px-3">
                                <i class="bi bi-box-arrow-right"></i>
                                <span>Keluar</span>
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </nav>

        <div class="container-fluid">
            <div class="row min-vh-100">
                <aside class="col-lg-3 col-xl-2 app-sidebar p-3 p-lg-4">
                    <p class="sidebar-heading">Menu Utama</p>
                    <nav class="nav flex-column gap-1" aria-label="Navigasi utama">
                        <a class="nav-link {{ request()->routeIs('dashboard*') ? 'active' : '' }}" href="{{ route(auth()->user()->dashboardRouteName() ?? 'dashboard') }}">
                            <i class="bi bi-grid-1x2"></i>
                            <span>Dashboard</span>
                        </a>

                        @unless(auth()->user()->hasRole(\App\Enums\UserRole::SystemAdmin))
                            <a class="nav-link {{ request()->routeIs('proposals.*') ? 'active' : '' }}" href="{{ route('proposals.index') }}">
                                <i class="bi bi-file-earmark-text"></i>
                                <span>Usulan Kepegawaian</span>
                            </a>
                            @if(auth()->user()->hasRole(\App\Enums\UserRole::AdminKepegawaian))
                                <a class="nav-link {{ request()->routeIs('letters.*') ? 'active' : '' }}" href="{{ route('letters.index') }}"><i class="bi bi-file-earmark-word"></i><span>Finalisasi Surat</span></a>
                            @endif
                            <a class="nav-link {{ request()->routeIs('performance-assessments.*') ? 'active' : '' }}" href="{{ route('performance-assessments.index') }}">
                                <i class="bi bi-award"></i>
                                <span>Penilaian Kinerja</span>
                            </a>
                        @endunless

                        @if(auth()->user()->hasRole(\App\Enums\UserRole::AdminKepegawaian, \App\Enums\UserRole::SystemAdmin))
                            <p class="sidebar-heading mt-4">Data Master</p>
                            @if(auth()->user()->hasRole(\App\Enums\UserRole::AdminKepegawaian))
                                <a class="nav-link {{ request()->routeIs('master.employees.*') ? 'active' : '' }}" href="{{ route('master.employees.index') }}">
                                    <i class="bi bi-people"></i>
                                    <span>Pegawai</span>
                                </a>
                            @endif
                            <a class="nav-link {{ request()->routeIs('master.work-units.*') ? 'active' : '' }}" href="{{ route('master.work-units.index') }}">
                                <i class="bi bi-buildings"></i>
                                <span>Unit Kerja</span>
                            </a>
                            <a class="nav-link {{ request()->routeIs('master.positions.*') ? 'active' : '' }}" href="{{ route('master.positions.index') }}">
                                <i class="bi bi-briefcase"></i>
                                <span>Jabatan</span>
                            </a>
                            <a class="nav-link {{ request()->routeIs('master.proposal-types.*') ? 'active' : '' }}" href="{{ route('master.proposal-types.index') }}">
                                <i class="bi bi-folder2-open"></i>
                                <span>Jenis Usulan</span>
                            </a>
                            <a class="nav-link {{ request()->routeIs('master.leave-types.*') ? 'active' : '' }}" href="{{ route('master.leave-types.index') }}">
                                <i class="bi bi-calendar-event"></i>
                                <span>Jenis Cuti</span>
                            </a>
                            <a class="nav-link {{ request()->routeIs('master.holidays.*') ? 'active' : '' }}" href="{{ route('master.holidays.index') }}">
                                <i class="bi bi-calendar-x"></i>
                                <span>Hari Libur</span>
                            </a>
                            <a class="nav-link {{ request()->routeIs('master.promotion-periods.*') ? 'active' : '' }}" href="{{ route('master.promotion-periods.index') }}">
                                <i class="bi bi-calendar2-range"></i>
                                <span>Periode Kenaikan Pangkat</span>
                            </a>
                            <a class="nav-link {{ request()->routeIs('master.authorities.*') ? 'active' : '' }}" href="{{ route('master.authorities.index') }}">
                                <i class="bi bi-shield-check"></i>
                                <span>Kewenangan</span>
                            </a>
                        @endif

                        @if(auth()->user()->hasRole(\App\Enums\UserRole::AdminKepegawaian))
                            <p class="sidebar-heading mt-4">Laporan</p>
                            <a class="nav-link {{ request()->routeIs('reports.*') ? 'active' : '' }}" href="{{ route('reports.index') }}">
                                <i class="bi bi-file-earmark-bar-graph"></i>
                                <span>Laporan Usulan</span>
                            </a>
                        @endif

                        @if(auth()->user()->hasRole(\App\Enums\UserRole::SystemAdmin))
                            <p class="sidebar-heading mt-4">Sistem</p>
                            <a class="nav-link {{ request()->routeIs('system.users.*') ? 'active' : '' }}" href="{{ route('system.users.index') }}">
                                <i class="bi bi-person-gear"></i>
                                <span>Akun Pengguna</span>
                            </a>
                            <a class="nav-link {{ request()->routeIs('system.settings.*') ? 'active' : '' }}" href="{{ route('system.settings.index') }}">
                                <i class="bi bi-sliders"></i>
                                <span>Pengaturan</span>
                            </a>
                            <a class="nav-link {{ request()->routeIs('system.audit.*') ? 'active' : '' }}" href="{{ route('system.audit.index') }}">
                                <i class="bi bi-clock-history"></i>
                                <span>Audit Log</span>
                            </a>
                        @endif

                        <p class="sidebar-heading mt-4">Akun</p>
                        <a class="nav-link {{ request()->routeIs('profile.*') ? 'active' : '' }}" href="{{ route('profile.show') }}">
                            <i class="bi bi-person-circle"></i>
                            <span>Profil & Kata Sandi</span>
                        </a>
                    </nav>

                    <div class="sidebar-note mt-4">
                        <span class="status-dot" aria-hidden="true"></span>
                        <div class="lh-sm">
                            <span class="d-block fw-semibold text-dark" style="font-size: 0.775rem;">Sistem Online</span>
                            <span class="text-muted" style="font-size: 0.7rem;">Versi 2026</span>
                        </div>
                    </div>
                </aside>

                <main class="col-lg-9 col-xl-10 app-content p-3 p-md-4 p-xl-4">
                    @if (session('status'))
                        <div class="alert alert-success alert-dismissible fade show" role="status">
                            <i class="bi bi-check-circle-fill text-success fs-5"></i>
                            <div class="flex-grow-1">{{ session('status') }}</div>
                            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
                        </div>
                    @endif

                    @if ($errors->any())
                        <div class="alert alert-danger alert-dismissible fade show" role="alert">
                            <i class="bi bi-exclamation-triangle-fill text-danger fs-5"></i>
                            <div class="flex-grow-1">
                                <strong class="d-block mb-1">Data belum dapat diproses:</strong>
                                <ul class="mb-0 ps-3">
                                    @foreach ($errors->all() as $error)
                                        <li>{{ $error }}</li>
                                    @endforeach
                                </ul>
                            </div>
                            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
                        </div>
                    @endif

                    @yield('content')
                </main>
            </div>
        </div>
    </div>

    @if(auth()->check() && auth()->user()->hasRole(\App\Enums\UserRole::AdminKepegawaian, \App\Enums\UserRole::SystemAdmin))
        <x-employee-quick-add-modal />
    @endif
</body>
</html>
