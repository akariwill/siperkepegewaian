@extends('layouts.guest')

@section('title', 'Masuk - '.config('app.name'))

@section('content')
<div class="row justify-content-center">
    <div class="col-12 col-sm-10 col-md-8 col-lg-5 col-xl-4">
        <div class="auth-card card border-0">
            <div class="card-body p-4 p-md-5">
                <div class="text-center mb-4">
                    <img
                        src="{{ asset('images/logo-pu-wikipedia.jpg') }}"
                        alt="Logo Kementerian Pekerjaan Umum"
                        class="auth-logo mx-auto mb-3"
                    >
                    <span class="badge text-bg-warning px-3 py-1 text-uppercase fw-semibold mb-2" style="font-size: 0.7rem; letter-spacing: 0.05em;">
                        Dinas PUPR Kota Palembang
                    </span>
                    <h1 class="h4 fw-bold mb-1">{{ config('app.name') }}</h1>
                    <p class="text-muted small mb-0">Sistem Pengajuan & Monitoring Usulan Kepegawaian</p>
                </div>

                @if (session('status'))
                    <div class="alert alert-success alert-dismissible fade show" role="status">
                        <i class="bi bi-check-circle-fill text-success fs-5"></i>
                        <div class="flex-grow-1 small">{{ session('status') }}</div>
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
                    </div>
                @endif

                @if ($errors->any())
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <i class="bi bi-exclamation-triangle-fill text-danger fs-5"></i>
                        <div class="flex-grow-1 small">
                            <ul class="mb-0 ps-3">
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
                    </div>
                @endif

                <form method="POST" action="{{ route('login.store') }}">
                    @csrf

                    <div class="mb-3">
                        <label for="email" class="form-label">Alamat Email</label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="bi bi-envelope"></i></span>
                            <input
                                type="email"
                                class="form-control @error('email') is-invalid @enderror"
                                id="email"
                                name="email"
                                value="{{ old('email') }}"
                                autocomplete="email"
                                placeholder="nama@palembang.go.id"
                                required
                                autofocus
                            >
                            @error('email')
                                <div class="invalid-feedback">
                                    {{ $message }}
                                </div>
                            @enderror
                        </div>
                    </div>

                    <div class="mb-3">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <label for="password" class="form-label mb-0">Kata Sandi</label>
                            <a href="{{ route('password.request') }}" class="text-decoration-none small">
                                Lupa sandi?
                            </a>
                        </div>
                        <div class="input-group">
                            <span class="input-group-text"><i class="bi bi-lock"></i></span>
                            <input
                                type="password"
                                class="form-control @error('password') is-invalid @enderror"
                                id="password"
                                name="password"
                                autocomplete="current-password"
                                placeholder="••••••••"
                                required
                            >
                            @error('password')
                                <div class="invalid-feedback">
                                    {{ $message }}
                                </div>
                            @enderror
                        </div>
                    </div>

                    <div class="mb-4">
                        <div class="form-check">
                            <input
                                class="form-check-input"
                                type="checkbox"
                                name="remember"
                                value="1"
                                id="remember"
                            >
                            <label class="form-check-label text-muted small" for="remember">
                                Ingat sesi login di perangkat ini
                            </label>
                        </div>
                    </div>

                    <button type="submit" class="btn btn-primary w-100 py-2 fw-semibold shadow-sm">
                        <i class="bi bi-box-arrow-in-right"></i>
                        <span>Masuk ke Sistem</span>
                    </button>
                </form>

            </div>
            <div class="card-footer bg-light text-center py-3 border-top">
                <small class="text-muted d-block">
                    <i class="bi bi-shield-check text-success me-1"></i>
                    Akses aman khusus pegawai & pejabat berwenang
                </small>
            </div>
        </div>

        <p class="text-center text-muted small mt-3 mb-0">
            Pemerintah Kota Palembang &copy; {{ date('Y') }}
        </p>
    </div>
</div>
@endsection
