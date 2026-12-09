<?php

namespace App\Http\Requests\Submission;

use App\Enums\ArticleType;
use App\Enums\SubmissionStatus;
use App\Models\Submission;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateSubmissionRequest extends FormRequest
{
    public function authorize(): bool
    {
        /** @var Submission|null $submission */
        $submission = $this->route('submission');
        $user = $this->user();

        if (! $submission || ! $user || $submission->submitter_id !== $user->id) {
            return false;
        }

        return in_array($submission->status, [
            SubmissionStatus::Draft,
            SubmissionStatus::Submitted,
            SubmissionStatus::RevisionRequired,
        ], true);
    }

    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:500'],
            'abstract' => ['required', 'string', 'min:50'],
            'keywords' => ['required', 'string', 'max:500'],
            'article_type' => ['sometimes', 'string', Rule::enum(ArticleType::class)],
            'manuscript' => ['nullable', 'file', 'mimes:pdf,docx', 'max:20480'],
        ];
    }
}
