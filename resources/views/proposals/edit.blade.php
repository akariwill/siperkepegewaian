@extends('layouts.app')
@section('title', 'Ubah Usulan - '.config('app.name'))
@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-4">
    <div><span class="page-kicker">Usulan Kepegawaian</span><h1 class="h3 mb-1">{{ $proposal->status === \App\Enums\ProposalStatus::RevisionRequired ? 'Perbaiki Usulan' : 'Ubah Draft Usulan' }}</h1><p class="text-secondary mb-0">{{ $proposal->reference_number }} · {{ $proposal->proposalType->name }}</p></div>
    <a href="{{ route('proposals.show', $proposal) }}" class="btn btn-outline-secondary"><i class="bi bi-eye me-1"></i>Lihat Detail</a>
</div>

<form method="POST" action="{{ route('proposals.update', $proposal) }}" class="card app-card mb-4">
    @csrf @method('PUT')
    <div class="card-body p-4">@include('proposals._form')</div>
    <div class="card-footer bg-white d-flex justify-content-end p-3"><button class="btn btn-primary"><i class="bi bi-save me-1"></i>Simpan Perubahan</button></div>
</form>

<div class="card app-card mb-4">
    <div class="card-header bg-white border-bottom d-flex align-items-center gap-2"><span class="section-icon bg-primary-subtle text-primary"><i class="bi bi-file-earmark-check"></i></span><div><strong>Dokumen Persyaratan</strong><small class="d-block text-muted">Persyaratan berikut berasal dari konfigurasi jenis layanan.</small></div></div>
    <div class="card-body p-4">
        @forelse($proposal->proposalType->requirements->where('is_active', true) as $requirement)
            <div class="document-requirement-item p-3 mb-3">
                <div class="d-flex flex-wrap justify-content-between gap-2 mb-2">
                    <div><strong>{{ $requirement->name }}</strong>@if($requirement->is_required)<span class="badge text-bg-danger ms-1">Wajib</span>@else<span class="badge bg-light text-secondary border ms-1">Opsional</span>@endif
                        @if($requirement->requires_performance)<span class="badge text-bg-info ms-1">Kinerja {{ $requirement->performance_years }} tahun</span>@endif
                        <small class="d-block text-secondary mt-1">{{ strtoupper($requirement->allowed_extensions) }}, maks. {{ number_format($requirement->max_kb) }} KB</small>
                        @if($requirement->description)<small class="d-block text-secondary">{{ $requirement->description }}</small>@endif
                    </div>
                </div>
                @php($versions = $proposal->documents->where('proposal_requirement_id', $requirement->id)->sortByDesc('version'))
                @if($versions->isNotEmpty())
                    <div class="small mb-3">
                        @foreach($versions as $document)
                            <div class="d-flex flex-wrap justify-content-between gap-2 py-1 {{ !$loop->last ? 'border-bottom' : '' }}"><span><a href="{{ route('proposal-documents.download', $document) }}">{{ $document->original_name }}</a> <span class="text-muted">v{{ $document->version }}</span></span><span class="badge text-bg-{{ $document->verification_status === \App\Enums\VerificationStatus::Verified ? 'success' : ($document->verification_status === \App\Enums\VerificationStatus::Rejected ? 'danger' : 'secondary') }}">{{ $document->verification_status->label() }}</span></div>
                        @endforeach
                    </div>
                @endif
                <form method="POST" enctype="multipart/form-data" action="{{ route('proposal-documents.store', $proposal) }}" class="row g-2 align-items-end">
                    @csrf
                    <input type="hidden" name="proposal_requirement_id" value="{{ $requirement->id }}">
                    <div class="col-md-9"><label class="form-label small">{{ $versions->isNotEmpty() ? 'Unggah versi pengganti' : 'Unggah dokumen' }}</label><input type="file" name="document" class="form-control" required></div>
                    <div class="col-md-3 d-grid"><button class="btn btn-outline-primary"><i class="bi bi-upload me-1"></i>Unggah</button></div>
                </form>
            </div>
        @empty
            <div class="alert alert-info mb-0"><i class="bi bi-info-circle"></i><div>Belum ada persyaratan khusus yang dikonfigurasi untuk layanan ini. Admin Kepegawaian dapat mengaturnya pada Master Jenis Usulan. Dokumen pendukung tambahan tetap dapat diunggah di bawah.</div></div>
        @endforelse
    </div>
