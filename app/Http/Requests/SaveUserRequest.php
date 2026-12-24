<?php

namespace App\Http\Requests;

use App\Enums\UserRole;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveUserRequest extends FormRequest
{
    public function authorize(): bool { return true; }
    public function rules(): array
    {
        $account = $this->route('user');
        $id = $account?->id;
        $activatingImported = $account && !$account->is_active && str_ends_with((string)$account->email,'@siper.invalid') && $this->boolean('is_active');
        return [
            'employee_id' => ['nullable', 'required_if:role,'.UserRole::Pegawai->value, 'exists:employees,id', Rule::unique('users')->ignore($id)],
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users')->ignore($id)],
            'role' => ['required', Rule::enum(UserRole::class)],
            'password' => [$id && !$activatingImported ? 'nullable' : 'required', 'string', 'min:8', 'confirmed'],
            'is_active' => ['required', 'boolean'],
        ];
    }
}
