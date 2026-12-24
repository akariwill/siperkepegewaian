<div class="row g-3 mb-4">
    <div class="col-12 col-md-4">
        <div class="stat-card h-100 d-flex align-items-center justify-content-between">
            <div>
                <span class="text-uppercase fw-semibold text-muted" style="font-size: 0.75rem; letter-spacing: 0.04em;">Total Usulan</span>
                <div class="display-6 fw-bold mt-1 text-dark">{{ $total }}</div>
                <small class="text-muted" style="font-size: 0.775rem;">Semua riwayat pengajuan</small>
            </div>
            <div class="stat-icon stat-icon-primary">
                <i class="bi bi-folder2"></i>
            </div>
        </div>
    </div>
    <div class="col-12 col-md-4">
        <div class="stat-card h-100 d-flex align-items-center justify-content-between">
            <div>
                <span class="text-uppercase fw-semibold text-warning" style="font-size: 0.75rem; letter-spacing: 0.04em;">Sedang Diproses</span>
                <div class="display-6 fw-bold mt-1 text-primary">{{ $active }}</div>
                <small class="text-muted" style="font-size: 0.775rem;">Menunggu / dalam verifikasi</small>
            </div>
            <div class="stat-icon stat-icon-warning">
                <i class="bi bi-hourglass-split"></i>
            </div>
        </div>
    </div>
    <div class="col-12 col-md-4">
        <div class="stat-card h-100 d-flex align-items-center justify-content-between">
            <div>
                <span class="text-uppercase fw-semibold text-success" style="font-size: 0.75rem; letter-spacing: 0.04em;">Usulan Selesai</span>
                <div class="display-6 fw-bold mt-1 text-success">{{ $completed }}</div>
                <small class="text-muted" style="font-size: 0.775rem;">Telah disetujui / terbit surat</small>
            </div>
            <div class="stat-icon stat-icon-success">
                <i class="bi bi-check-circle"></i>
            </div>
        </div>
    </div>
</div>

@include('dashboard._recent')
