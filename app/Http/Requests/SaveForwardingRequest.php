<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SaveForwardingRequest extends FormRequest
{
    public function authorize(): bool { return true; }
    public function rules(): array
    {
        return [
            'destination_institution' => ['required', 'string', 'max:255'],
            'forwarded_at' => ['required', 'date'],
            'reference_number' => ['nullable', 'string', 'max:150'],
            'notes' => ['nullable', 'string', 'max:3000'],
            'document' => ['nullable', 'file', 'mimes:pdf', 'max:5120'],
        ];
    }
}
