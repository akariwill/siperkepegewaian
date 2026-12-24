@extends('layouts.app')

@section('title', 'Dashboard Admin Kepegawaian - '.config('app.name'))

@section('content')
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
        <div>
            <h1 class="h4 fw-bold mb-1 text-dark">Dashboard Admin Kepegawaian</h1>
            <p class="text-muted small mb-0">Verifikasi berkas usulan kepegawaian dan proses tindak lanjut administrasi.</p>
        </div>
        <div>
            <a href="{{ route('proposals.index') }}" class="btn btn-primary shadow-sm">
                <i class="bi bi-inbox-fill"></i>
                <span>Buka Antrian Usulan</span>
            </a>
        </div>
    </div>

    @include('dashboard._summary')
@endsection
