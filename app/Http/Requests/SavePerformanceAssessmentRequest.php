<?php

namespace App\Http\Requests;

use App\Models\PerformanceAssessment;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class SavePerformanceAssessmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'employee_id' => ['required', 'exists:employees,id'],
            'assessor_employee_id' => ['required', 'exists:employees,id', 'different:employee_id'],
            'assessment_year' => ['required', 'integer', 'min:2000', 'max:'.now()->year],
            'assessment_date' => ['required', 'date'],
            'score' => ['required', 'numeric', 'min:0', 'max:100'],
            'predicate' => ['required', 'string', 'max:50'],
            'status' => ['required', 'in:verified,pending'],
            'document' => ['nullable', 'file', 'mimes:pdf', 'max:4096'],
            'notes' => ['nullable', 'string', 'max:3000'],
        ];
    }

    public function after(): array
    {
        return [function (Validator $validator): void {
            $id = $this->route('performanceAssessment')?->id;
            if (PerformanceAssessment::query()
                ->where('employee_id', $this->input('employee_id'))
                ->where('assessment_year', $this->input('assessment_year'))
                ->when($id, fn ($query) => $query->whereKeyNot($id))
                ->exists()) {
                $validator->errors()->add('assessment_year', 'Penilaian untuk pegawai dan tahun tersebut sudah ada.');
            }
        }];
    }
}
