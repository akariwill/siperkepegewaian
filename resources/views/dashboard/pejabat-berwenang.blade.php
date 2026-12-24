@extends('layouts.app')

@section('title', 'Dashboard Pejabat Berwenang - '.config('app.name'))

@section('content')
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
        <div>
            <h1 class="h4 fw-bold mb-1 text-dark">Dashboard Pejabat Berwenang</h1>
            <p class="text-muted small mb-0">Tinjau dan tetapkan keputusan persetujuan usulan kepegawaian sesuai kewenangan Anda.</p>
        </div>
        <div>
            <a href="{{ route('proposals.index', ['status' => 'menunggu_persetujuan']) }}" class="btn btn-primary shadow-sm">
                <i class="bi bi-check2-square"></i>
                <span>Menunggu Keputusan</span>
            </a>
        </div>
    </div>

    @include('dashboard._summary')
@endsection
