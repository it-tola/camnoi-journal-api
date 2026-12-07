<?php

namespace App\Http\Requests\Subscription;

use App\Enums\SubscriptionPlan;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreSubscriptionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'plan' => ['required', 'string', Rule::enum(SubscriptionPlan::class)],
            'institution_id' => ['nullable', 'integer', 'exists:institutions,id'],
        ];
    }
}
