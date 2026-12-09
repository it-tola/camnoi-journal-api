<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class UserResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'orcid' => $this->orcid,
            'department' => $this->department,
            'role' => $this->role?->value,
            'institution' => $this->whenLoaded('institution', fn () => [
                'id' => $this->institution->id,
                'name' => $this->institution->name,
                'country' => $this->institution->country,
            ]),
            'has_active_subscription' => $this->hasActiveSubscription(),
            'subscription_plan' => $this->activeSubscriptionPlan(),
        ];
    }
}
