<?php

namespace App\Http\Requests\Submission;

use App\Enums\ArticleType;
use App\Rules\ActiveSubscriptionRule;
use App\Rules\OrcidRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreSubmissionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'subscription_check' => true,
        ]);
    }

    public function rules(): array
    {
        return [
            'subscription_check' => [new ActiveSubscriptionRule($this->user())],
            'journal_id' => ['required', 'integer', 'exists:journals,id'],
            'discipline_id' => ['required', 'integer', 'exists:disciplines,id'],
            'conference_id' => ['nullable', 'integer', 'exists:conferences,id'],
            'title' => ['required', 'string', 'max:500'],
            'abstract' => ['required', 'string', 'min:50'],
            'keywords' => ['required', 'string', 'max:500'],
            'article_type' => ['required', 'string', Rule::enum(ArticleType::class)],

            // Corresponding author
            'author_name' => ['required', 'string', 'max:255'],
            'author_email' => ['required', 'email', 'max:255'],
            'institution' => ['required', 'string', 'max:255'],
            'department' => ['required', 'string', 'max:255'],
            'orcid' => ['nullable', 'string', new OrcidRule()],

            // Optional co-authors
            'co_authors' => ['nullable', 'array'],
            'co_authors.*.full_name' => ['required_with:co_authors', 'string', 'max:255'],
            'co_authors.*.email' => ['required_with:co_authors', 'email', 'max:255'],
            'co_authors.*.institution' => ['required_with:co_authors', 'string', 'max:255'],
            'co_authors.*.department' => ['nullable', 'string', 'max:255'],
            'co_authors.*.orcid' => ['nullable', 'string', new OrcidRule()],

            // Files
            'manuscript' => ['required', 'file', 'mimes:pdf,docx', 'max:20480'],
            'supplementary' => ['nullable', 'array', 'max:5'],
            'supplementary.*' => ['file', 'max:20480'],

            // Declarations
            'funding_declaration' => ['required', 'string'],
            'conflict_declaration' => ['required', 'string'],
            'ethics_declaration' => ['required', 'string'],
            'originality_confirmed' => ['required', 'accepted'],
            'author_approval_confirmed' => ['required', 'accepted'],
            'ethics_confirmed' => ['required', 'accepted'],
        ];
    }
}
