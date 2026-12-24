<div class="modal fade" id="employeeQuickAddModal" tabindex="-1" aria-labelledby="employeeQuickAddModalTitle" aria-hidden="true" data-bs-backdrop="static">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content shadow-lg border-0">
            <form id="employeeQuickAddForm" action="{{ route('employees.quick-add') }}" method="POST" novalidate>
                @csrf
                <div class="modal-header bg-primary text-white py-3 px-4">
                    <div class="d-flex align-items-center gap-2">
                        <i class="bi bi-person-plus-fill fs-5" aria-hidden="true"></i>
                        <div>
                            <h5 class="modal-title h6 fw-bold mb-0 text-white" id="employeeQuickAddModalTitle">Tambah Pegawai Baru ke Master Data</h5>
                            <small class="text-white-50">Data langsung tersimpan ke Master Data Pegawai dan terpilih otomatis di formulir.</small>
                        </div>
                    </div>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>

                <div class="modal-body p-4">
                    <div class="alert alert-danger d-none mb-3" data-modal-general-error role="alert"></div>

                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label fw-semibold" for="quickAddNip">NIP <span class="text-danger">*</span></label>
                            <input
                                type="text"
                                class="form-control"
                                id="quickAddNip"
                                name="nip"
                                placeholder="Contoh: 198801012020121001"
                                maxlength="30"
                                required
                                autocomplete="off"
                            >
                            <div class="invalid-feedback" data-error-for="nip"></div>
                            <div class="form-text small">Nomor Induk Pegawai unik 18 digit untuk PNS atau format resmi PPPK.</div>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label fw-semibold" for="quickAddName">Nama Lengkap <span class="text-danger">*</span></label>
                            <input
                                type="text"
                                class="form-control"
                                id="quickAddName"
                                name="name"
                                placeholder="Nama lengkap beserta gelar bila ada"
                                maxlength="255"
                                required
                                autocomplete="off"
                            >
                            <div class="invalid-feedback" data-error-for="name"></div>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label fw-semibold" for="quickAddStatus">Status Kepegawaian <span class="text-danger">*</span></label>
                            <select class="form-select" id="quickAddStatus" name="employment_status" required>
                                <option value="">-- Pilih Status --</option>
                                @foreach($statuses as $status)
                                    <option value="{{ $status->value }}">{{ $status->label() }}</option>
                                @endforeach
                            </select>
                            <div class="invalid-feedback" data-error-for="employment_status"></div>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label fw-semibold" for="quickAddRank">Pangkat / Golongan</label>
                            <input
                                type="text"
                                class="form-control"
                                id="quickAddRank"
                                name="rank"
                                placeholder="Contoh: Penata Muda / III.a"
                                maxlength="100"
                                autocomplete="off"
                            >
                            <div class="invalid-feedback" data-error-for="rank"></div>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label fw-semibold" for="quickAddPosition">Jabatan <span class="text-danger">*</span></label>
                            <select class="form-select" id="quickAddPosition" name="position_id" required>
                                <option value="">-- Pilih Jabatan --</option>
                                @foreach($positions as $position)
                                    <option value="{{ $position->id }}">{{ $position->name }}</option>
                                @endforeach
                            </select>
                            <div class="invalid-feedback" data-error-for="position_id"></div>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label fw-semibold" for="quickAddWorkUnit">Unit Kerja <span class="text-danger">*</span></label>
                            <select class="form-select" id="quickAddWorkUnit" name="work_unit_id" required>
                                <option value="">-- Pilih Unit Kerja --</option>
                                @foreach($workUnits as $unit)
                                    <option value="{{ $unit->id }}">{{ $unit->name }}</option>
                                @endforeach
                            </select>
                            <div class="invalid-feedback" data-error-for="work_unit_id"></div>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label fw-semibold" for="quickAddActive">Status Aktif <span class="text-danger">*</span></label>
                            <select class="form-select" id="quickAddActive" name="is_active" required>
                                <option value="1" selected>Aktif (Bisa dipilih di transaksi)</option>
                                <option value="0">Nonaktif</option>
                            </select>
                            <div class="invalid-feedback" data-error-for="is_active"></div>
                        </div>
                    </div>
                </div>

                <div class="modal-footer bg-light px-4 py-3 border-top d-flex justify-content-between">
                    <span class="text-muted small"><i class="bi bi-shield-check me-1"></i>Tersimpan langsung ke database resmi.</span>
                    <div class="d-flex gap-2">
                        <button type="button" class="btn btn-outline-secondary px-3" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-primary px-4 d-inline-flex align-items-center gap-2" id="quickAddSubmitBtn">
                            <span class="spinner-border spinner-border-sm d-none" role="status" aria-hidden="true"></span>
                            <span class="btn-text">Simpan & Pilih Pegawai</span>
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>
