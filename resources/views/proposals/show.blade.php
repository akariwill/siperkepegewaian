@extends('layouts.app')
@section('title', 'Detail Usulan - '.config('app.name'))
@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-4">
    <div><a href="{{ route('proposals.index') }}" class="text-decoration-none">← Kembali</a><h1 class="h3 mt-2 mb-1">{{ $proposal->subject }}</h1><p class="text-secondary mb-0">{{ $proposal->reference_number }} · {{ $proposal->proposalType->name }}</p></div>
    <span class="badge fs-6 text-bg-{{ $proposal->status->badge() }}">{{ $proposal->status->label() }}</span>
</div>

<div class="row g-4"><div class="col-xl-8">
    <div class="card dashboard-card mb-4"><div class="card-header bg-white fw-semibold">Informasi Usulan</div><div class="card-body"><dl class="row mb-0">
        <dt class="col-sm-4">Pegawai</dt><dd class="col-sm-8">{{ $proposal->employee->name }} ({{ $proposal->employee->nip }})</dd>
        <dt class="col-sm-4">Unit Asal Saat Mengajukan</dt><dd class="col-sm-8">{{ $proposal->originWorkUnit?->name ?? $proposal->employee->workUnit?->name ?? '-' }}</dd>
        <dt class="col-sm-4">Jabatan</dt><dd class="col-sm-8">{{ $proposal->employee->position?->name ?? '-' }}</dd>
        <dt class="col-sm-4">Petugas Pengelola</dt><dd class="col-sm-8">{{ $proposal->handler?->name ?? '-' }}</dd>
        <dt class="col-sm-4">Tanggal Pengajuan</dt><dd class="col-sm-8">{{ $proposal->submitted_at?->format('d-m-Y H:i') ?? '-' }}</dd>
        <dt class="col-sm-4">Uraian</dt><dd class="col-sm-8">{!! nl2br(e($proposal->description ?: '-')) !!}</dd>
        <dt class="col-sm-4">Catatan Proses</dt><dd class="col-sm-8">{!! nl2br(e($proposal->processing_note ?: '-')) !!}</dd>
        <dt class="col-sm-4">Hasil Ringkas</dt><dd class="col-sm-8">{!! nl2br(e($proposal->result_summary ?: '-')) !!}</dd>
    </dl>
    @if($proposal->leaveRequest)<hr><h2 class="h6">Data Cuti</h2><dl class="row mb-0"><dt class="col-sm-4">Jenis Cuti</dt><dd class="col-sm-8">{{ $proposal->leaveRequest->leaveType->name }}</dd><dt class="col-sm-4">Periode</dt><dd class="col-sm-8">{{ $proposal->leaveRequest->start_date->format('d-m-Y') }} s.d. {{ $proposal->leaveRequest->end_date->format('d-m-Y') }} ({{ $proposal->leaveRequest->duration_days }} hari)</dd><dt class="col-sm-4">Alasan</dt><dd class="col-sm-8">{{ $proposal->leaveRequest->reason }}</dd></dl>@endif
    </div></div>

    @if($proposal->proposalType->requirements->where('is_active', true)->contains('requires_performance', true))
    <div class="card dashboard-card mb-4"><div class="card-header bg-white fw-semibold">Penilaian Kinerja Terkait</div><div class="card-body">
        @forelse($proposal->employee->performanceAssessments->sortByDesc('assessment_year')->take(5) as $assessment)
        <div class="d-flex justify-content-between border-bottom py-2"><span>{{ $assessment->assessment_year }} — {{ $assessment->predicate }} ({{ $assessment->score }})</span>@if($assessment->document_path)<a href="{{ route('performance-assessments.download', $assessment) }}">Unduh</a>@endif</div>
        @empty <p class="text-danger mb-0">Penilaian kinerja belum tersedia.</p> @endforelse
    </div></div>
    @endif

    <div class="card dashboard-card mb-4"><div class="card-header bg-white fw-semibold">Dokumen Usulan</div><div class="card-body">
        @forelse($proposal->documents->sortByDesc('created_at') as $document)
        <div class="border rounded p-3 mb-2"><div class="d-flex flex-wrap justify-content-between gap-2"><div><strong>{{ $document->label }}</strong> @if(!$document->proposal_requirement_id)<span class="badge text-bg-info ms-1">Pendukung Tambahan</span>@endif<small class="d-block text-secondary">{{ $document->original_name }} · v{{ $document->version }} · {{ number_format($document->size / 1024, 0) }} KB</small><small class="d-block text-secondary">Diunggah {{ $document->created_at->format('d-m-Y H:i') }} oleh {{ $document->uploader?->name ?? '-' }}</small></div><div><span class="badge text-bg-{{ $document->verification_status === \App\Enums\VerificationStatus::Verified ? 'success' : ($document->verification_status === \App\Enums\VerificationStatus::Rejected ? 'danger' : 'secondary') }}">{{ $document->verification_status->label() }}</span> <a class="btn btn-sm btn-outline-primary" href="{{ route('proposal-documents.download', $document) }}">Unduh</a></div></div>
        @if($document->description)<p class="small mt-2 mb-0"><strong>Keterangan:</strong> {{ $document->description }}</p>@endif
        @if($document->verification_note)<p class="small text-secondary mt-1 mb-0"><strong>Catatan verifikasi:</strong> {{ $document->verification_note }}</p>@endif
        @can('verifyDocument', $proposal)<form method="POST" action="{{ route('proposal-documents.verify', $document) }}" class="row g-2 mt-2">@csrf @method('PUT')<div class="col-md-3"><select name="verification_status" class="form-select form-select-sm"><option value="verified">Valid</option><option value="rejected">Tidak Valid</option></select></div><div class="col-md-7"><input name="verification_note" class="form-control form-control-sm" placeholder="Catatan verifikasi"></div><div class="col-md-2 d-grid"><button class="btn btn-sm btn-outline-primary">Simpan</button></div></form>@endcan
        </div>
        @empty <p class="text-secondary mb-0">Belum ada dokumen.</p> @endforelse
    </div></div>

    @if($proposal->approvals->isNotEmpty())
    <div class="card dashboard-card mb-4"><div class="card-header bg-white fw-semibold">Riwayat Persetujuan</div><div class="card-body">
        @foreach($proposal->approvals as $approval)<div class="border rounded p-3 mb-2"><div class="d-flex justify-content-between"><strong>{{ $approval->decision->label() }}</strong><small>{{ $approval->decided_at?->format('d-m-Y H:i') }}</small></div><div class="text-secondary">{{ $approval->official_name ?? $approval->decisionMaker?->name }} · {{ $approval->official_position ?: '-' }} · {{ $approval->capacity ?: $approval->authorityAssignment?->capacity }}</div>@if($approval->legal_basis)<div class="small mt-1">Dasar kewenangan: {{ $approval->legal_basis }}</div>@endif
