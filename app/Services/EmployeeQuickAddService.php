<?php

namespace App\Services;

use App\Models\Employee;
use App\Models\User;

class EmployeeQuickAddService
{
    public function __construct(
        private EmployeeService $employeeService,
        private AuditService $audit,
    ) {}

    /**
     * @param array<string, mixed> $data
     * @return array<string, mixed>
     */
    public function quickAdd(array $data, ?User $actor = null): array
    {
        $employee = $this->employeeService->create($data, $actor);
        $employee->loadMissing(['position', 'workUnit']);

        // Record contextual quick-add audit event
        $this->audit->record(
            'employee.quick_added',
            $employee,
            [],
            [
                'nip' => $employee->nip,
                'name' => $employee->name,
                'position' => $employee->position?->name,
                'unit' => $employee->workUnit?->name,
                'created_by' => $actor?->id,
            ]
        );

        return $this->formatForSelection($employee);
    }

    /**
     * @return array<string, mixed>
     */
    public function formatForSelection(Employee $employee): array
    {
        $employee->loadMissing(['position', 'workUnit']);

        return [
            'id' => $employee->id,
            'nip' => $employee->nip,
            'name' => $employee->name,
            'position' => $employee->position?->name ?? '-',
            'unit' => $employee->workUnit?->name ?? '-',
            'employment_status' => $employee->employment_status->value,
            'employment_status_label' => $employee->employment_status->label(),
            'rank' => $employee->rank ?? '-',
            'is_active' => (bool) $employee->is_active,
        ];
    }
}
