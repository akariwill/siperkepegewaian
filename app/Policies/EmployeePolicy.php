<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\Employee;
use App\Models\User;

class EmployeePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasRole(UserRole::AdminKepegawaian, UserRole::SystemAdmin);
    }

    public function view(User $user, Employee $employee): bool
    {
        if ($user->hasRole(UserRole::AdminKepegawaian, UserRole::SystemAdmin)) {
            return true;
        }

        return $user->employee_id === $employee->id;
    }

    public function create(User $user): bool
    {
        return $user->hasRole(UserRole::AdminKepegawaian, UserRole::SystemAdmin);
    }

    public function update(User $user, Employee $employee): bool
    {
        return $user->hasRole(UserRole::AdminKepegawaian, UserRole::SystemAdmin);
    }

    public function delete(User $user, Employee $employee): bool
    {
        return $user->hasRole(UserRole::AdminKepegawaian);
    }
}
