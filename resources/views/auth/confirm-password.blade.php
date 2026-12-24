@extends('layouts.guest')

@section('title', 'Konfirmasi Password - '.config('app.name'))

@section('content')
<div class="row justify-content-center">
    <div class="col-12 col-sm-10 col-md-8 col-lg-5 col-xl-4">
        <div class="auth-card card border-0">
            <div class="card-body p-4 p-md-5">
                <div class="text-center mb-4">
                    <div class="brand-mark mx-auto mb-3" aria-hidden="true">
                        <i class="bi bi-shield-lock-fill fs-3"></i>
                    </div>
                    <h1 class="h4 fw-bold mb-2">Konfirmasi Kata Sandi</h1>
                    <p class="text-muted small mb-0">Masukkan kembali kata sandi Anda untuk melanjutkan tindakan yang dilindungi.</p>
                </div>

                <form method="POST" action="{{ route('password.confirm.store') }}">
                    @csrf

                    <div class="mb-4">
                        <label for="password" class="form-label">Kata Sandi</label>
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
                                autofocus
                            >
                            @error('password')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>

                    <button type="submit" class="btn btn-primary w-100 py-2 fw-semibold shadow-sm">
                        <i class="bi bi-shield-check"></i>
                        <span>Konfirmasi & Lanjutkan</span>
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
