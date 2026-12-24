<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ReviewProposalRequest extends FormRequest
{
    public function authorize(): bool { return true; }
    public function rules(): array { return ['action' => ['required', Rule::in(['start', 'verify', 'revision', 'reject'])], 'note' => ['nullable', 'required_if:action,revision,reject', 'string', 'max:3000']]; }
}
