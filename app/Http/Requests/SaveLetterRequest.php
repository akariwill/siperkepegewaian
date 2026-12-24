<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveLetterRequest extends FormRequest
{
    public function authorize(): bool { return true; }
    public function rules(): array
    {
        $letterId = $this->route('proposal')?->letter?->id;
        return [
            'number' => ['nullable', 'string', 'max:100', Rule::unique('letters')->ignore($letterId)],
            'letter_date' => ['nullable', 'date'],
            'letter_type' => ['nullable', 'string', 'max:150'],
            'subject' => ['required', 'string', 'max:255'],
            'body' => ['required', 'string', 'max:20000'],
            'status' => ['required', 'in:draft,ready'],
            'final_document' => ['nullable', 'file', 'mimes:pdf', 'max:5120'],
        ];
    }
}
