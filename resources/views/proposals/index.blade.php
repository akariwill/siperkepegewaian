@extends('layouts.app')

@section('title', 'Usulan Kepegawaian - '.config('app.name'))

@section('content')
<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
    <div>
        <h1 class="h4 fw-bold mb-1 text-dark">Usulan Kepegawaian</h1>
        <p class="text-muted small mb-0">Pengajuan, penelaahan berkas, dan pemantauan proses layanan kepegawaian.</p>
    </div>
    @can('create', \App\Models\Proposal::class)
        <div>
            <a href="{{ route('proposals.create') }}" class="btn btn-primary shadow-sm">
                <i class="bi bi-plus-circle"></i>
                <span>Buat Usulan Baru</span>
            </a>
        </div>
    @endcan
</div>

<div class="card mb-4 border-0 shadow-sm">
    <div class="card-body p-3 p-md-4">
        <form method="GET" action="{{ route('proposals.index') }}">
            <div class="row g-2 align-items-center">
                <div class="col-12 col-md-4">
                    <div class="input-group">
                        <span class="input-group-text bg-white border-end-0 text-muted"><i class="bi bi-search"></i></span>
                        <input
                            class="form-control border-start-0 ps-0"
                            name="search"
                            value="{{ request('search') }}"
                            placeholder="Cari nomor, NIP, nama, subjek..."
                        >
                    </div>
                </div>
                <div class="col-12 col-md-3">
                    <select class="form-select" name="proposal_type_id">
                        <option value="">Semua Jenis Usulan</option>
                        @foreach($types as $type)
                            <option value="{{ $type->id }}" @selected(request('proposal_type_id') == $type->id)>{{ $type->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-12 col-md-3">
                    <select class="form-select" name="status">
                        <option value="">Semua Status</option>
                        @foreach(\App\Enums\ProposalStatus::cases() as $status)
                            <option value="{{ $status->value }}" @selected(request('status') === $status->value)>{{ $status->label() }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-12 col-md-2 d-flex gap-2">
                    <button type="submit" class="btn btn-primary flex-grow-1">
                        <i class="bi bi-funnel"></i>
                        <span>Filter</span>
                    </button>
                    @if(request()->hasAny(['search', 'proposal_type_id', 'status']))
                        <a href="{{ route('proposals.index') }}" class="btn btn-outline-secondary" title="Reset filter">
                            <i class="bi bi-arrow-counterclockwise"></i>
                        </a>
                    @endif
                </div>
            </div>
        </form>
    </div>
</div>

<div class="card dashboard-card">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead>
                <tr>
                    <th>Nomor Register</th>
                    <th>Pegawai Pengusul</th>
                    <th>Jenis Usulan</th>
                    <th>Subjek Usulan</th>
                    <th>Status</th>
                    <th>Tanggal Pengajuan</th>
                    <th class="text-end">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($proposals as $proposal)
                    <tr>
                        <td class="text-nowrap">
                            <span class="font-monospace fw-semibold text-dark">{{ $proposal->reference_number }}</span>
                        </td>
                        <td>
                            <div class="fw-semibold text-dark">{{ $proposal->employee->name }}</div>
                            <small class="text-muted d-block">NIP. {{ $proposal->employee->nip }}</small>
                        </td>
                        <td>
                            <span class="badge bg-light text-dark border">{{ $proposal->proposalType->name }}</span>
                        </td>
                        <td>
                            <span class="text-dark">{{ Str::limit($proposal->subject, 45) }}</span>
                        </td>
                        <td>
                            <span class="badge text-bg-{{ $proposal->status->badge() }}">
                                {{ $proposal->status->label() }}
                            </span>
                        </td>
                        <td class="text-nowrap">
                            <span class="text-dark">{{ $proposal->created_at->format('d M Y') }}</span>
                            <small class="text-muted d-block">{{ $proposal->created_at->format('H:i') }} WIB</small>
                        </td>
                        <td class="text-end text-nowrap">
                            <a class="btn btn-sm btn-outline-primary" href="{{ route('proposals.show', $proposal) }}">
                                <span>Detail</span>
                                <i class="bi bi-chevron-right"></i>
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="py-5">
                            <div class="empty-state py-3">
                                <div class="empty-state-icon">
                                    <i class="bi bi-folder-x"></i>
                                </div>
                                <div class="empty-state-title">Tidak ada data usulan</div>
                                <p class="empty-state-text">
                                    @if(request()->hasAny(['search', 'proposal_type_id', 'status']))
                                        Tidak ditemukan usulan yang sesuai dengan kriteria pencarian Anda. Silakan coba atur ulang filter.
                                    @else
                                        Belum ada data usulan kepegawaian yang diajukan dalam sistem.
                                    @endif
                                </p>
                                @can('create', \App\Models\Proposal::class)
                                    <a href="{{ route('proposals.create') }}" class="btn btn-sm btn-primary">
                                        <i class="bi bi-plus-circle"></i>
                                        <span>Buat Usulan Baru</span>
                                    </a>
                                @endcan
                            </div>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if($proposals->hasPages())
        <div class="card-footer bg-white py-3">
            {{ $proposals->links() }}
        </div>
    @endif
</div>
@endsection

