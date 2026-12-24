<?php

namespace App\Http\Requests;

use App\Enums\EmploymentStatus;
use App\Enums\UserRole;
use App\Models\Employee;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class QuickAddEmployeeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', Employee::class)
            ?? $this->user()?->hasRole(UserRole::AdminKepegawaian, UserRole::SystemAdmin)
            ?? false;
    }

    public function rules(): array
    {
        return [
            'nip' => ['required', 'string', 'max:30', 'unique:employees,nip'],
            'name' => ['required', 'string', 'max:255'],
            'employment_status' => ['required', Rule::enum(EmploymentStatus::class)],
            'rank' => ['nullable', 'string', 'max:100'],
            'position_id' => ['required', Rule::exists('positions', 'id')->where('is_active', true)],
            'work_unit_id' => ['required', Rule::exists('work_units', 'id')->where('is_active', true)],
            'is_active' => ['required', 'boolean'],
        ];
    }

    protected function prepareForValidation(): void
    {
        if (! $this->has('is_active') || $this->input('is_active') === null || $this->input('is_active') === '') {
            $this->merge(['is_active' => 1]);
        }
    }

    public function attributes(): array
    {
        return [
            'nip' => 'NIP',
            'name' => 'Nama Pegawai',
            'employment_status' => 'Status Kepegawaian',
            'rank' => 'Pangkat/Golongan',
            'position_id' => 'Jabatan',
            'work_unit_id' => 'Unit Kerja',
            'is_active' => 'Status Aktif',
        ];
    }

    public function messages(): array
    {
        return [
            'nip.unique' => 'NIP sudah terdaftar di Master Data Pegawai.',
            'position_id.exists' => 'Jabatan yang dipilih tidak aktif atau tidak ditemukan.',
            'work_unit_id.exists' => 'Unit kerja yang dipilih tidak aktif atau tidak ditemukan.',
        ];
    }
}
