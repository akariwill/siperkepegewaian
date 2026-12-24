@extends('layouts.app')
@section('title', 'Buat Usulan - '.config('app.name'))
@section('content')
<div class="mb-4"><span class="page-kicker">Usulan Kepegawaian</span><h1 class="h3 mb-1">Buat Usulan Kepegawaian</h1><p class="text-secondary mb-0">Buat draft terlebih dahulu. Setelah tersimpan, lengkapi dokumen persyaratan sesuai layanan yang dipilih.</p></div>
<form method="POST" action="{{ route('proposals.store') }}" class="card app-card">@csrf<div class="card-body p-4">@include('proposals._form', ['proposal' => new \App\Models\Proposal()])</div><div class="card-footer bg-white d-flex flex-wrap justify-content-end gap-2 p-3"><a href="{{ route('proposals.index') }}" class="btn btn-outline-secondary">Batal</a><button class="btn btn-primary"><i class="bi bi-save me-1"></i>Simpan Draft</button></div></form>
@endsection