@if($approval->note)<div class="small mt-1">Catatan: {{ $approval->note }}</div>@endif @if($approval->approval_document_path)<div class="mt-2"><a class="btn btn-sm btn-outline-primary" href="{{ route('approvals.download', $approval) }}">Unduh Dokumen Persetujuan</a></div>@endif</div>@endforeach
    </div></div>
    @endif

    @if($proposal->forwarding)
    <div class="card dashboard-card mb-4"><div class="card-header bg-white fw-semibold">Penerusan Usulan</div><div class="card-body"><dl class="row mb-0"><dt class="col-sm-4">Tujuan</dt><dd class="col-sm-8">{{ $proposal->forwarding->destination_institution }}</dd><dt class="col-sm-4">Tanggal</dt><dd class="col-sm-8">{{ $proposal->forwarding->forwarded_at?->format('d-m-Y H:i') }}</dd><dt class="col-sm-4">Nomor Referensi</dt><dd class="col-sm-8">{{ $proposal->forwarding->reference_number ?: '-' }}</dd><dt class="col-sm-4">Petugas</dt><dd class="col-sm-8">{{ $proposal->forwarding->handler?->name ?? '-' }}</dd><dt class="col-sm-4">Catatan</dt><dd class="col-sm-8">{{ $proposal->forwarding->notes ?: '-' }}</dd>@if($proposal->forwarding->document_path)<dt class="col-sm-4">Dokumen</dt><dd class="col-sm-8"><a href="{{ route('proposals.forwarding.download', $proposal->forwarding) }}">Unduh dokumen penerusan</a></dd>@endif</dl></div></div>
    @endif

    @if($proposal->externalResult)
    <div class="card dashboard-card mb-4"><div class="card-header bg-white fw-semibold">Hasil Eksternal</div><div class="card-body"><dl class="row mb-0"><dt class="col-sm-4">Hasil/Status</dt><dd class="col-sm-8">{{ $proposal->externalResult->result_status }}</dd><dt class="col-sm-4">Tanggal Hasil</dt><dd class="col-sm-8">{{ $proposal->externalResult->result_date?->format('d-m-Y') }}</dd><dt class="col-sm-4">Nomor Referensi</dt><dd class="col-sm-8">{{ $proposal->externalResult->reference_number ?: '-' }}</dd><dt class="col-sm-4">Catatan</dt><dd class="col-sm-8">{{ $proposal->externalResult->notes ?: '-' }}</dd>@if($proposal->externalResult->document_path)<dt class="col-sm-4">Dokumen</dt><dd class="col-sm-8"><a href="{{ route('proposals.result.download', $proposal->externalResult) }}">Unduh dokumen hasil</a></dd>@endif</dl></div></div>
    @endif

    @if($proposal->letter)
    <div class="card dashboard-card mb-4"><div class="card-header bg-white fw-semibold">Surat / Dokumen Resmi</div><div class="card-body"><dl class="row mb-0"><dt class="col-sm-4">Nomor Surat</dt><dd class="col-sm-8">{{ $proposal->letter->number ?: '-' }}</dd><dt class="col-sm-4">Tanggal</dt><dd class="col-sm-8">{{ $proposal->letter->letter_date?->format('d-m-Y') ?? '-' }}</dd><dt class="col-sm-4">Jenis</dt><dd class="col-sm-8">{{ $proposal->letter->letter_type ?: '-' }}</dd><dt class="col-sm-4">Status</dt><dd class="col-sm-8">{{ $proposal->letter->status->label() }}</dd>@if($proposal->letter->status === \App\Enums\LetterStatus::Final)<dt class="col-sm-4">Penandatangan</dt><dd class="col-sm-8">{{ $proposal->letter->signer_name ?: $proposal->letter->finalizer?->name }} · {{ $proposal->letter->signer_position ?: '-' }}<br><span class="text-secondary">Kapasitas: {{ $proposal->letter->signer_capacity ?: '-' }}</span></dd>@if($proposal->letter->signer_legal_basis)<dt class="col-sm-4">Dasar Kewenangan</dt><dd class="col-sm-8">{{ $proposal->letter->signer_legal_basis }}</dd>@endif
