<?php

namespace App\Repositories;

use App\Enums\UserRole;
use App\Models\Proposal;
use App\Models\User;
use App\Repositories\Contracts\ProposalRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class EloquentProposalRepository implements ProposalRepositoryInterface
{
    public function paginateFor(User $user, array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        $authorities = $user->hasRole(UserRole::PejabatBerwenang)
            ? $user->authorityAssignments()->where('is_active', true)->whereDate('starts_at', '<=', today())->where(fn ($query) => $query->whereNull('ends_at')->orWhereDate('ends_at', '>=', today()))->get()
            : collect();

        return Proposal::query()
            ->with(['employee.workUnit', 'proposalType'])
            ->when($user->hasRole(UserRole::Pegawai), fn ($query) => $query->where('employee_id', $user->employee_id))
            ->when($user->hasRole(UserRole::PejabatBerwenang) && ! $authorities->contains(fn ($item) => $item->proposal_type_id === null), fn ($query) => $query->whereIn('proposal_type_id', $authorities->pluck('proposal_type_id')->filter()))
            ->when($user->hasRole(UserRole::PejabatBerwenang), fn ($query) => $query->where(fn ($statuses) => $statuses->whereIn('status', [
                \App\Enums\ProposalStatus::AwaitingApproval->value, \App\Enums\ProposalStatus::Approved->value,
                \App\Enums\ProposalStatus::InProcess->value, \App\Enums\ProposalStatus::Forwarded->value,
                \App\Enums\ProposalStatus::AwaitingResult->value, \App\Enums\ProposalStatus::Completed->value,
            ])->orWhere(fn ($rejected) => $rejected->where('status', \App\Enums\ProposalStatus::Rejected->value)->whereHas('approvals'))))
            ->when(isset($filters['status']) && $filters['status'] !== '', fn ($query) => $query->where('status', $filters['status']))
            ->when(isset($filters['proposal_type_id']) && $filters['proposal_type_id'] !== '', fn ($query) => $query->where('proposal_type_id', $filters['proposal_type_id']))
            ->when(isset($filters['search']) && $filters['search'] !== '', function ($query) use ($filters): void {
                $search = '%'.$filters['search'].'%';
                $query->where(fn ($inner) => $inner->where('reference_number', 'like', $search)
                    ->orWhere('subject', 'like', $search)
                    ->orWhereHas('employee', fn ($employee) => $employee->where('name', 'like', $search)->orWhere('nip', 'like', $search)));
            })
            ->latest()
            ->paginate($perPage)
            ->withQueryString();
    }

    public function findWithDetails(int $id): Proposal
    {
        return Proposal::query()->with([
            'employee.workUnit', 'employee.position', 'employee.performanceAssessments', 'proposalType.requirements', 'originWorkUnit', 'handler',
            'leaveRequest.leaveType', 'documents.requirement', 'documents.uploader',
            'histories.changer', 'histories.authorityAssignment', 'approvals.authorityAssignment', 'approvals.decisionMaker',
            'letter.preparer', 'letter.finalizer', 'letter.authorityAssignment', 'forwarding.handler', 'externalResult.recorder',
        ])->findOrFail($id);
    }
}
