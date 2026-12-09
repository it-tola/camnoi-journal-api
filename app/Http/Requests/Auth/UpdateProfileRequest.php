<?php

namespace App\Http\Requests\Auth;

use App\Rules\OrcidRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdateProfileRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'institution_id' => ['nullable', 'integer', 'exists:institutions,id'],
            'department' => ['nullable', 'string', 'max:255'],
            'orcid' => ['nullable', 'string', new OrcidRule()],
        ];
    }
}
