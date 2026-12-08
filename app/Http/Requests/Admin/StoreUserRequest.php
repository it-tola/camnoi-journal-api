<?php

namespace App\Http\Requests\Admin;

use App\Enums\UserRole;
use App\Rules\OrcidRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreUserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isEditorialStaff() ?? false;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8'],
            'role' => ['required', 'string', Rule::enum(UserRole::class)],
            'department' => ['nullable', 'string', 'max:255'],
            'orcid' => ['nullable', 'string', new OrcidRule()],
        ];
    }
}
