@php
    $selectedType = old('proposal_type_id', $proposal->proposal_type_id);

    $formEmployee = $proposal->exists
        ? $proposal->employee
        : auth()->user()->employee;
@endphp

<div class="proposal-form-section mb-4">
    <div class="section-heading mb-3">
        <span class="section-icon bg-primary-subtle text-primary">
            <i class="bi bi-person-vcard"></i>
        </span>

        <div>
            <span class="section-eyebrow">DATA PEGAWAI</span>
            <h2 class="h6 mb-1">Identitas Pengusul</h2>
            <p class="text-secondary small mb-0">
                Data berasal dari Master Data Pegawai dan tidak diubah melalui formulir usulan.
            </p>
        </div>
    </div>

    @if($formEmployee)
        <div class="employee-identity-panel p-3 p-md-4">
            {{-- Nama pegawai --}}
            <div class="d-flex align-items-start gap-3 pb-3 mb-3 border-bottom">
                <span class="avatar-soft flex-shrink-0">
                    <i class="bi bi-person"></i>
                </span>

                <div class="flex-grow-1 min-w-0">
                    <div class="small text-secondary mb-1">Nama Pegawai</div>
                    <div class="fw-semibold fs-5 text-dark text-break">
                        {{ $formEmployee->name }}
                    </div>
                </div>
            </div>

            {{-- Metadata pegawai --}}
            <div class="row g-3">
                <div class="col-12 col-md-6">
                    <div class="small text-secondary mb-1">NIP</div>
                    <div class="fw-semibold text-dark text-break">
                        {{ $formEmployee->nip }}
                    </div>
                </div>

                <div class="col-12 col-md-6">
                    <div class="small text-secondary mb-1">Jabatan</div>
                    <div class="fw-semibold text-dark text-break">
                        {{ $formEmployee->position?->name ?? '-' }}
                    </div>
                </div>

                <div class="col-12">
                    <div class="small text-secondary mb-1">Unit Kerja</div>
                    <div class="fw-semibold text-dark text-break">
                        {{ $formEmployee->workUnit?->name ?? '-' }}
                    </div>
                </div>
            </div>
        </div>
    @else
        <div class="alert alert-warning mb-0 d-flex align-items-start gap-2" role="alert">
            <i class="bi bi-exclamation-triangle mt-1"></i>
            <div>
                Akun ini belum terhubung dengan Master Data Pegawai.
                Hubungi Admin Kepegawaian.
            </div>
        </div>
    @endif
</div>

<div class="proposal-form-section pt-4 border-top">
    <div class="section-heading mb-3">
        <span class="section-icon bg-info-subtle text-info-emphasis">
            <i class="bi bi-file-earmark-text"></i>
        </span>

        <div>
            <span class="section-eyebrow">DATA PENGAJUAN</span>
            <h2 class="h6 mb-1">Informasi Usulan</h2>
            <p class="text-secondary small mb-0">
                Pilih layanan dan lengkapi informasi yang diperlukan untuk proses administrasi.
            </p>
        </div>
    </div>

    <div class="row g-3">
        {{-- Jenis Usulan --}}
        <div class="col-md-6">
            <label class="form-label" for="proposalType">
                Jenis Usulan
                <span class="text-danger">*</span>
            </label>

            <select
                id="proposalType"
                name="proposal_type_id"
                class="form-select @error('proposal_type_id') is-invalid @enderror"
                required
            >
                <option value="">-- Pilih jenis layanan usulan --</option>

                @foreach($types as $type)
                    @php
                        $requirementsPayload = $type->requirements
                            ->where('is_active', true)
                            ->map(fn ($requirement) => [
                                'name' => $requirement->name,
                                'is_required' => (bool) $requirement->is_required,
                                'requires_performance' => (bool) $requirement->requires_performance,
                                'performance_years' => (int) $requirement->performance_years,
                                'allowed_extensions' => $requirement->allowed_extensions,
                                'max_kb' => (int) $requirement->max_kb,
                            ])
                            ->values()
                            ->toJson();
                    @endphp

                    <option
                        value="{{ $type->id }}"
                        data-leave="{{ $type->is_leave ? '1' : '0' }}"
                        data-requirements="{{ base64_encode($requirementsPayload) }}"
                        data-approval="{{ $type->requires_approval ? '1' : '0' }}"
                        data-letter="{{ $type->requires_letter ? '1' : '0' }}"
                        data-forwarding="{{ $type->requires_forwarding ? '1' : '0' }}"
                        data-external-result="{{ $type->requires_external_result ? '1' : '0' }}"
                        @selected($selectedType == $type->id)
                    >
                        {{ $type->name }}
                    </option>
                @endforeach
            </select>

            @error('proposal_type_id')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror

            <div class="form-text">
                Persyaratan dokumen mengikuti konfigurasi layanan yang dipilih.
            </div>
        </div>

        {{-- Subjek --}}
        <div class="col-md-6">
            <label class="form-label" for="subject">
                Subjek Usulan
                <span class="text-danger">*</span>
            </label>

            <input
                type="text"
                id="subject"
                name="subject"
                class="form-control @error('subject') is-invalid @enderror"
                value="{{ old('subject', $proposal->subject) }}"
                placeholder="Ringkasan usulan kepegawaian"
                maxlength="255"
                required
            >

            @error('subject')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror

            <div class="form-text">
                Gunakan judul singkat dan jelas.
            </div>
        </div>

        {{-- Deskripsi --}}
        <div class="col-12">
            <label class="form-label" for="description">
                Uraian / Keterangan Tambahan
            </label>

            <textarea
                id="description"
                name="description"
                class="form-control @error('description') is-invalid @enderror"
                rows="4"
                placeholder="Tuliskan rincian usulan yang perlu diketahui petugas..."
            >{{ old('description', $proposal->description) }}</textarea>

            @error('description')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>
    </div>

    {{-- Ringkasan persyaratan --}}
    <div
        id="serviceRequirementPreview"
        class="service-requirement-preview mt-3 d-none"
        aria-live="polite"
    >
        <div class="d-flex gap-2 align-items-start">
            <i class="bi bi-list-check text-primary mt-1"></i>

            <div class="flex-grow-1">
                <strong class="d-block mb-1">
                    Ringkasan Persyaratan Layanan
                </strong>

                <div
                    id="serviceRequirementBadges"
                    class="d-flex flex-wrap gap-1 mb-2"
                ></div>

                <div
                    id="serviceRequirementList"
                    class="small text-secondary mb-0"
                ></div>
            </div>
        </div>
    </div>
