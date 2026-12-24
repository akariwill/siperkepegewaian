<div class="card dashboard-card">
    <div class="card-header bg-white py-3">
        <div class="d-flex align-items-center gap-2">
            <i class="bi bi-clock-history text-primary fs-5"></i>
            <span class="fw-bold text-dark">Usulan Terbaru</span>
        </div>
        <a href="{{ route('proposals.index') }}" class="btn btn-sm btn-soft-primary">
            <span>Lihat Semua</span>
            <i class="bi bi-arrow-right"></i>
        </a>
    </div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead>
                <tr>
                    <th>Nomor Register</th>
                    <th>Pegawai</th>
                    <th>Jenis Layanan</th>
                    <th>Status</th>
                    <th class="text-end">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($recentProposals as $proposal)
                    <tr>
                        <td>
                            <span class="font-monospace fw-semibold text-dark">{{ $proposal->reference_number }}</span>
                            <small class="d-block text-muted">{{ $proposal->created_at->format('d M Y, H:i') }}</small>
                        </td>
                        <td>
                            <div class="fw-semibold text-dark">{{ $proposal->employee->name }}</div>
                            <small class="text-muted d-block">NIP. {{ $proposal->employee->nip }}</small>
                        </td>
                        <td>
                            <span class="badge bg-light text-dark border">{{ $proposal->proposalType->name }}</span>
                        </td>
                        <td>
                            <span class="badge text-bg-{{ $proposal->status->badge() }}">
                                {{ $proposal->status->label() }}
                            </span>
                        </td>
                        <td class="text-end">
                            <a href="{{ route('proposals.show', $proposal) }}" class="btn btn-sm btn-outline-primary">
                                <span>Detail</span>
                                <i class="bi bi-chevron-right"></i>
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="py-5">
                            <div class="empty-state py-2">
                                <div class="empty-state-icon">
                                    <i class="bi bi-inbox"></i>
                                </div>
                                <div class="empty-state-title">Belum ada usulan</div>
                                <p class="empty-state-text">Saat ini belum ada pengajuan usulan kepegawaian yang tercatat dalam sistem.</p>
                            </div>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
