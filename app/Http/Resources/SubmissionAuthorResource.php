<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class SubmissionAuthorResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'full_name' => $this->full_name,
            'email' => $this->email,
            'institution' => $this->institution,
            'department' => $this->department,
            'orcid' => $this->orcid,
            'is_corresponding' => $this->is_corresponding,
            'author_order' => $this->author_order,
        ];
    }
}
