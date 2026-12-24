@extends('layouts.app')
@section('title', 'Import Data Pegawai')
@section('content')
@php
    $activeStep = $result ? 5 : ($preview ? ($preview['summary']['can_import'] ? 4 : 3) : 2);
@endphp
<div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-4">
    <div>
        <div class="text-uppercase fw-semibold text-primary small mb-1">Master Data Pegawai</div>
        <h1 class="h3 mb-1">Import Data Pegawai</h1>
        <p class="text-secondary mb-0">Impor massal pegawai dari Excel/CSV tanpa mengubah arsitektur Employee Master.</p>
    </div>
    <a href="{{ route('master.employees.index') }}" class="btn btn-outline-secondary"><i class="bi bi-arrow-left"></i> Kembali ke Master Pegawai</a>
</div>

<div class="card mb-4">
    <div class="card-body py-3">
        <div class="row g-2 employee-import-steps">
            @foreach([1 => 'Download Template', 2 => 'Upload File', 3 => 'Preview & Validasi', 4 => 'Konfirmasi Import', 5 => 'Hasil Import'] as $step => $label)
                <div class="col-6 col-lg">
                    <div class="d-flex align-items-center gap-2 p-2 rounded {{ $activeStep >= $step ? 'bg-primary-subtle text-primary-emphasis' : 'bg-light text-secondary' }}">
                        <span class="badge rounded-pill {{ $activeStep >= $step ? 'text-bg-primary' : 'text-bg-secondary' }}">{{ $step }}</span>
                        <span class="small fw-semibold">{{ $label }}</span>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</div>

@if($importErrors)
    <div class="alert alert-danger">
        <div class="fw-semibold mb-1"><i class="bi bi-exclamation-triangle-fill"></i> Import belum dapat dilanjutkan</div>
        <ul class="mb-0">@foreach($importErrors as $message)<li>{{ $message }}</li>@endforeach</ul>
    </div>
@endif

@if($result)
    <div class="card border-success mb-4">
        <div class="card-body p-4">
            <div class="d-flex align-items-start gap-3 mb-4">
                <div class="rounded-circle bg-success-subtle text-success d-flex align-items-center justify-content-center flex-shrink-0" style="width:3rem;height:3rem"><i class="bi bi-check-lg fs-4"></i></div>
                <div><h2 class="h5 mb-1">Import selesai</h2><p class="text-secondary mb-0">Semua baris yang telah tervalidasi berhasil dimasukkan ke Employee Master.</p></div>
            </div>
            <div class="row g-3 mb-4">
                <div class="col-6 col-lg-3"><div class="border rounded p-3"><div class="small text-secondary">Total Baris</div><div class="fs-4 fw-bold">{{ $result['total'] }}</div></div></div>
                <div class="col-6 col-lg-3"><div class="border rounded p-3"><div class="small text-secondary">Berhasil</div><div class="fs-4 fw-bold text-success">{{ $result['successful'] }}</div></div></div>
                <div class="col-6 col-lg-3"><div class="border rounded p-3"><div class="small text-secondary">Gagal</div><div class="fs-4 fw-bold text-danger">{{ $result['failed'] }}</div></div></div>
                <div class="col-6 col-lg-3"><div class="border rounded p-3"><div class="small text-secondary">Duplikat</div><div class="fs-4 fw-bold text-warning">{{ $result['duplicate'] }}</div></div></div>
            </div>
            <div class="d-flex flex-wrap gap-2">
                <a class="btn btn-primary" href="{{ route('master.employees.index') }}"><i class="bi bi-people"></i> Lihat Master Pegawai</a>
                <a class="btn btn-outline-primary" href="{{ route('master.employees.import.index') }}"><i class="bi bi-upload"></i> Import File Lain</a>
            </div>
        </div>
    </div>
