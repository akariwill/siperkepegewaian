@extends('layouts.app')

@section('title', 'Dashboard Pegawai - '.config('app.name'))

@section('content')
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
        <div>
            <h1 class="h4 fw-bold mb-1 text-dark">Dashboard Pegawai</h1>
            <p class="text-muted small mb-0">Pantau pengajuan dan status proses layanan kepegawaian Anda secara realtime.</p>
        </div>
        <div>
            <a href="{{ route('proposals.create') }}" class="btn btn-primary shadow-sm">
                <i class="bi bi-plus-circle"></i>
                <span>Buat Usulan Baru</span>
            </a>
        </div>
    </div>

    @include('dashboard._summary')
@endsection
