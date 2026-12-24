<?php

namespace App\Http\Requests;

use App\Enums\EmploymentStatus;
use App\Models\Employee;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveEmployeeRequest extends FormRequest
{
    public function authorize(): bool
    {
        $employee = $this->route('employee');

        return $employee instanceof Employee
            ? ($this->user()?->can('update', $employee) ?? false)
            : ($this->user()?->can('create', Employee::class) ?? false);
    }

    public function rules(): array
    {
        $id = $this->route('employee')?->id;

        return [
            'nip' => ['required', 'string', 'max:30', Rule::unique('employees')->ignore($id)],
            'name' => ['required', 'string', 'max:255'],
            'employment_status' => ['required', Rule::enum(EmploymentStatus::class)],
            'rank' => ['nullable', 'string', 'max:100'],
            'position_id' => ['required', Rule::exists('positions', 'id')->where('is_active', true)],
            'work_unit_id' => ['required', Rule::exists('work_units', 'id')->where('is_active', true)],
            'is_active' => ['required', 'boolean'],
        ];
    }
}
