@extends('layouts.app')

@section('title', 'Jenis Usulan')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-4">
    <div>
        <div class="page-kicker">MASTER LAYANAN</div>
        <h1 class="h3 mb-1">Jenis Usulan Kepegawaian</h1>
        <p class="text-secondary mb-0">
            Atur karakteristik proses dan persyaratan tiap layanan tanpa mengubah kode aplikasi.
        </p>
    </div>

    <a href="{{ route('master.proposal-types.create') }}" class="btn btn-primary">
        <i class="bi bi-plus-lg me-1"></i>Tambah Jenis
    </a>
</div>

@if(session('status'))
    <div class="alert alert-success alert-dismissible fade show" role="alert">
        {{ session('status') }}
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
    </div>
@endif

@if(session('error'))
    <div class="alert alert-danger alert-dismissible fade show" role="alert">
        {{ session('error') }}
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
    </div>
@endif

<div class="card app-card">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead>
                <tr>
                    <th>Kode</th>
                    <th>Nama</th>
                    <th>Dokumen</th>
                    <th>Tahapan Kondisional</th>
                    <th>Status</th>
                    <th>Aksi</th>
                </tr>
            </thead>

            <tbody>
                @forelse($types as $type)
                    <tr>
                        <td>
                            <span class="badge text-bg-light">
                                {{ $type->code }}
                            </span>
                        </td>

                        <td>
                            <strong>{{ $type->name }}</strong>
                            <small class="d-block text-secondary">
                                {{ \Illuminate\Support\Str::limit($type->description, 80) }}
                            </small>
                        </td>

                        <td>{{ $type->requirements_count }} persyaratan</td>

                        <td>
                            <div class="d-flex flex-wrap gap-1">
                                <span class="badge {{ $type->requires_approval ? 'text-bg-primary' : 'text-bg-light' }}">
                                    Approval
                                </span>
                                <span class="badge {{ $type->requires_letter ? 'text-bg-primary' : 'text-bg-light' }}">
                                    Surat
                                </span>
                                <span class="badge {{ $type->requires_forwarding ? 'text-bg-info' : 'text-bg-light' }}">
                                    Penerusan
                                </span>
                                <span class="badge {{ $type->requires_external_result ? 'text-bg-warning' : 'text-bg-light' }}">
                                    Hasil
                                </span>
                            </div>
                        </td>

                        <td>
                            <span class="badge text-bg-{{ $type->is_active ? 'success' : 'secondary' }}">
                                {{ $type->is_active ? 'Aktif' : 'Nonaktif' }}
                            </span>
                        </td>

                        <td>
                            <div class="d-flex flex-wrap gap-2">
                                <a
                                    class="btn btn-sm btn-outline-primary"
                                    href="{{ route('master.proposal-types.edit', $type) }}"
                                >
                                    Kelola
                                </a>

                                <form
                                    method="POST"
                                    action="{{ route('master.proposal-types.destroy', $type) }}"
                                    onsubmit="return confirm('Yakin ingin menghapus jenis usulan {{ $type->name }}? Persyaratan yang terkait juga dapat ikut terhapus.');"
                                >
                                    @csrf
                                    @method('DELETE')

                                    <button
                                        type="submit"
                                        class="btn btn-sm btn-outline-danger"
                                    >
                                        <i class="bi bi-trash me-1"></i>Hapus
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="text-center py-4 text-secondary">
                            Belum ada jenis layanan.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="card-footer bg-white">
        {{ $types->links() }}
    </div>
</div>
@endsection