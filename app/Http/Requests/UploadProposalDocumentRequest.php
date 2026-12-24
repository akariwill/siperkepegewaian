<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class UploadProposalDocumentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'proposal_requirement_id' => ['nullable', 'exists:proposal_requirements,id'],
            'label' => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:2000'],
            'document' => ['required', 'file', 'max:10240'],
        ];
    }

    public function after(): array
    {
        return [function (Validator $validator): void {
            if (! $this->filled('proposal_requirement_id') && ! $this->filled('label')) {
                $validator->errors()->add('label', 'Nama dokumen wajib diisi untuk dokumen pendukung tambahan.');
            }
        }];
    }
}
