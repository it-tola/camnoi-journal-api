<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class SubscriptionResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'plan' => $this->plan?->value,
            'plan_label' => $this->plan?->label(),
            'amount' => (float) $this->amount,
            'status' => $this->status?->value,
            'starts_at' => $this->starts_at?->toIso8601String(),
            'expires_at' => $this->expires_at?->toIso8601String(),
            'latest_payment' => $this->whenLoaded('payments', fn () => $this->payments->first() ? new PaymentResource($this->payments->first()) : null),
        ];
    }
}
