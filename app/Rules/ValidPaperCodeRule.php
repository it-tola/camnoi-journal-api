<?php

namespace App\Rules;

use App\Models\Submission;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class ValidPaperCodeRule implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || ! Submission::query()->where('paper_code', $value)->exists()) {
            $fail('The selected :attribute does not match an existing paper submission.');
        }
    }
}