</div>

<div class="card app-card mb-4">
    <div class="card-header bg-white border-bottom d-flex flex-wrap justify-content-between align-items-center gap-2">
        <div class="d-flex align-items-center gap-2"><span class="section-icon bg-info-subtle text-info-emphasis"><i class="bi bi-paperclip"></i></span><div><strong>DOKUMEN PENDUKUNG TAMBAHAN</strong><small class="d-block text-muted">Dokumen opsional di luar daftar persyaratan layanan.</small></div></div>
        <button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="collapse" data-bs-target="#additionalDocumentForm"><i class="bi bi-plus-lg me-1"></i>Tambah Dokumen</button>
    </div>
    <div class="card-body p-4">
        @php($additionalDocuments = $proposal->documents->whereNull('proposal_requirement_id')->sortByDesc('created_at'))
        @if($additionalDocuments->isNotEmpty())
            <div class="table-responsive mb-3"><table class="table table-sm align-middle"><thead><tr><th>Nama Dokumen</th><th>File</th><th>Keterangan</th><th>Status</th><th>Versi</th></tr></thead><tbody>
            @foreach($additionalDocuments as $document)
                <tr><td>{{ $document->label }}</td><td><a href="{{ route('proposal-documents.download', $document) }}">{{ $document->original_name }}</a></td><td>{{ $document->description ?: '-' }}</td><td><span class="badge text-bg-{{ $document->verification_status === \App\Enums\VerificationStatus::Verified ? 'success' : ($document->verification_status === \App\Enums\VerificationStatus::Rejected ? 'danger' : 'secondary') }}">{{ $document->verification_status->label() }}</span></td><td>v{{ $document->version }}</td></tr>
            @endforeach
            </tbody></table></div>
        @else
            <p class="text-secondary small">Belum ada dokumen pendukung tambahan.</p>
        @endif

        <div class="collapse {{ $errors->has('label') || $errors->has('description') || $errors->has('document') ? 'show' : '' }}" id="additionalDocumentForm">
            <form method="POST" enctype="multipart/form-data" action="{{ route('proposal-documents.store', $proposal) }}" class="additional-document-form p-3 rounded-3">
                @csrf
                <div class="row g-3">
                    <div class="col-md-5"><label class="form-label">Nama Dokumen <span class="text-danger">*</span></label><input name="label" value="{{ old('label') }}" class="form-control @error('label') is-invalid @enderror" placeholder="Contoh: Surat Keterangan" required>@error('label')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
                    <div class="col-md-7"><label class="form-label">File <span class="text-danger">*</span></label><input type="file" name="document" class="form-control @error('document') is-invalid @enderror" accept=".pdf,.jpg,.jpeg,.png" required>@error('document')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
                    <div class="col-12"><label class="form-label">Keterangan</label><textarea name="description" rows="2" class="form-control @error('description') is-invalid @enderror" placeholder="Jelaskan fungsi dokumen pendukung bila diperlukan">{{ old('description') }}</textarea>@error('description')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
                    <div class="col-12 d-flex justify-content-end"><button class="btn btn-primary"><i class="bi bi-upload me-1"></i>Unggah Dokumen Tambahan</button></div>
                </div>
            </form>
        </div>
    </div>
</div>

<div class="card border-0 shadow-sm"><div class="card-body d-flex flex-wrap justify-content-between align-items-center gap-3"><div><strong>Siap mengajukan?</strong><p class="small text-secondary mb-0">Pastikan seluruh dokumen wajib telah diunggah. Dokumen opsional tidak menghalangi pengajuan.</p></div><form method="POST" action="{{ route('proposals.submit', $proposal) }}" data-confirm="Ajukan usulan ini? Setelah diajukan, data tidak dapat diubah sampai dikembalikan.">@csrf<button class="btn btn-success"><i class="bi bi-send me-1"></i>Ajukan Usulan</button></form></div></div>
@endsection
