<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Akses Ditolak - {{ config('app.name') }}</title>

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <link rel="stylesheet" href="{{ asset('css/siper-ui-v5.css') }}">
</head>
<body>
    <main class="auth-shell">
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-12 col-md-8 col-lg-6">
                    <div class="auth-card card border-0 shadow-lg text-center">
                        <div class="card-body p-4 p-md-5">
                            <div class="error-code mb-3">403</div>
                            <h1 class="h3 fw-bold">Akses ditolak</h1>
                            <p class="text-secondary mb-4">{{ $exception->getMessage() ?: 'Anda tidak memiliki kewenangan untuk membuka halaman ini.' }}</p>

                            @auth
                                <a href="{{ route(auth()->user()->dashboardRouteName() ?? 'dashboard') }}" class="btn btn-primary me-2">Kembali ke dashboard</a>
                                <form method="POST" action="{{ route('logout') }}" class="d-inline">
                                    @csrf
                                    <button type="submit" class="btn btn-outline-secondary">Keluar</button>
                                </form>
                            @else
                                <a href="{{ route('login') }}" class="btn btn-primary">Kembali ke halaman masuk</a>
                            @endauth
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </main>
</body>
</html>
