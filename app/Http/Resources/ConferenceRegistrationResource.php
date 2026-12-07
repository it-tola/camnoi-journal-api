<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ConferenceRegistrationResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'conference_id' => $this->conference_id,
            'full_name' => $this->full_name,
            'email' => $this->email,
            'institution' => $this->institution,
            'country' => $this->country,
            'participant_category' => $this->participant_category?->value,
            'attendance_mode' => $this->attendance_mode?->value,
            'fee_amount' => (float) $this->fee_amount,
            'payment_status' => $this->payment_status?->value,
            'registered_at' => $this->registered_at?->toIso8601String(),
            'latest_payment' => $this->whenLoaded('payments', fn () => $this->payments->first() ? new PaymentResource($this->payments->first()) : null),
        ];
    }
}
