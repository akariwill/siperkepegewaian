@extends('layouts.app')
@section('title', 'Detail Pegawai')
@section('content')
<div class="d-flex flex-wrap justify-content-between gap-3 mb-4">
    <div><a href="{{ route('master.employees.index') }}" class="text-decoration-none">← Master Data Pegawai</a><h1 class="h3 mt-2 mb-1">{{ $employee->name }}</h1><p class="text-secondary mb-0">NIP {{ $employee->nip }}</p></div>
    <div><a href="{{ route('master.employees.edit', $employee) }}" class="btn btn-primary">Ubah Pegawai</a></div>
</div>
<div class="row g-4">
<div class="col-lg-6"><div class="card card-body h-100"><h2 class="h6">Informasi Pegawai</h2><dl class="row mb-0"><dt class="col-5">Status Kepegawaian</dt><dd class="col-7">{{ $employee->employment_status->label() }}</dd><dt class="col-5">Pangkat/Golongan</dt><dd class="col-7">{{ $employee->rank ?: '-' }}</dd><dt class="col-5">Unit Kerja</dt><dd class="col-7">{{ $employee->workUnit?->name ?? '-' }}</dd><dt class="col-5">Jabatan</dt><dd class="col-7">{{ $employee->position?->name ?? '-' }}</dd><dt class="col-5">Status Data</dt><dd class="col-7">{{ $employee->is_active ? 'Aktif' : 'Nonaktif' }}</dd><dt class="col-5">Akun</dt><dd class="col-7">{{ $employee->user?->email ?? 'Belum memiliki akun' }}</dd></dl></div></div>
<div class="col-lg-6"><div class="card card-body h-100"><h2 class="h6">Ringkasan Riwayat</h2><p class="mb-2">Usulan: <strong>{{ $employee->proposals->count() }}</strong></p><p class="mb-0">Penilaian kinerja: <strong>{{ $employee->performanceAssessments->count() }}</strong></p></div></div>
</div>
@if(!$employee->user && $employee->proposals->isEmpty() && $employee->performanceAssessments->isEmpty() && $employee->assessmentsGiven->isEmpty())
<form method="POST" action="{{ route('master.employees.destroy', $employee) }}" class="mt-4">@csrf @method('DELETE')<button class="btn btn-outline-danger" data-confirm="Hapus data pegawai ini?">Hapus Data Pegawai</button></form>
@else
<div class="alert alert-light border mt-4 mb-0">Data pegawai yang sudah memiliki akun atau riwayat transaksi tidak dihapus untuk menjaga integritas historis. Gunakan status nonaktif bila pegawai tidak lagi aktif.</div>
@endif
@endsection