@endif</dl><div class="mt-3 d-flex gap-2"><a class="btn btn-sm btn-outline-secondary" href="{{ route('letters.print', $proposal) }}" target="_blank">{{ $proposal->letter->latestVersion ? 'Dokumen DOCX / Riwayat' : 'Cetak' }}</a>@if($proposal->letter->final_file_path)<a class="btn btn-sm btn-outline-primary" href="{{ route('letters.download', $proposal) }}">Unduh PDF</a>@endif</div></div></div>
    @endif

    <div class="card dashboard-card"><div class="card-header bg-white fw-semibold">Riwayat Status</div><div class="list-group list-group-flush">
        @forelse($proposal->histories as $history)<div class="list-group-item"><div class="d-flex justify-content-between"><strong>{{ $history->to_status->label() }}</strong><small>{{ $history->created_at->format('d-m-Y H:i') }}</small></div><p class="mb-1 text-secondary">{{ $history->note ?: '-' }}</p><small>{{ $history->changer?->name ?? 'Sistem' }}@if($history->actor_role) · {{ \App\Enums\UserRole::tryFrom($history->actor_role)?->label() ?? $history->actor_role }}@endif @if($history->actor_position)· {{ $history->actor_position }}@endif @if($history->actor_capacity)· {{ $history->actor_capacity }}@endif</small>@if($history->legal_basis)<small class="d-block text-secondary">Dasar kewenangan: {{ $history->legal_basis }}</small>@endif</div>@empty<div class="list-group-item text-secondary">Belum ada riwayat.</div>@endforelse
    </div></div>
