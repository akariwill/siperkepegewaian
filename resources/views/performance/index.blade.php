@extends('layouts.app')
@section('title', 'Penilaian Kinerja')
@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-4">
    <div><span class="page-kicker">Data Kepegawaian</span><h1 class="h3 mb-1">Penilaian Kinerja</h1><p class="text-secondary mb-0">Data kinerja terintegrasi dengan Master Data Pegawai dan dapat menjadi persyaratan layanan tertentu.</p></div>
    @can('create', \App\Models\PerformanceAssessment::class)<a href="{{ route('performance-assessments.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg me-1"></i>Tambah Penilaian</a>@endcan
</div>
<div class="card app-card"><div class="table-responsive"><table class="table table-hover align-middle mb-0"><thead><tr><th>Pegawai</th><th>Penilai</th><th>Periode</th><th>Nilai</th><th>Predikat</th><th>Status</th><th>Dicatat Oleh</th><th>Dokumen</th><th>Aksi</th></tr></thead><tbody>
@forelse($assessments as $assessment)
<tr><td><strong>{{ $assessment->employee->name }}</strong><small class="d-block text-muted">NIP {{ $assessment->employee->nip }}</small></td><td>{{ $assessment->assessor?->name ?? $assessment->assessor_name ?? '-' }}</td><td>{{ $assessment->assessment_year }}<small class="d-block text-muted">{{ $assessment->assessment_date?->format('d-m-Y') ?? '-' }}</small></td><td>{{ $assessment->score }}</td><td>{{ $assessment->predicate }}</td><td><span class="badge text-bg-{{ $assessment->status === 'verified' ? 'success' : 'warning' }}">{{ $assessment->status === 'verified' ? 'Terverifikasi' : 'Belum Diverifikasi' }}</span></td><td>{{ $assessment->recorder?->name ?? '-' }}</td><td>@if($assessment->document_path)<a class="btn btn-sm btn-outline-primary" href="{{ route('performance-assessments.download', $assessment) }}">Unduh</a>@else<span class="text-muted">-</span>@endif</td><td>@can('update', $assessment)<a href="{{ route('performance-assessments.edit', $assessment) }}" class="btn btn-sm btn-outline-primary">Ubah</a>@endcan</td></tr>
@empty<tr><td colspan="9"><div class="empty-state py-5"><div class="empty-state-icon"><i class="bi bi-clipboard2-data"></i></div><div class="empty-state-title">Belum ada penilaian kinerja</div><div class="empty-state-text">Penilaian yang dicatat Admin Kepegawaian akan tampil di sini.</div></div></td></tr>@endforelse
</tbody></table></div><div class="card-footer bg-white">{{ $assessments->links() }}</div></div>
@endsection
