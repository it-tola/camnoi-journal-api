<?php

namespace App\Http\Requests\Auth;

use App\Rules\OrcidRule;
use Illuminate\Foundation\Http\FormRequest;

class RegisterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'institution_id' => ['nullable', 'integer', 'exists:institutions,id'],
            'department' => ['nullable', 'string', 'max:255'],
            'orcid' => ['nullable', 'string', new OrcidRule()],
        ];
    }
}