</div>

{{-- Field khusus cuti --}}
<div
    id="leaveFields"
    class="card border-0 bg-primary-subtle p-3 p-md-4 mt-4 d-none"
    data-holiday-dates='@json($holidayDates ?? [])'
    data-collective-leave-dates='@json($collectiveLeaveDates ?? [])'
>
    <div class="d-flex align-items-center gap-2 mb-3 pb-2 border-bottom border-primary-subtle">
        <span class="section-icon bg-white text-primary">
            <i class="bi bi-calendar2-week"></i>
        </span>

        <div>
            <h6 class="fw-bold text-dark mb-0">
                Rincian Pengajuan Cuti
            </h6>

            <small class="text-muted">
                Diisi khusus untuk layanan cuti.
            </small>
        </div>
    </div>

    <div class="row g-3">
        {{-- Jenis Cuti --}}
        <div class="col-md-6">
            <label class="form-label" for="leaveType">
                Jenis Cuti
            </label>

            <select
                id="leaveType"
                name="leave_type_id"
                class="form-select @error('leave_type_id') is-invalid @enderror"
            >
                <option value="">-- Pilih jenis cuti --</option>

                @foreach($leaveTypes as $leaveType)
                    @php
                        $leaveCode = strtoupper((string) $leaveType->code);
                        $leaveName = strtolower((string) $leaveType->name);

                        $isMaternityLeave = str_contains(
                            $leaveCode . ' ' . $leaveName,
                            'melahirkan'
                        );

                        $isCollectiveLeave = str_ends_with(
                            $leaveCode,
                            '-BERSAMA'
                        ) || str_contains(
                            $leaveName,
                            'cuti bersama'
                        );

                        $maxMonths = match ($leaveCode) {
                            'PNS-BESAR' => 3,
                            'PNS-ALASAN-PENTING' => 1,
                            'PNS-CLTN' => 36,
                            default => 0,
                        };
                    @endphp

                    <option
                        value="{{ $leaveType->id }}"
                        data-maternity="{{ $isMaternityLeave ? '1' : '0' }}"
                        data-collective="{{ $isCollectiveLeave ? '1' : '0' }}"
                        data-max-days="{{ $leaveType->max_days ?? '' }}"
                        data-day-basis="{{ $leaveType->day_basis->value }}"
                        data-max-months="{{ $maxMonths }}"
                        @selected(
                            old(
                                'leave_type_id',
                                $proposal->leaveRequest?->leave_type_id
                            ) == $leaveType->id
                        )
                    >
                        {{ $leaveType->name }}
                        — {{ $leaveType->employment_status->label() }}
                    </option>
                @endforeach
            </select>

            @error('leave_type_id')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>

        {{-- Tanggal Mulai --}}
        <div class="col-md-3">
            <label class="form-label" for="startDate">
                Tanggal Mulai Cuti
            </label>

            <input
                type="date"
                id="startDate"
                name="start_date"
                class="form-control @error('start_date') is-invalid @enderror"
                value="{{ old(
                    'start_date',
                    $proposal->leaveRequest?->start_date?->format('Y-m-d')
                ) }}"
            >

            @error('start_date')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>

        {{-- Tanggal Selesai --}}
        <div class="col-md-3">
            <label class="form-label" for="endDate">
                Tanggal Selesai Cuti
            </label>

            <input
                type="date"
                id="endDate"
                name="end_date"
                class="form-control @error('end_date') is-invalid @enderror"
                value="{{ old(
                    'end_date',
                    $proposal->leaveRequest?->end_date?->format('Y-m-d')
                ) }}"
                aria-describedby="endDateHelp"
            >

            @error('end_date')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror

            <div id="endDateHelp" class="form-text d-none">
                Tanggal selesai akan disesuaikan dengan ketentuan jenis cuti.
            </div>
        </div>

        {{-- Alasan --}}
        <div class="col-12">
            <label class="form-label" for="reason">
                Alasan Pelaksanaan Cuti
            </label>

            <textarea
                id="reason"
                name="reason"
                class="form-control @error('reason') is-invalid @enderror"
                rows="3"
                placeholder="Jelaskan alasan atau keperluan cuti..."
            >{{ old('reason', $proposal->leaveRequest?->reason) }}</textarea>

            @error('reason')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>

        {{-- Alamat/Kontak --}}
        <div class="col-12">
            <label class="form-label" for="addressDuringLeave">
                Alamat / Kontak Selama Cuti
            </label>

            <textarea
                id="addressDuringLeave"
                name="address_during_leave"
                class="form-control @error('address_during_leave') is-invalid @enderror"
                rows="2"
                placeholder="Diisi bila diperlukan"
            >{{ old(
                'address_during_leave',
                $proposal->leaveRequest?->address_during_leave
            ) }}</textarea>

            @error('address_during_leave')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>
    </div>
</div>