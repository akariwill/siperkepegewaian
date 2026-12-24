<?php

namespace App\Repositories\Contracts;

use App\Models\Proposal;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface ProposalRepositoryInterface
{
    /** @param array<string, mixed> $filters */
    public function paginateFor(User $user, array $filters = [], int $perPage = 15): LengthAwarePaginator;
    public function findWithDetails(int $id): Proposal;
}
