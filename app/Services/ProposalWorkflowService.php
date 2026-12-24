<?php

namespace App\Services;

use App\Enums\ApprovalDecision;
use App\Enums\LetterStatus;
use App\Enums\ProposalStatus;
use App\Enums\UserRole;
use App\Enums\VerificationStatus;
use App\Models\AuthorityAssignment;
use App\Models\LeaveRequest;
use App\Models\LeaveType;
use App\Models\Proposal;
use App\Models\User;
use App\Notifications\ProposalStatusChanged;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class ProposalWorkflowService
{
    public function __construct(
        private LeaveDurationService $leaveDuration,
        private AuditService $audit
    ) {}

    /** @param array<string, mixed> $data */
    public function create(User $user, array $data): Proposal
    {
        abort_unless(
            $user->employee_id,
            422,
            'Akun pegawai belum terhubung dengan Master Data Pegawai.'
        );

        return DB::transaction(function () use ($user, $data): Proposal {
            $user->loadMissing('employee');

            $proposal = Proposal::query()->create([
                'reference_number' => $this->newReference(),
                'employee_id' => $user->employee_id,
                'proposal_type_id' => $data['proposal_type_id'],
                'origin_work_unit_id' => $user->employee?->work_unit_id,
                'status' => ProposalStatus::Draft,
                'subject' => $data['subject'],
                'description' => $data['description'] ?? null,
                'created_by' => $user->id,
                'updated_by' => $user->id,
            ]);

            $this->saveLeave($proposal, $data);

            $this->history(
                $proposal,
                null,
                ProposalStatus::Draft,
                'Usulan dibuat.',
                $user
            );

            $this->audit->record(
                'proposal.created',
                $proposal,
                [],
                $proposal->only([
                    'reference_number',
                    'employee_id',
                    'proposal_type_id',
                    'origin_work_unit_id',
                    'subject',
                ])
            );

            return $proposal;
        });
    }

    /** @param array<string, mixed> $data */
    public function update(
        Proposal $proposal,
        User $user,
        array $data
    ): Proposal {
        abort_unless(
            in_array(
                $proposal->status,
                [
                    ProposalStatus::Draft,
                    ProposalStatus::RevisionRequired,
                ],
                true
            ),
            422,
            'Usulan tidak dapat diubah pada status ini.'
        );

        return DB::transaction(function () use (
            $proposal,
            $user,
            $data
        ): Proposal {
            $old = $proposal->only([
                'proposal_type_id',
                'subject',
                'description',
            ]);

            $proposal->update([
                'proposal_type_id' => $data['proposal_type_id'],
                'subject' => $data['subject'],
                'description' => $data['description'] ?? null,
                'updated_by' => $user->id,
            ]);

            $this->saveLeave($proposal, $data);

            $this->audit->record(
                'proposal.updated',
                $proposal,
                $old,
                $proposal->only([
                    'proposal_type_id',
                    'subject',
                    'description',
                ])
            );

            return $proposal;
        });
    }

    public function submit(Proposal $proposal, User $user): void
    {
        abort_unless(
            in_array(
                $proposal->status,
                [
                    ProposalStatus::Draft,
                    ProposalStatus::RevisionRequired,
                ],
                true
            ),
            422,
            'Usulan tidak dapat diajukan pada status ini.'
        );

        $this->validateCompleteness($proposal);

        // Pastikan kuota Cuti Tahunan kumulatif tidak terlampaui.
        $this->validateAnnualLeaveQuota($proposal);

        $isResubmission =
            $proposal->status === ProposalStatus::RevisionRequired;

        $target = $isResubmission
            ? ProposalStatus::Resubmitted
            : ProposalStatus::Submitted;

        $this->transition(
            $proposal,
            $target,
            $isResubmission
                ? 'Usulan telah diperbaiki dan diajukan kembali.'
                : 'Usulan dikirim untuk diverifikasi.',
            $user
        );

        $this->notifyRoles(
            $proposal,
            [UserRole::AdminKepegawaian],
            $isResubmission
                ? "Usulan {$proposal->reference_number} telah diperbaiki dan diajukan kembali."
                : "Usulan {$proposal->reference_number} menunggu verifikasi."
        );
    }

    public function review(
        Proposal $proposal,
        User $user,
        string $action,
        ?string $note
    ): void {
        abort_unless(
            in_array(
                $proposal->status,
                [
                    ProposalStatus::Submitted,
                    ProposalStatus::Resubmitted,
                    ProposalStatus::UnderVerification,
                ],
                true
            ),
            422,
            'Usulan tidak berada pada tahap verifikasi.'
        );

        if ($action === 'start') {
            $this->transition(
                $proposal,
                ProposalStatus::UnderVerification,
                $note ?: 'Verifikasi dimulai.',
                $user
            );

            $this->notifyEmployee(
                $proposal,
                'Usulan sedang diverifikasi oleh Admin Kepegawaian.'
            );

            return;
        }

        if ($action === 'revision') {
            $this->transition(
                $proposal,
                ProposalStatus::RevisionRequired,
                $note ?: 'Perbaikan data atau dokumen diperlukan.',
                $user
            );

            $this->notifyEmployee(
                $proposal,
                'Usulan perlu diperbaiki: '
                    . ($note ?: 'silakan periksa catatan verifikasi.')
            );

            return;
        }

        if ($action === 'reject') {
            $this->transition(
                $proposal,
                ProposalStatus::Rejected,
                $note ?: 'Usulan ditolak/tidak dapat diproses pada tahap verifikasi.',
                $user
            );

            $this->notifyEmployee(
                $proposal,
                'Usulan tidak dapat diproses: '
                    . ($note ?: 'silakan periksa catatan keputusan.')
            );

            return;
        }

        abort_unless(
            $action === 'verify',
            422,
            'Aksi verifikasi tidak valid.'
        );

        $this->validateCompleteness($proposal, true);

        $proposal->loadMissing('proposalType');

        $target = $proposal->proposalType->requires_approval
            ? ProposalStatus::AwaitingApproval
            : ProposalStatus::InProcess;

        $this->transition(
            $proposal,
            ProposalStatus::Verified,
            $note ?: 'Usulan telah diverifikasi.',
            $user
        );

        $this->transition(
            $proposal,
            $target,
            $proposal->proposalType->requires_approval
                ? 'Menunggu keputusan pejabat berwenang.'
                : 'Usulan masuk proses administrasi.',
            $user
        );

        if ($target === ProposalStatus::AwaitingApproval) {
            $this->notifyAuthorities(
                $proposal,
                "Usulan {$proposal->reference_number} menunggu persetujuan."
            );
        } else {
            $this->notifyEmployee(
                $proposal,
                'Usulan telah diverifikasi dan masuk proses administrasi.'
            );
        }
    }

    public function decide(
        Proposal $proposal,
        User $user,
        ApprovalDecision $decision,
        ?string $note,
        ?UploadedFile $document = null
    ): void {
        abort_unless(
            $proposal->status === ProposalStatus::AwaitingApproval,
            422,
            'Usulan tidak menunggu persetujuan.'
        );

        $authority = $this->currentAuthority($proposal, $user);

        if ($authority === null) {
            abort(
                403,
                'Anda tidak memiliki kewenangan aktif untuk jenis usulan ini.'
            );
        }

        $user->loadMissing('employee.position');

        DB::transaction(function () use (
            $proposal,
            $user,
            $authority,
            $decision,
            $note,
            $document
        ): void {
            $documentPath = $document?->store(
                "approvals/{$proposal->id}",
                'local'
            );

            $approval = $proposal->approvals()->create([
                'authority_assignment_id' => $authority->id,
                'decided_by' => $user->id,
                'official_name' => $user->employee?->name ?? $user->name,
                'official_position' => $user->employee?->position?->name,
                'capacity' => $authority->capacity,
                'legal_basis' => $authority->legal_basis,
                'decision' => $decision,
                'note' => $note,
                'approval_document_path' => $documentPath,
                'decided_at' => now(),
            ]);

            $this->audit->record(
                'proposal.approval.decided',
                $approval
            );

            $target = $decision === ApprovalDecision::Approved
                ? ProposalStatus::Approved
                : ProposalStatus::Rejected;

            $this->transition(
                $proposal,
                $target,
                $note ?: $decision->label()
                    . ' oleh ' . $authority->capacity . '.',
                $user,
                $authority
            );

            $this->notifyEmployee(
                $proposal,
                'Keputusan usulan: ' . $decision->label() . '.'
            );
        });
    }

    /** @param array<string, mixed> $data */
    public function recordForwarding(
        Proposal $proposal,
        User $user,
        array $data,
        ?UploadedFile $document = null
    ): void {
        $proposal->loadMissing('proposalType');

        abort_unless(
            $proposal->proposalType->requires_forwarding,
            422,
            'Jenis layanan ini tidak membutuhkan penerusan eksternal.'
        );

        abort_unless(
            $proposal->status === ProposalStatus::InProcess,
            422,
            'Usulan belum berada pada tahap yang dapat diteruskan.'
        );

        DB::transaction(function () use (
            $proposal,
            $user,
            $data,
            $document
        ): void {
            $path = $document?->store(
                "forwardings/{$proposal->id}",
                'local'
            );

            if ($path && $proposal->forwarding?->document_path) {
                Storage::disk('local')->delete(
                    $proposal->forwarding->document_path
                );
            }

            $forwarding = $proposal->forwarding()->updateOrCreate([], [
                'destination_institution' => $data['destination_institution'],
                'forwarded_at' => $data['forwarded_at'],
                'reference_number' => $data['reference_number'] ?? null,
                'handler_id' => $user->id,
                'notes' => $data['notes'] ?? null,
                'document_path' => $path
                    ?: $proposal->forwarding?->document_path,
            ]);

            $proposal->update([
                'handler_id' => $user->id,
                'processing_note' => $data['notes']
                    ?? $proposal->processing_note,
            ]);

            $this->audit->record('proposal.forwarded', $forwarding);

            $this->transition(
                $proposal,
                ProposalStatus::Forwarded,
                $data['notes']
                    ?? 'Usulan diteruskan ke '
                        . $data['destination_institution'] . '.',
                $user
            );

            if ($proposal->proposalType->requires_external_result) {
                $this->transition(
                    $proposal,
                    ProposalStatus::AwaitingResult,
                    'Menunggu hasil dari instansi/sistem berwenang.',
                    $user
                );
            }

            $this->notifyEmployee(
                $proposal,
                'Usulan telah diteruskan ke '
                    . $data['destination_institution'] . '.'
            );
        });
    }

    /** @param array<string, mixed> $data */
    public function recordExternalResult(
        Proposal $proposal,
        User $user,
        array $data,
        ?UploadedFile $document = null
    ): void {
        $proposal->loadMissing('proposalType');

        abort_unless(
            $proposal->proposalType->requires_external_result,
            422,
            'Jenis layanan ini tidak membutuhkan hasil eksternal.'
        );

        abort_unless(
            in_array(
                $proposal->status,
                [
                    ProposalStatus::Forwarded,
                    ProposalStatus::AwaitingResult,
                ],
                true
            ),
            422,
            'Usulan belum berada pada tahap penerimaan hasil.'
        );

        DB::transaction(function () use (
            $proposal,
            $user,
            $data,
            $document
        ): void {
            $path = $document?->store(
                "results/{$proposal->id}",
                'local'
            );

            if ($path && $proposal->externalResult?->document_path) {
                Storage::disk('local')->delete(
                    $proposal->externalResult->document_path
                );
            }

            $result = $proposal->externalResult()->updateOrCreate([], [
                'result_status' => $data['result_status'],
                'result_date' => $data['result_date'],
                'reference_number' => $data['reference_number'] ?? null,
                'notes' => $data['notes'] ?? null,
                'document_path' => $path
                    ?: $proposal->externalResult?->document_path,
                'recorded_by' => $user->id,
            ]);

            $proposal->update([
                'result_summary' => trim(
                    $data['result_status']
                    . (! empty($data['notes'])
                        ? ' — ' . $data['notes']
                        : '')
                ),
            ]);

            $this->audit->record(
                'proposal.external_result.recorded',
                $result
            );

            $this->notifyEmployee(
                $proposal,
                'Hasil eksternal usulan telah diterima dan dicatat.'
            );
        });
    }

    public function progress(
        Proposal $proposal,
        User $user,
        ProposalStatus $target,
        ?string $note
    ): void {
        $proposal->loadMissing([
            'proposalType',
            'letter',
            'forwarding',
            'externalResult',
        ]);

        $type = $proposal->proposalType;

        $allowed = [
            ProposalStatus::Approved->value => [
                ProposalStatus::InProcess,
            ],
            ProposalStatus::InProcess->value => [
                ProposalStatus::AwaitingResult,
                ProposalStatus::Completed,
            ],
            ProposalStatus::Forwarded->value => [
                ProposalStatus::AwaitingResult,
                ProposalStatus::Completed,
            ],
            ProposalStatus::AwaitingResult->value => [
                ProposalStatus::Completed,
            ],
        ];

        abort_unless(
            in_array(
                $target,
                $allowed[$proposal->status->value] ?? [],
                true
            ),
            422,
            'Perubahan status tidak sesuai alur.'
        );

        if ($target === ProposalStatus::Completed) {
            if ($type->requires_letter) {
                abort_unless(
                    $proposal->letter?->status === LetterStatus::Final,
                    422,
                    'Surat hasil harus difinalisasi sebelum usulan diselesaikan.'
                );
            }

            if ($type->requires_forwarding) {
                abort_unless(
                    $proposal->forwarding,
                    422,
                    'Data penerusan wajib dicatat sebelum usulan diselesaikan.'
                );
            }

            if ($type->requires_external_result) {
                abort_unless(
                    $proposal->externalResult,
                    422,
                    'Hasil eksternal wajib dicatat sebelum usulan diselesaikan.'
                );
            }
        }

        if ($target === ProposalStatus::AwaitingResult) {
            abort_unless(
                $type->requires_external_result,
                422,
                'Jenis layanan ini tidak membutuhkan hasil eksternal.'
            );

            if ($type->requires_forwarding) {
                abort_unless(
                    $proposal->forwarding,
                    422,
                    'Usulan harus diteruskan terlebih dahulu.'
                );
            }
        }

        $proposal->update([
            'handler_id' => $user->id,
            'processing_note' => $note ?? $proposal->processing_note,
        ]);

        $this->transition($proposal, $target, $note, $user);

        $this->notifyEmployee(
            $proposal,
            'Status usulan berubah menjadi ' . $target->label() . '.'
        );
    }

    private function validateCompleteness(
        Proposal $proposal,
        bool $requireVerified = false
    ): void {
        $proposal->loadMissing([
            'proposalType.requirements',
            'documents',
            'employee.performanceAssessments',
            'leaveRequest',
        ]);

        foreach (
            $proposal->proposalType->requirements
                ->where('is_active', true) as $requirement
        ) {
            if ($requirement->requires_performance) {
                $years = max(
                    1,
                    (int) $requirement->performance_years
                );

                $requiredYears = collect(range(1, $years))
                    ->map(fn (int $offset) => now()->year - $offset);

                $availableYears = $proposal->employee
                    ->performanceAssessments
                    ->where('status', 'verified')
                    ->pluck('assessment_year')
                    ->map(fn ($year) => (int) $year);

                if ($requiredYears->diff($availableYears)->isNotEmpty()) {
                    throw ValidationException::withMessages([
                        'performance' => 'Penilaian kinerja untuk '
                            . implode(', ', $requiredYears->all())
                            . ' belum lengkap atau belum diverifikasi.',
                    ]);
                }
            }

            if (! $requirement->is_required) {
                continue;
            }

            $document = $proposal->documents
                ->where('proposal_requirement_id', $requirement->id)
                ->sortByDesc('version')
                ->first();

            if (! $document) {
                throw ValidationException::withMessages([
                    'documents' => "Dokumen wajib belum tersedia: {$requirement->name}.",
                ]);
            }

            if (
                $requireVerified
                && $document->verification_status
                    !== VerificationStatus::Verified
            ) {
                throw ValidationException::withMessages([
                    'documents' => "Dokumen belum valid: {$requirement->name}.",
                ]);
            }
        }

        if (
            $proposal->proposalType->is_leave
            && ! $proposal->leaveRequest
        ) {
            throw ValidationException::withMessages([
                'leave_type_id' => 'Data cuti wajib dilengkapi.',
            ]);
        }
    }

    /** @param array<string, mixed> $data */
    private function saveLeave(Proposal $proposal, array $data): void
    {
        $proposal->loadMissing('proposalType', 'employee');

        if (! $proposal->proposalType->is_leave) {
            $proposal->leaveRequest()->delete();

            return;
        }

        $type = LeaveType::query()->findOrFail(
            $data['leave_type_id']
        );

        if (! $type->is_active) {
            throw ValidationException::withMessages([
                'leave_type_id' => 'Jenis cuti sudah tidak aktif.',
            ]);
        }

        if (
            $type->employment_status
                !== $proposal->employee->employment_status
        ) {
            throw ValidationException::withMessages([
                'leave_type_id' => 'Jenis cuti tidak sesuai status kepegawaian.',
            ]);
        }

        // Backend menentukan tanggal akhir Cuti Melahirkan.
        $endDate = $this->leaveDuration->resolveEndDate(
            $type,
            $data['start_date'],
            $data['end_date'] ?? null
        );

        $duration = $this->leaveDuration->calculate(
            $type,
            $data['start_date'],
            $endDate
        );

        // Periksa bentrokan periode dengan pengajuan lain.
        $overlap = Proposal::query()
            ->where('employee_id', $proposal->employee_id)
            ->whereKeyNot($proposal->id)
            ->whereNotIn('status', [
                ProposalStatus::Draft->value,
                ProposalStatus::Rejected->value,
            ])
            ->whereHas(
                'leaveRequest',
                fn ($query) => $query
                    ->whereDate('start_date', '<=', $endDate)
                    ->whereDate(
                        'end_date',
                        '>=',
                        $data['start_date']
                    )
            )
            ->exists();

        if ($overlap) {
            throw ValidationException::withMessages([
                'start_date' => 'Periode cuti bertumpang tindih dengan pengajuan lain.',
            ]);
        }

        $proposal->leaveRequest()->updateOrCreate([], [
            'leave_type_id' => $type->id,
            'start_date' => $data['start_date'],
            'end_date' => $endDate,
            'duration_days' => $duration,
            'reason' => $data['reason'],
            'address_during_leave' => $data['address_during_leave'] ?? null,
        ]);
    }

    /**
     * Memastikan akumulasi Cuti Tahunan tidak melebihi kuota
     * per tahun kalender untuk pengajuan yang dikirim.
     *
     * Draft dan pengajuan ditolak tidak mengurangi kuota.
     * Pengajuan dalam proses, menunggu, atau selesai tetap dihitung.
     */
    private function validateAnnualLeaveQuota(Proposal $proposal): void
    {
        $proposal->loadMissing('leaveRequest.leaveType');

        $currentLeave = $proposal->leaveRequest;

        if (! $currentLeave || ! $currentLeave->leaveType) {
            return;
        }

        $annualLeaveCodes = [
            'PNS-TAHUNAN',
            'PPPK-TAHUNAN',
        ];

        $currentLeaveType = $currentLeave->leaveType;

        if (
            ! in_array(
                $currentLeaveType->code,
                $annualLeaveCodes,
                true
            )
        ) {
            return;
        }

        $annualLimit = (int) ($currentLeaveType->max_days ?? 12);

        if ($annualLimit <= 0) {
            $annualLimit = 12;
        }

        $currentStart = $currentLeave->start_date->format('Y-m-d');
        $currentEnd = $currentLeave->end_date->format('Y-m-d');

        $firstYear = (int) substr($currentStart, 0, 4);
        $lastYear = (int) substr($currentEnd, 0, 4);

        for ($year = $firstYear; $year <= $lastYear; $year++) {
            $yearStart = sprintf('%04d-01-01', $year);
            $yearEnd = sprintf('%04d-12-31', $year);

            $segmentStart = max($currentStart, $yearStart);
            $segmentEnd = min($currentEnd, $yearEnd);

            $currentYearDays = $this->leaveDuration->calculate(
                $currentLeaveType,
                $segmentStart,
                $segmentEnd
            );

            if ($currentYearDays <= 0) {
                continue;
            }

            $existingRequests = LeaveRequest::query()
                ->with('leaveType')
                ->whereHas(
                    'leaveType',
                    fn ($query) => $query->whereIn(
                        'code',
                        $annualLeaveCodes
                    )
                )
                ->whereHas(
                    'proposal',
                    fn ($query) => $query
                        ->where('employee_id', $proposal->employee_id)
                        ->whereNotIn('status', [
                            ProposalStatus::Draft->value,
                            ProposalStatus::Rejected->value,
                        ])
                )
                ->where('proposal_id', '!=', $proposal->id)
                ->whereDate('start_date', '<=', $yearEnd)
                ->whereDate('end_date', '>=', $yearStart)
                ->get();

            $usedDays = 0;

            foreach ($existingRequests as $existingLeave) {
                if (! $existingLeave->leaveType) {
                    continue;
                }

                $existingStart = $existingLeave->start_date->format('Y-m-d');
                $existingEnd = $existingLeave->end_date->format('Y-m-d');

                $overlapStart = max($existingStart, $yearStart);
                $overlapEnd = min($existingEnd, $yearEnd);

                if ($overlapEnd < $overlapStart) {
                    continue;
                }

                $usedDays += $this->leaveDuration->calculate(
                    $existingLeave->leaveType,
                    $overlapStart,
                    $overlapEnd
                );
            }

            $totalDays = $usedDays + $currentYearDays;

            if ($totalDays > $annualLimit) {
                $remainingDays = max(0, $annualLimit - $usedDays);

                throw ValidationException::withMessages([
                    'end_date' => sprintf(
                        'Kuota Cuti Tahunan tahun %d maksimal %d hari kerja. '
                        . 'Pengajuan lain menggunakan %d hari kerja. '
                        . 'Sisa kuota %d hari kerja, sedangkan pengajuan ini '
                        . 'menggunakan %d hari kerja pada tahun tersebut.',
                        $year,
                        $annualLimit,
                        $usedDays,
                        $remainingDays,
                        $currentYearDays
                    ),
                ]);
            }
        }
    }

    private function transition(
        Proposal $proposal,
        ProposalStatus $to,
        ?string $note,
        User $user,
        ?AuthorityAssignment $authority = null
    ): void {
        $from = $proposal->status;

        $proposal->update([
            'status' => $to,
            'updated_by' => $user->id,
            'submitted_at' => $proposal->submitted_at
                ?? (
                    in_array(
                        $to,
                        [
                            ProposalStatus::Submitted,
                            ProposalStatus::Resubmitted,
                        ],
                        true
                    )
                    ? now()
                    : null
                ),
            'completed_at' => $to === ProposalStatus::Completed
                ? now()
                : $proposal->completed_at,
        ]);

        $this->history(
            $proposal,
            $from,
            $to,
            $note,
            $user,
            $authority
        );

        $this->audit->record(
            'proposal.status.changed',
            $proposal,
            ['status' => $from?->value],
            ['status' => $to->value, 'note' => $note]
        );
    }

    private function history(
        Proposal $proposal,
        ?ProposalStatus $from,
        ProposalStatus $to,
        ?string $note,
        User $user,
        ?AuthorityAssignment $authority = null
    ): void {
        $user->loadMissing('employee.position');

        $authority ??= $this->currentAuthority(
            $proposal,
            $user,
            false
        );

        $proposal->histories()->create([
            'from_status' => $from,
            'to_status' => $to,
            'note' => $note,
            'changed_by' => $user->id,
            'actor_role' => $user->roleEnum()?->value,
            'actor_position' => $user->employee?->position?->name,
            'actor_capacity' => $authority?->capacity,
            'legal_basis' => $authority?->legal_basis,
            'authority_assignment_id' => $authority?->id,
        ]);
    }

    private function currentAuthority(
        Proposal $proposal,
        User $user,
        bool $mustBeOfficial = true
    ): ?AuthorityAssignment {
        if (
            $mustBeOfficial
            && ! $user->hasRole(UserRole::PejabatBerwenang)
        ) {
            return null;
        }

        if (! $user->hasRole(UserRole::PejabatBerwenang)) {
            return null;
        }

        return AuthorityAssignment::query()
            ->where('user_id', $user->id)
            ->where('is_active', true)
            ->whereDate('starts_at', '<=', today())
            ->where(
                fn ($query) => $query
                    ->whereNull('ends_at')
                    ->orWhereDate('ends_at', '>=', today())
            )
            ->where(
                fn ($query) => $query
                    ->whereNull('proposal_type_id')
                    ->orWhere(
                        'proposal_type_id',
                        $proposal->proposal_type_id
                    )
            )
            ->first();
    }

    private function notifyEmployee(
        Proposal $proposal,
        string $message
    ): void {
        $proposal->loadMissing('employee.user');

        $proposal->employee->user?->notify(
            new ProposalStatusChanged($proposal, $message)
        );
    }

    /** @param array<UserRole> $roles */
    private function notifyRoles(
        Proposal $proposal,
        array $roles,
        string $message
    ): void {
        User::query()
            ->where('is_active', true)
            ->whereIn(
                'role',
                array_map(fn ($role) => $role->value, $roles)
            )
            ->each(
                fn (User $user) => $user->notify(
                    new ProposalStatusChanged($proposal, $message)
                )
            );
    }

    private function notifyAuthorities(
        Proposal $proposal,
        string $message
    ): void {
        User::query()
            ->where('role', UserRole::PejabatBerwenang->value)
            ->where('is_active', true)
            ->whereHas(
                'authorityAssignments',
                fn ($query) => $query
                    ->where('is_active', true)
                    ->whereDate('starts_at', '<=', today())
                    ->where(
                        fn ($dates) => $dates
                            ->whereNull('ends_at')
                            ->orWhereDate('ends_at', '>=', today())
                    )
                    ->where(
                        fn ($type) => $type
                            ->whereNull('proposal_type_id')
                            ->orWhere(
                                'proposal_type_id',
                                $proposal->proposal_type_id
                            )
                    )
            )
            ->each(
                fn (User $user) => $user->notify(
                    new ProposalStatusChanged($proposal, $message)
                )
            );
    }

    private function newReference(): string
    {
        do {
            $reference = 'PUPR/'
                . now()->format('Ymd')
                . '/'
                . strtoupper(bin2hex(random_bytes(3)));
        } while (
            Proposal::query()
                ->where('reference_number', $reference)
                ->exists()
        );

        return $reference;
    }
}