</div>

<div class="col-xl-4">
    <div class="card dashboard-card mb-3"><div class="card-body"><h2 class="h6">Konfigurasi Layanan</h2><ul class="small mb-0 ps-3"><li>Persetujuan: {{ $proposal->proposalType->requires_approval ? 'Ya' : 'Tidak' }}</li><li>Surat: {{ $proposal->proposalType->requires_letter ? 'Ya' : 'Tidak' }}</li><li>Penerusan: {{ $proposal->proposalType->requires_forwarding ? 'Ya' : 'Tidak' }}</li><li>Hasil eksternal: {{ $proposal->proposalType->requires_external_result ? 'Ya' : 'Tidak' }}</li></ul></div></div>

    @can('update', $proposal)<div class="card dashboard-card mb-3"><div class="card-body"><h2 class="h6">Draft / Perbaikan</h2><a class="btn btn-primary w-100" href="{{ route('proposals.edit', $proposal) }}">Ubah & Lengkapi</a></div></div>@endcan
    @can('review', $proposal)<div class="card dashboard-card mb-3"><div class="card-body"><h2 class="h6">Verifikasi</h2><a class="btn btn-primary w-100" href="{{ route('proposals.review.edit', $proposal) }}">Buka Verifikasi</a></div></div>@endcan

    @can('approve', $proposal)<div class="card dashboard-card mb-3"><div class="card-body"><h2 class="h6">Keputusan Pejabat</h2><form method="POST" enctype="multipart/form-data" action="{{ route('approvals.store', $proposal) }}">@csrf<textarea class="form-control mb-2" name="note" rows="3" placeholder="Catatan keputusan"></textarea><input type="file" name="approval_document" accept="application/pdf" class="form-control mb-2"><div class="d-grid gap-2"><button name="decision" value="approved" class="btn btn-success" data-confirm="Setujui usulan ini?">Setujui</button><button name="decision" value="rejected" class="btn btn-outline-danger" data-confirm="Tolak usulan ini?">Tolak</button></div></form></div></div>@endcan

    @can('progress', $proposal)
        @if($proposal->status === \App\Enums\ProposalStatus::Approved)
        <div class="card dashboard-card mb-3"><div class="card-body"><h2 class="h6">Mulai Proses Administrasi</h2><form method="POST" action="{{ route('proposals.progress', $proposal) }}">@csrf @method('PUT')<input type="hidden" name="status" value="dalam_proses"><textarea name="note" class="form-control mb-2" placeholder="Catatan proses"></textarea><button class="btn btn-primary w-100">Mulai Proses</button></form></div></div>
        @endif

        @if($proposal->status === \App\Enums\ProposalStatus::InProcess && $proposal->proposalType->requires_forwarding)
        <div class="card dashboard-card mb-3"><div class="card-body"><h2 class="h6">Penerusan ke Instansi/Sistem Berwenang</h2><form method="POST" enctype="multipart/form-data" action="{{ route('proposals.forwarding.store', $proposal) }}">@csrf<input name="destination_institution" class="form-control mb-2" placeholder="Instansi tujuan" required><input type="datetime-local" name="forwarded_at" value="{{ now()->format('Y-m-d\TH:i') }}" class="form-control mb-2" required><input name="reference_number" class="form-control mb-2" placeholder="Nomor pengantar/referensi"><textarea name="notes" class="form-control mb-2" placeholder="Catatan penerusan"></textarea><input type="file" name="document" accept="application/pdf" class="form-control mb-2"><button class="btn btn-primary w-100">Catat & Teruskan</button></form></div></div>
        @elseif($proposal->status === \App\Enums\ProposalStatus::InProcess && $proposal->proposalType->requires_external_result)
        <div class="card dashboard-card mb-3"><div class="card-body"><h2 class="h6">Menunggu Hasil</h2><form method="POST" action="{{ route('proposals.progress', $proposal) }}">@csrf @method('PUT')<input type="hidden" name="status" value="menunggu_hasil"><textarea name="note" class="form-control mb-2" placeholder="Catatan"></textarea><button class="btn btn-outline-primary w-100">Set Menunggu Hasil</button></form></div></div>
        @endif

        @if($proposal->status === \App\Enums\ProposalStatus::AwaitingResult && $proposal->proposalType->requires_external_result)
        <div class="card dashboard-card mb-3"><div class="card-body"><h2 class="h6">Catat Hasil Eksternal</h2><form method="POST" enctype="multipart/form-data" action="{{ route('proposals.result.store', $proposal) }}">@csrf<input name="result_status" class="form-control mb-2" placeholder="Hasil/status" required><input type="date" name="result_date" value="{{ now()->format('Y-m-d') }}" class="form-control mb-2" required><input name="reference_number" class="form-control mb-2" placeholder="Nomor hasil/referensi"><textarea name="notes" class="form-control mb-2" placeholder="Catatan hasil"></textarea><input type="file" name="document" accept="application/pdf" class="form-control mb-2"><button class="btn btn-primary w-100">Simpan Hasil</button></form></div></div>
        @endif

        @if(in_array($proposal->status, [\App\Enums\ProposalStatus::InProcess, \App\Enums\ProposalStatus::Forwarded, \App\Enums\ProposalStatus::AwaitingResult], true))
        <div class="card dashboard-card mb-3"><div class="card-body"><h2 class="h6">Penyelesaian</h2><form method="POST" action="{{ route('proposals.progress', $proposal) }}">@csrf @method('PUT')<input type="hidden" name="status" value="selesai"><textarea name="note" class="form-control mb-2" placeholder="Catatan penyelesaian"></textarea><button class="btn btn-success w-100">Tandai Selesai</button></form><small class="d-block text-secondary mt-2">Sistem akan memvalidasi surat, penerusan, dan hasil eksternal hanya bila dipersyaratkan jenis layanan.</small></div></div>
        @endif
    @endcan

    @can('manageLetter', $proposal)<div class="card dashboard-card mb-3"><div class="card-body"><h2 class="h6">Surat Hasil</h2><a href="{{ route('letters.index') }}" class="btn btn-sm btn-light w-100 mb-2">Daftar finalisasi surat</a><a href="{{ route('letters.edit', $proposal) }}" class="btn btn-outline-primary w-100">Siapkan / Ubah Surat</a></div></div>@endcan
    @can('finalizeLetter', $proposal)@if($proposal->letter?->status === \App\Enums\LetterStatus::Ready)<div class="card dashboard-card mb-3"><div class="card-body"><h2 class="h6">Finalisasi Surat</h2>@if($proposal->letter->latestVersion)<a class="btn btn-success w-100" href="{{ route('letters.print', $proposal) }}">Periksa &amp; finalisasi DOCX</a>@else<form method="POST" action="{{ route('letters.finalize', $proposal) }}">@csrf<button class="btn btn-success w-100" data-confirm="Finalisasi surat sebagai pejabat berwenang?">Finalisasi Surat</button></form>@endif</div></div>@endif
@endcan
</div></div>
@endsection
