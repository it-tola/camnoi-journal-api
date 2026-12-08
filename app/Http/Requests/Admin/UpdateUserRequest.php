<?php

namespace App\Http\Requests\Admin;

use App\Enums\UserRole;
use App\Rules\OrcidRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateUserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isEditorialStaff() ?? false;
    }

    public function rules(): array
    {
        return [
            'name' => ['sometimes', 'string', 'max:255'],
            'role' => ['sometimes', 'string', Rule::enum(UserRole::class)],
            'department' => ['nullable', 'string', 'max:255'],
            'orcid' => ['nullable', 'string', new OrcidRule()],
        ];
    }
}
