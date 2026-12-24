<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveProposalTypeRequest extends FormRequest
{
    public function authorize(): bool { return true; }
    public function rules(): array
    {
        $id = $this->route('proposalType')?->id;
        return [
            'code' => ['required', 'alpha_dash', 'max:40', Rule::unique('proposal_types')->ignore($id)],
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:3000'],
            'requires_approval' => ['required', 'boolean'],
            'requires_letter' => ['required', 'boolean'],
            'requires_forwarding' => ['required', 'boolean'],
            'requires_external_result' => ['required', 'boolean'],
            'is_leave' => ['required', 'boolean'],
            'is_active' => ['required', 'boolean'],
        ];
    }
}