@else
<div class="row g-4">
    <div class="col-xl-4">
        <div class="card h-100">
            <div class="card-header"><h2 class="h6 mb-0">Step 1 — Download Template</h2></div>
            <div class="card-body">
                <p class="text-secondary small">Gunakan struktur kolom resmi agar proses validasi konsisten.</p>
                <div class="bg-light border rounded p-3 small mb-3">
                    <div class="fw-semibold mb-2">Kolom template</div>
                    <code>NIP | Nama | Pangkat/Golongan | Jabatan | Unit Kerja | Status Kepegawaian</code>
                </div>
                <a href="{{ route('master.employees.import.template') }}" class="btn btn-outline-primary w-100"><i class="bi bi-download"></i> Download Template CSV</a>
                <div class="small text-secondary mt-3">Status Kepegawaian: <strong>PNS</strong> atau <strong>PPPK</strong>. Nama Unit Kerja dan Jabatan harus sudah tersedia pada master.</div>
            </div>
        </div>
    </div>
    <div class="col-xl-8">
        <div class="card h-100">
            <div class="card-header"><h2 class="h6 mb-0">Step 2 — Upload File</h2></div>
            <div class="card-body">
                <form method="POST" action="{{ route('master.employees.import.preview') }}" enctype="multipart/form-data">
                    @csrf
                    <label for="employee-import-file" class="form-label fw-semibold">File Pegawai</label>
                    <input id="employee-import-file" type="file" name="file" class="form-control @error('file') is-invalid @enderror" accept=".xlsx,.xls,.csv" required>
                    @error('file')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    <div class="form-text">Format: .xlsx, .xls, atau .csv. Maksimal 5 MB. File disimpan sementara pada private storage dan dihapus setelah import/cancel.</div>
                    <div class="alert alert-info mt-3 mb-3 small">
                        <i class="bi bi-shield-check"></i> Import tidak akan menimpa pegawai yang sudah ada. Jika satu NIP sudah terdaftar atau muncul lebih dari sekali di file, seluruh import diblokir sampai duplikat diselesaikan.
                    </div>
                    <button class="btn btn-primary" type="submit"><i class="bi bi-search"></i> Upload & Preview</button>
                </form>
            </div>
        </div>
    </div>
</div>
@endif

@if($preview)
    <div class="card mt-4">
        <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
            <div><h2 class="h6 mb-1">Step 3 — Preview & Validation</h2><div class="small text-secondary">{{ $preview['original_name'] }}</div></div>
            <div class="d-flex flex-wrap gap-2">
                <span class="badge text-bg-secondary">Total {{ $preview['summary']['total'] }}</span>
                <span class="badge text-bg-success">Valid {{ $preview['summary']['valid'] }}</span>
                <span class="badge text-bg-danger">Gagal {{ $preview['summary']['failed'] }}</span>
                <span class="badge text-bg-warning">Duplikat {{ $preview['summary']['duplicate'] }}</span>
            </div>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead><tr><th>Baris</th><th>NIP</th><th>Nama</th><th>Pangkat/Gol.</th><th>Jabatan</th><th>Unit Kerja</th><th>Status</th><th>Validasi</th></tr></thead>
                <tbody>
                @foreach($preview['rows'] as $row)
                    <tr class="{{ $row['valid'] ? '' : 'table-danger' }}">
                        <td>{{ $row['row_number'] }}</td>
                        <td class="text-nowrap">{{ $row['data']['nip'] ?: '-' }}</td>
                        <td>{{ $row['data']['name'] ?: '-' }}</td>
                        <td>{{ $row['data']['rank'] ?: '-' }}</td>
                        <td>{{ $row['data']['position'] ?: '-' }}</td>
                        <td>{{ $row['data']['work_unit'] ?: '-' }}</td>
                        <td>{{ $row['data']['employment_status'] ?: '-' }}</td>
                        <td style="min-width:260px">
                            @if($row['valid'])
                                <span class="badge text-bg-success"><i class="bi bi-check-circle"></i> Valid</span>
                            @else
                                @if($row['duplicate'])<span class="badge text-bg-warning mb-1">Duplikat</span>@endif
                                <ul class="small text-danger ps-3 mb-0">@foreach($row['errors'] as $error)<li>{{ $error }}</li>@endforeach</ul>
                            @endif
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
        <div class="card-footer bg-white p-3">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
                <div class="small {{ $preview['summary']['can_import'] ? 'text-success' : 'text-danger' }}">
                    @if($preview['summary']['can_import'])
                        <i class="bi bi-check-circle-fill"></i> Semua baris valid. Import dapat dikonfirmasi.
                    @else
                        <i class="bi bi-x-circle-fill"></i> Import diblokir. Perbaiki seluruh baris gagal/duplikat pada file, lalu upload ulang. Tidak ada baris yang akan diimpor sebagian.
                    @endif
                </div>
                <div class="d-flex gap-2">
                    <form method="POST" action="{{ route('master.employees.import.cancel') }}">@csrf<input type="hidden" name="token" value="{{ $preview['token'] }}"><button class="btn btn-outline-secondary" type="submit"><i class="bi bi-x-lg"></i> Batalkan Import</button></form>
                    @if($preview['summary']['can_import'])
                        <form method="POST" action="{{ route('master.employees.import.confirm') }}">@csrf<input type="hidden" name="token" value="{{ $preview['token'] }}"><button class="btn btn-success" type="submit" onclick="return confirm('Konfirmasi import {{ $preview['summary']['total'] }} pegawai ke Employee Master?')"><i class="bi bi-database-check"></i> Step 4 — Confirm Import</button></form>
                    @else
                        <button class="btn btn-success" type="button" disabled><i class="bi bi-database-check"></i> Step 4 — Confirm Import</button>
                    @endif
                </div>
            </div>
        </div>
    </div>
@endif
@endsection
