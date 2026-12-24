<?php

namespace App\Services;

use App\Models\Employee;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class EmployeeService
{
    public function __construct(private AuditService $audit) {}

    /**
     * @param array<string, mixed> $data
     */
    public function create(array $data, ?User $actor = null): Employee
    {
        return DB::transaction(function () use ($data): Employee {
            $employee = Employee::query()->create($data);
            $this->audit->record(
                'employee.created',
                $employee,
                [],
                $employee->only(['nip', 'name', 'employment_status', 'rank', 'position_id', 'work_unit_id', 'is_active'])
            );

            return $employee;
        });
    }

    /**
     * @param array<string, mixed> $data
     */
    public function update(Employee $employee, array $data, ?User $actor = null): Employee
    {
        return DB::transaction(function () use ($employee, $data): Employee {
            $old = $employee->toArray();
            $employee->update($data);

            if ($employee->user) {
                $employee->user->update([
                    'name' => $employee->name,
                    'is_active' => $employee->is_active,
                ]);
            }

            $this->audit->record('employee.updated', $employee, $old, $employee->fresh()->toArray());

            return $employee;
        });
    }

    public function delete(Employee $employee, ?User $actor = null): void
    {
        $hasDependencies = $employee->user()->exists()
            || $employee->proposals()->exists()
            || $employee->performanceAssessments()->exists()
            || $employee->assessmentsGiven()->exists();

        if ($hasDependencies) {
            throw ValidationException::withMessages([
                'employee' => 'Pegawai memiliki akun/riwayat transaksi dan tidak boleh dihapus. Nonaktifkan data pegawai sebagai gantinya.',
            ]);
        }

        DB::transaction(function () use ($employee): void {
            $snapshot = $employee->toArray();
            $this->audit->record('employee.deleted', $employee, $snapshot, []);
            $employee->delete();
        });
    }
}
