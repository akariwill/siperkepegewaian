@extends('layouts.guest')

@section('title', 'Lupa Password - '.config('app.name'))

@section('content')
<div class="row justify-content-center">
    <div class="col-12 col-sm-10 col-md-8 col-lg-5 col-xl-4">
        <div class="auth-card card border-0">
            <div class="card-body p-4 p-md-5">
                <div class="text-center mb-4">
                    <div class="brand-mark mx-auto mb-3" aria-hidden="true">
                        <i class="bi bi-shield-lock fs-3"></i>
                    </div>
                    <h1 class="h4 fw-bold mb-2">Lupa password</h1>
                    <p class="text-muted small mb-0">Masukkan email akun Anda. Tautan pengaturan ulang kata sandi akan dikirimkan jika email terdaftar.</p>
                </div>

                @if (session('status'))
                    <div class="alert alert-success alert-dismissible fade show" role="status">
                        <i class="bi bi-check-circle-fill text-success fs-5"></i>
                        <div class="flex-grow-1 small">{{ session('status') }}</div>
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
                    </div>
                @endif

                <form method="POST" action="{{ route('password.email') }}">
                    @csrf

                    <div class="mb-4">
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
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>

                    <button type="submit" class="btn btn-primary w-100 py-2 fw-semibold shadow-sm">
                        <i class="bi bi-send"></i>
                        <span>Kirim Tautan Reset</span>
                    </button>
                </form>

                <div class="text-center mt-4 pt-3 border-top">
                    <a href="{{ route('login') }}" class="text-decoration-none small d-inline-flex align-items-center gap-1">
                        <i class="bi bi-arrow-left"></i>
                        <span>Kembali ke halaman masuk</span>
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
