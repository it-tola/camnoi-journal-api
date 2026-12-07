<?php

namespace App\Http\Requests\Submission;

use App\Enums\SubmissionStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateSubmissionStatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isEditorialStaff() ?? false;
    }

    public function rules(): array
    {
        return [
            'status' => ['required', 'string', Rule::enum(SubmissionStatus::class)],
        ];
    }
}
