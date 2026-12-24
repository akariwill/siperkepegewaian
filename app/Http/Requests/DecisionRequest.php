<?php

namespace App\Http\Requests;

use App\Enums\ApprovalDecision;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class DecisionRequest extends FormRequest
{
    public function authorize(): bool { return true; }
    public function rules(): array
    {
        return [
            'decision' => ['required', Rule::enum(ApprovalDecision::class)],
            'note' => ['nullable', 'required_if:decision,rejected', 'string', 'max:3000'],
            'approval_document' => ['nullable', 'file', 'mimes:pdf', 'max:5120'],
        ];
    }
}
