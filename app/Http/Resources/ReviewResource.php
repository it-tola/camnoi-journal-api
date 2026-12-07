<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ReviewResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'status' => $this->status?->value,
            'recommendation' => $this->recommendation?->value,
            'comments_to_author' => $this->comments_to_author,
            'completed_at' => $this->completed_at?->toIso8601String(),
        ];
    }
}
