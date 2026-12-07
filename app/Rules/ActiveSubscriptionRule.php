<?php

namespace App\Rules;

use App\Models\User;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class ActiveSubscriptionRule implements ValidationRule
{
    public function __construct(private readonly ?User $user) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! $this->user || ! $this->user->hasActiveSubscription()) {
            $fail('An active 1-year submission subscription is required to submit a research paper.');
        }
    }
}
