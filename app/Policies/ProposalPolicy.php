<?php

namespace App\Policies;

use App\Enums\ProposalStatus;
use App\Enums\UserRole;
use App\Models\Proposal;
use App\Models\User;

class ProposalPolicy
{
    public function viewAny(User $user): bool { return ! $user->hasRole(UserRole::SystemAdmin); }
    public function view(User $user, Proposal $proposal): bool
    {
        if ($user->hasRole(UserRole::SystemAdmin)) return false;
        if ($user->hasRole(UserRole::Pegawai)) return $user->employee_id === $proposal->employee_id;
        if ($user->hasRole(UserRole::PejabatBerwenang)) {
            $visibleStatuses = [ProposalStatus::AwaitingApproval, ProposalStatus::Approved, ProposalStatus::InProcess, ProposalStatus::Forwarded, ProposalStatus::AwaitingResult, ProposalStatus::Completed];
            return $user->hasCurrentAuthority($proposal->proposal_type_id)
                && (in_array($proposal->status, $visibleStatuses, true) || ($proposal->status === ProposalStatus::Rejected && $proposal->approvals()->exists()));
        }
        return $user->hasRole(UserRole::AdminKepegawaian);
    }
    public function create(User $user): bool { return $user->hasRole(UserRole::Pegawai) && $user->employee_id !== null; }
    public function update(User $user, Proposal $proposal): bool
    {
        return $this->create($user) && $user->employee_id === $proposal->employee_id && in_array($proposal->status, [ProposalStatus::Draft, ProposalStatus::RevisionRequired], true);
    }
    public function submit(User $user, Proposal $proposal): bool { return $this->update($user, $proposal); }
    public function uploadDocument(User $user, Proposal $proposal): bool
    {
        return ($this->update($user, $proposal)) || ($user->hasRole(UserRole::AdminKepegawaian) && ! $proposal->status->isTerminal());
    }
    public function verifyDocument(User $user, Proposal $proposal): bool { return $user->hasRole(UserRole::AdminKepegawaian) && ! $proposal->status->isTerminal(); }
    public function review(User $user, Proposal $proposal): bool
    {
        return $user->hasRole(UserRole::AdminKepegawaian) && in_array($proposal->status, [ProposalStatus::Submitted, ProposalStatus::Resubmitted, ProposalStatus::UnderVerification], true);
    }
    public function approve(User $user, Proposal $proposal): bool
    {
        return $user->hasRole(UserRole::PejabatBerwenang) && $proposal->status === ProposalStatus::AwaitingApproval && $user->hasCurrentAuthority($proposal->proposal_type_id);
    }
    public function progress(User $user, Proposal $proposal): bool { return $user->hasRole(UserRole::AdminKepegawaian) && in_array($proposal->status, [ProposalStatus::Approved, ProposalStatus::InProcess, ProposalStatus::Forwarded, ProposalStatus::AwaitingResult], true); }
    public function manageLetter(User $user, Proposal $proposal): bool { return $user->hasRole(UserRole::AdminKepegawaian) && $proposal->proposalType->requires_letter && $proposal->letter?->status !== \App\Enums\LetterStatus::Final && in_array($proposal->status, [ProposalStatus::Approved, ProposalStatus::InProcess, ProposalStatus::Forwarded, ProposalStatus::AwaitingResult], true); }
    public function finalizeLetter(User $user, Proposal $proposal): bool { return $user->hasRole(UserRole::PejabatBerwenang) && $proposal->proposalType->requires_letter && in_array($proposal->status, [ProposalStatus::Approved, ProposalStatus::InProcess, ProposalStatus::Forwarded, ProposalStatus::AwaitingResult], true) && $user->hasCurrentAuthority($proposal->proposal_type_id); }
}
