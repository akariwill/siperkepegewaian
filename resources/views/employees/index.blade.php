@extends('layouts.app')
@section('title', 'Master Data Pegawai')
@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-4">
    <div>
        <h1 class="h3 mb-1">Data pegawai</h1>
        <p class="text-secondary mb-0">Kelola data pegawai yang digunakan dalam seluruh proses kepegawaian.</p>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <a class="btn btn-outline-primary" href="{{ route('master.employees.import.index') }}"><i class="bi bi-file-earmark-arrow-up"></i> Import Pegawai</a>
        <a class="btn btn-primary" href="{{ route('master.employees.create') }}">+ Tambah Pegawai</a>
    </div>
</div>

<div class="row g-3 mb-4">
@foreach([['Total pegawai',$employeeTotal,'bi-people'],['Pegawai aktif',$employeeActive,'bi-person-check'],['Belum punya akun',$employeeWithoutAccount,'bi-person-plus']] as [$label,$value,$icon])
<div class="col-md-4"><div class="card v4-stat p-3"><i class="bi {{ $icon }}"></i><span class="small text-secondary">{{ $label }}</span><strong>{{ $value }}</strong></div></div>
@endforeach
</div>
<form method="GET" class="card card-body mb-3">
    <div class="row g-2">
        <div class="col-lg-4"><input class="form-control" name="search" value="{{ request('search') }}" placeholder="Cari berdasarkan NIP atau nama pegawai..."></div>
        <div class="col-lg-3"><select name="work_unit_id" class="form-select"><option value="">Semua Unit Kerja</option>@foreach($workUnits as $unit)<option value="{{ $unit->id }}" @selected(request('work_unit_id') == $unit->id)>{{ $unit->name }}</option>@endforeach</select></div>
        <div class="col-lg-3"><select name="position_id" class="form-select"><option value="">Semua Jabatan</option>@foreach($positions as $position)<option value="{{ $position->id }}" @selected(request('position_id') == $position->id)>{{ $position->name }}</option>@endforeach</select></div>
        <div class="col-lg-2"><select name="active" class="form-select"><option value="">Semua Status</option><option value="1" @selected(request('active') === '1')>Aktif</option><option value="0" @selected(request('active') === '0')>Nonaktif</option></select></div>
        <div class="col-lg-4"><label class="form-label" for="account">Status akun login</label><select id="account" class="form-select" name="account"><option value="">Semua akun</option><option value="none" @selected(request('account')==='none')>Belum ada akun</option><option value="active" @selected(request('account')==='active')>Akun aktif</option><option value="inactive" @selected(request('account')==='inactive')>Akun nonaktif</option></select></div>
        <div class="col-12 d-flex gap-2"><button class="btn btn-outline-primary">Terapkan Filter</button><a href="{{ route('master.employees.index') }}" class="btn btn-link">Reset</a></div>
    </div>
</form>

<div class="card dashboard-card"><div class="card-header bg-white"><strong>{{ $employees->total() }} pegawai ditemukan</strong></div><div class="table-responsive"><table class="table table-hover align-middle mb-0">
<thead><tr><th>No</th><th>NIP</th><th>Nama Pegawai</th><th>Unit Kerja</th><th>Jabatan</th><th>Status</th><th>Akun login</th><th>Aksi</th></tr></thead>
<tbody>@forelse($employees as $employee)<tr>
<td>{{ $employees->firstItem() + $loop->index }}</td><td>{{ $employee->nip }}</td><td><div class="fw-semibold">{{ $employee->name }}</div><small class="text-secondary">{{ $employee->rank ?? "Pangkat belum dicatat" }}</small></td><td>{{ $employee->workUnit?->name ?? '-' }}</td><td>{{ $employee->position?->name ?? '-' }}</td><td><span class="badge text-bg-{{ $employee->is_active ? 'success' : 'secondary' }}">{{ $employee->is_active ? 'Aktif' : 'Nonaktif' }}</span></td>
<td>@if($employee->user)<span class="badge text-bg-{{ $employee->user->is_active ? 'success' : 'secondary' }}">{{ $employee->user->is_active ? 'Aktif' : 'Nonaktif' }}</span>@else<span class="text-secondary small">Belum tersedia</span>@endif</td><td class="text-nowrap"><a class="btn btn-sm btn-outline-secondary" href="{{ route('master.employees.show', $employee) }}">Detail</a> <a class="btn btn-sm btn-outline-primary" href="{{ route('master.employees.edit', $employee) }}">Ubah</a></td>
</tr>@empty<tr><td colspan="8" class="text-center py-4 text-secondary">Belum ada data pegawai yang sesuai filter.</td></tr>@endforelse</tbody></table></div><div class="card-footer bg-white">{{ $employees->links() }}</div></div>
@endsection
