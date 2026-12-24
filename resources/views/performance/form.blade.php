@extends('layouts.app')
@section('title', 'Penilaian Kinerja')
@section('content')
<div class="page-heading d-flex flex-wrap justify-content-between align-items-start gap-3 mb-4">
    <div>
        <span class="page-kicker">Data Kepegawaian</span>
        <h1 class="h3 mb-1">{{ $assessment->exists ? 'Ubah' : 'Tambah' }} Penilaian Kinerja</h1>
        <p class="text-secondary mb-0">Catat penilaian pegawai secara terstruktur. Pegawai yang dinilai, penilai, dan pengguna pencatat disimpan sebagai konteks yang berbeda.</p>
    </div>
    <a href="{{ route('performance-assessments.index') }}" class="btn btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i>Kembali</a>
</div>

<form method="POST" enctype="multipart/form-data" action="{{ $assessment->exists ? route('performance-assessments.update', $assessment) : route('performance-assessments.store') }}" class="card app-card">
    @csrf
    @if($assessment->exists) @method('PUT') @endif
    <div class="card-body p-4">
        <div class="section-heading mb-3">
            <span class="section-icon bg-primary-subtle text-primary"><i class="bi bi-person-check"></i></span>
            <div><h2 class="h6 mb-1">Pegawai yang Dinilai</h2><p class="text-secondary small mb-0">Cari berdasarkan nama atau NIP dari Master Data Pegawai. Identitas organisasi terisi otomatis setelah pegawai dipilih.</p></div>
        </div>
        <div class="mb-4">
            <x-employee-lookup
                name="employee_id"
                id="performanceEmployee"
                label="Nama Pegawai"
                :selected="$selectedEmployee"
                :required="true"
                placeholder="Ketik nama pegawai..."
                :can-quick-add="true"
            />
        </div>

        <div class="section-heading mb-3 pt-3 border-top">
            <span class="section-icon bg-info-subtle text-info-emphasis"><i class="bi bi-person-badge"></i></span>
            <div><h2 class="h6 mb-1">Pejabat / Atasan Penilai</h2><p class="text-secondary small mb-0">Penilai dicari dari Master Data Pegawai dan harus berbeda dari pegawai yang dinilai.</p></div>
        </div>
        <div class="mb-4">
            <x-employee-lookup
                name="assessor_employee_id"
                id="performanceAssessor"
                label="Nama Penilai"
                :selected="$selectedAssessor"
                :required="true"
                placeholder="Ketik nama penilai..."
                :can-quick-add="true"
            />
        </div>

        <div class="section-heading mb-3 pt-3 border-top">
            <span class="section-icon bg-warning-subtle text-warning-emphasis"><i class="bi bi-clipboard-data"></i></span>
            <div><h2 class="h6 mb-1">Hasil Penilaian</h2><p class="text-secondary small mb-0">Pengguna yang sedang login dicatat otomatis sebagai petugas pencatat.</p></div>
        </div>
        <div class="row g-3">
            <div class="col-md-3"><label class="form-label">Tahun/Periode <span class="text-danger">*</span></label><input type="number" name="assessment_year" value="{{ old('assessment_year', $assessment->assessment_year ?? now()->subYear()->year) }}" class="form-control @error('assessment_year') is-invalid @enderror" required>@error('assessment_year')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
            <div class="col-md-3"><label class="form-label">Tanggal Penilaian <span class="text-danger">*</span></label><input type="date" name="assessment_date" value="{{ old('assessment_date', $assessment->assessment_date?->format('Y-m-d') ?? now()->format('Y-m-d')) }}" class="form-control @error('assessment_date') is-invalid @enderror" required>@error('assessment_date')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
            <div class="col-md-3"><label class="form-label">Nilai <span class="text-danger">*</span></label><input type="number" step="0.01" name="score" value="{{ old('score', $assessment->score) }}" class="form-control @error('score') is-invalid @enderror" required>@error('score')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
            <div class="col-md-3"><label class="form-label">Predikat <span class="text-danger">*</span></label><input name="predicate" value="{{ old('predicate', $assessment->predicate) }}" class="form-control @error('predicate') is-invalid @enderror" required>@error('predicate')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
            <div class="col-md-4"><label class="form-label">Status Verifikasi</label><select name="status" class="form-select"><option value="verified" @selected(old('status', $assessment->status) === 'verified')>Terverifikasi</option><option value="pending" @selected(old('status', $assessment->status) === 'pending')>Belum Diverifikasi</option></select></div>
            <div class="col-md-8"><label class="form-label">Dokumen Penilaian (PDF)</label><input type="file" name="document" class="form-control @error('document') is-invalid @enderror" accept="application/pdf">@error('document')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
            <div class="col-12"><label class="form-label">Catatan</label><textarea name="notes" class="form-control" rows="3" placeholder="Catatan penilaian bila diperlukan">{{ old('notes', $assessment->notes) }}</textarea></div>
        </div>
    </div>
    <div class="card-footer bg-white d-flex flex-wrap gap-2 justify-content-end p-3">
        <a href="{{ route('performance-assessments.index') }}" class="btn btn-outline-secondary">Batal</a>
        <button class="btn btn-primary"><i class="bi bi-check2-circle me-1"></i>Simpan Penilaian</button>
    </div>
</form>
@endsection
