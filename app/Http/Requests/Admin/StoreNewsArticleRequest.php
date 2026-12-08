<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class StoreNewsArticleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isEditorialStaff() ?? false;
    }

    public function rules(): array
    {
        return [
            'conference_id' => ['nullable', 'integer', 'exists:conferences,id'],
            'title' => ['required', 'string', 'max:255'],
            'category' => ['required', 'string', 'max:64'],
            'summary' => ['required', 'string', 'max:500'],
            'body' => ['required', 'array', 'min:1'],
            'body.*' => ['required', 'string'],
        ];
    }
}
