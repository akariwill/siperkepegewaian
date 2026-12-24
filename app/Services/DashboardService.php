<?php

namespace App\Services;

use App\Enums\ProposalStatus;
use App\Enums\UserRole;
use App\Models\AuditLog;
use App\Models\Employee;
use App\Models\Proposal;
use App\Models\User;

class DashboardService
{
    /** @return array<string, mixed> */
    public function for(User $user): array
    {
        if ($user->hasRole(UserRole::SystemAdmin)) {
            return [
                'users' => User::query()->count(),
                'employees' => Employee::query()->count(),
                'recentAudits' => AuditLog::query()->with('user')->latest()->limit(8)->get(),
            ];
        }

        $query = Proposal::query()->when($user->hasRole(UserRole::Pegawai), fn ($q) => $q->where('employee_id', $user->employee_id));
        if ($user->hasRole(UserRole::PejabatBerwenang)) {
            $authorities = $user->authorityAssignments()->where('is_active', true)->whereDate('starts_at', '<=', today())->where(fn ($q) => $q->whereNull('ends_at')->orWhereDate('ends_at', '>=', today()))->get();
            if (! $authorities->contains(fn ($item) => $item->proposal_type_id === null)) $query->whereIn('proposal_type_id', $authorities->pluck('proposal_type_id')->filter());
            $query->where(fn ($statuses) => $statuses->whereIn('status', [ProposalStatus::AwaitingApproval->value, ProposalStatus::Approved->value, ProposalStatus::InProcess->value, ProposalStatus::Forwarded->value, ProposalStatus::AwaitingResult->value, ProposalStatus::Completed->value])->orWhere(fn ($rejected) => $rejected->where('status', ProposalStatus::Rejected->value)->whereHas('approvals')));
        }
        $data = [
            'total' => (clone $query)->count(),
            'active' => (clone $query)->whereNotIn('status', [ProposalStatus::Draft->value, ProposalStatus::Completed->value, ProposalStatus::Rejected->value])->count(),
            'completed' => (clone $query)->where('status', ProposalStatus::Completed)->count(),
            'recentProposals' => (clone $query)->with(['employee', 'proposalType'])->latest()->limit(8)->get(),
        ];
        return $data;
    }
}
