<?php

namespace App\Http\Requests\Submission;

use App\Enums\ReviewRecommendation;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreReviewRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'recommendation' => ['required', 'string', Rule::enum(ReviewRecommendation::class)],
            'comments_to_author' => ['required', 'string', 'min:20'],
            'confidential_notes' => ['nullable', 'string'],
        ];
    }
}
