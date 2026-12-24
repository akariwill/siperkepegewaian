<?php

namespace App\Http\Requests;

use App\Models\LeaveType;
use App\Models\ProposalType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveProposalRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $leaveTypeId = $this->input('leave_type_id');

        $leaveType = $leaveTypeId
            ? LeaveType::query()->find($leaveTypeId)
            : null;

        $isMaternityLeave = $this->isMaternityLeave($leaveType);

        return [
            'proposal_type_id' => [
                'required',
                Rule::exists('proposal_types', 'id')
                    ->where('is_active', true),
            ],

            'subject' => [
                'required',
                'string',
                'max:255',
            ],

            'description' => [
                'nullable',
                'string',
                'max:5000',
            ],

            'leave_type_id' => [
                'exclude_unless:is_leave,1',
                'required_if:is_leave,1',
                Rule::exists('leave_types', 'id')
                    ->where('is_active', true),
            ],

            'start_date' => [
                'nullable',
                'date_format:Y-m-d',
            ],

            'end_date' => $isMaternityLeave
                ? [
                    'nullable',
                    'date_format:Y-m-d',
                ]
                : [
                    'nullable',
                    'date_format:Y-m-d',
                    'after_or_equal:start_date',
                ],

            'reason' => [
                'nullable',
                'string',
                'max:3000',
            ],

            'address_during_leave' => [
                'nullable',
                'string',
                'max:1000',
            ],
        ];
    }

    protected function prepareForValidation(): void
    {
        $type = ProposalType::query()->find(
            $this->input('proposal_type_id')
        );

        $this->merge([
            'is_leave' => $type?->is_leave ? 1 : 0,
        ]);
    }

    public function withValidator($validator): void
    {
        // Field wajib untuk seluruh jenis pengajuan cuti.
        $validator->sometimes(
            ['leave_type_id', 'start_date', 'reason'],
            'required',
            fn () => (bool) $this->input('is_leave')
        );

        // Tanggal akhir wajib, kecuali untuk Cuti Melahirkan.
        $validator->sometimes(
            'end_date',
            'required',
            function (): bool {
                if (! (bool) $this->input('is_leave')) {
                    return false;
                }

                $leaveTypeId = $this->input('leave_type_id');

                $leaveType = $leaveTypeId
                    ? LeaveType::query()->find($leaveTypeId)
                    : null;

                return $leaveType !== null
                    && ! $this->isMaternityLeave($leaveType);
            }
        );
    }

    /**
     * Mengenali Cuti Melahirkan berdasarkan kode atau nama jenis cuti.
     */
    private function isMaternityLeave(?LeaveType $type): bool
    {
        if ($type === null) {
            return false;
        }

        $identifier = strtolower(
            (string) $type->code . ' ' . (string) $type->name
        );

        return str_contains($identifier, 'melahirkan');
    }
}