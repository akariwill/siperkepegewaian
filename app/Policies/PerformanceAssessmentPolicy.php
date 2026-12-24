<?php

namespace App\Policies;

use App\Enums\ProposalStatus;
use App\Enums\UserRole;
use App\Models\PerformanceAssessment;
use App\Models\Proposal;
use App\Models\User;

class PerformanceAssessmentPolicy
{
    public function viewAny(User $user): bool { return ! $user->hasRole(UserRole::SystemAdmin); }

    public function view(User $user, PerformanceAssessment $assessment): bool
    {
        if ($user->hasRole(UserRole::AdminKepegawaian)) return true;
        if ($user->hasRole(UserRole::Pegawai)) return $user->employee_id === $assessment->employee_id;
        if ($user->hasRole(UserRole::PejabatBerwenang)) {
            return Proposal::query()->where('employee_id', $assessment->employee_id)
                ->whereIn('status', [
                    ProposalStatus::AwaitingApproval->value,
                    ProposalStatus::Approved->value,
                    ProposalStatus::InProcess->value,
                    ProposalStatus::Forwarded->value,
                    ProposalStatus::AwaitingResult->value,
                ])
                ->whereHas('proposalType.requirements', fn ($q) => $q->where('requires_performance', true))
                ->pluck('proposal_type_id')->contains(fn ($typeId) => $user->hasCurrentAuthority((int) $typeId));
        }
        return false;
    }

    public function create(User $user): bool { return $user->hasRole(UserRole::AdminKepegawaian); }
    public function update(User $user, PerformanceAssessment $assessment): bool { return $this->create($user); }
    public function delete(User $user, PerformanceAssessment $assessment): bool { return $this->create($user); }
}
