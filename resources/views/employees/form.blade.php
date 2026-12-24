@extends('layouts.app')
@section('title', ($employee->exists ? 'Ubah' : 'Tambah').' Pegawai')
@section('content')
<div class="page-heading d-flex flex-wrap justify-content-between align-items-start gap-3 mb-4">
    <div><div class="page-kicker">MASTER KEPEGAWAIAN</div><h1 class="h3 mb-1">{{ $employee->exists ? 'Ubah' : 'Tambah' }} Data Pegawai</h1><p class="text-secondary mb-0">Master Data Pegawai menjadi sumber data terpusat untuk usulan, cuti, penilaian kinerja, monitoring, dan laporan.</p></div>
    <a href="{{ route('master.employees.index') }}" class="btn btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i>Kembali</a>
</div>
<form method="POST" action="{{ $employee->exists ? route('master.employees.update', $employee) : route('master.employees.store') }}" class="card app-card">
    @csrf @if($employee->exists)@method('PUT')@endif
    <div class="card-body p-4">
        <div class="section-heading"><span class="section-icon">01</span><div><div class="section-eyebrow">INFORMASI PEGAWAI</div><h2 class="h5 mb-0">Identitas Kepegawaian</h2></div></div>
        <div class="row g-3 mb-4">
            <div class="col-md-6"><label class="form-label">NIP <span class="text-danger">*</span></label><input name="nip" value="{{ old('nip', $employee->nip) }}" class="form-control @error('nip') is-invalid @enderror" placeholder="Masukkan NIP" required>@error('nip')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
            <div class="col-md-6"><label class="form-label">Nama Pegawai <span class="text-danger">*</span></label><input name="name" value="{{ old('name', $employee->name) }}" class="form-control @error('name') is-invalid @enderror" placeholder="Nama lengkap pegawai" required>@error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
            <div class="col-md-6"><label class="form-label">Status Kepegawaian <span class="text-danger">*</span></label><select name="employment_status" class="form-select @error('employment_status') is-invalid @enderror" required>@foreach($statuses as $status)<option value="{{ $status->value }}" @selected(old('employment_status', $employee->employment_status?->value) === $status->value)>{{ $status->label() }}</option>@endforeach</select>@error('employment_status')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
            <div class="col-md-6"><label class="form-label">Pangkat/Golongan</label><input name="rank" value="{{ old('rank', $employee->rank) }}" class="form-control @error('rank') is-invalid @enderror" placeholder="Contoh: Penata / III-c">@error('rank')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
        </div>
        <div class="section-heading pt-3 border-top"><span class="section-icon">02</span><div><div class="section-eyebrow">INFORMASI ORGANISASI</div><h2 class="h5 mb-0">Penempatan dan Status Data</h2></div></div>
        <div class="row g-3">
            <div class="col-md-5"><label class="form-label">Unit Kerja <span class="text-danger">*</span></label><select name="work_unit_id" class="form-select @error('work_unit_id') is-invalid @enderror" required><option value="">-- Pilih unit kerja --</option>@foreach($workUnits as $unit)<option value="{{ $unit->id }}" @selected(old('work_unit_id', $employee->work_unit_id) == $unit->id)>{{ $unit->name }}</option>@endforeach</select>@error('work_unit_id')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
            <div class="col-md-5"><label class="form-label">Jabatan <span class="text-danger">*</span></label><select name="position_id" class="form-select @error('position_id') is-invalid @enderror" required><option value="">-- Pilih jabatan --</option>@foreach($positions as $position)<option value="{{ $position->id }}" @selected(old('position_id', $employee->position_id) == $position->id)>{{ $position->name }}</option>@endforeach</select>@error('position_id')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
            <div class="col-md-2"><label class="form-label">Status Data <span class="text-danger">*</span></label><select name="is_active" class="form-select"><option value="1" @selected(old('is_active', $employee->is_active ?? true))>Aktif</option><option value="0" @selected(!old('is_active', $employee->is_active ?? true))>Nonaktif</option></select></div>
        </div>
    </div>
    <div class="card-footer bg-white d-flex justify-content-end gap-2 p-3"><a class="btn btn-outline-secondary" href="{{ route('master.employees.index') }}">Batal</a><button class="btn btn-primary"><i class="bi bi-check2 me-1"></i>Simpan</button></div>
</form>
@endsection
