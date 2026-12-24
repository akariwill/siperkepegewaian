@extends('layouts.app')

@section('title', 'Dashboard Administrator Sistem - '.config('app.name'))

@section('content')
    <div class="mb-4">
        <h1 class="h4 fw-bold mb-1 text-dark">Dashboard Administrator Sistem</h1>
        <p class="text-muted small mb-0">Kelola keamanan akun, hak akses peran, dan konfigurasi tanpa akses operasional ke isi usulan.</p>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-12 col-md-6">
            <div class="stat-card h-100 d-flex align-items-center justify-content-between">
                <div>
                    <span class="text-uppercase fw-semibold text-muted" style="font-size: 0.75rem; letter-spacing: 0.04em;">Akun Pengguna</span>
                    <div class="display-6 fw-bold mt-1 text-dark">{{ $users }}</div>
                    <small class="text-muted" style="font-size: 0.775rem;">Total akun terdaftar dalam sistem</small>
                </div>
                <div class="stat-icon stat-icon-primary">
                    <i class="bi bi-people-fill"></i>
                </div>
            </div>
        </div>
        <div class="col-12 col-md-6">
            <div class="stat-card h-100 d-flex align-items-center justify-content-between">
                <div>
                    <span class="text-uppercase fw-semibold text-muted" style="font-size: 0.75rem; letter-spacing: 0.04em;">Data Pegawai</span>
                    <div class="display-6 fw-bold mt-1 text-primary">{{ $employees }}</div>
                    <small class="text-muted" style="font-size: 0.775rem;">Total data master ASN / Pegawai</small>
                </div>
                <div class="stat-icon stat-icon-info">
                    <i class="bi bi-person-badge-fill"></i>
                </div>
            </div>
        </div>
    </div>

    <div class="card dashboard-card">
        <div class="card-header bg-white py-3">
            <div class="d-flex align-items-center gap-2">
                <i class="bi bi-activity text-primary fs-5"></i>
                <span class="fw-bold text-dark">Aktivitas Sistem Terbaru</span>
            </div>
            <a href="{{ route('system.audit.index') }}" class="btn btn-sm btn-soft-primary">
                <span>Buka Audit Log</span>
                <i class="bi bi-arrow-right"></i>
            </a>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th>Waktu Kejadian</th>
                        <th>Pengguna Pelaksana</th>
                        <th>Tindakan / Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($recentAudits as $log)
                        <tr>
                            <td>
                                <span class="font-monospace text-dark">{{ $log->created_at->format('d M Y, H:i') }}</span>
                                <small class="d-block text-muted">{{ $log->created_at->diffForHumans() }}</small>
                            </td>
                            <td>
                                <div class="d-flex align-items-center gap-2">
                                    <div class="rounded-circle bg-light border d-flex align-items-center justify-content-center fw-semibold text-secondary" style="width: 2rem; height: 2rem; font-size: 0.75rem;">
                                        <i class="bi bi-person"></i>
                                    </div>
                                    <span class="fw-semibold text-dark">{{ $log->user?->name ?? 'Sistem Otomatis' }}</span>
                                </div>
                            </td>
                            <td>
                                <span class="badge bg-light text-dark border font-monospace">{{ $log->action }}</span>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="3" class="py-5">
                                <div class="empty-state py-2">
                                    <div class="empty-state-icon">
                                        <i class="bi bi-journal-check"></i>
                                    </div>
                                    <div class="empty-state-title">Belum ada aktivitas</div>
                                    <p class="empty-state-text">Saat ini belum ada log aktivitas sistem yang terekam.</p>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
