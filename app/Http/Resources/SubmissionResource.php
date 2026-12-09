<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class SubmissionResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'paper_code' => $this->paper_code,
            'title' => $this->title,
            'abstract' => $this->abstract,
            'keywords' => $this->keywords,
            'article_type' => $this->article_type?->value,
            'status' => $this->status?->value,
            'submitted_at' => $this->submitted_at?->toIso8601String(),
            'publication_slug' => $this->whenLoaded('publication', fn () => $this->publication?->slug),
            'journal' => $this->whenLoaded('journal', fn () => new JournalResource($this->journal)),
            'discipline' => $this->whenLoaded('discipline', fn () => new DisciplineResource($this->discipline)),
            'authors' => SubmissionAuthorResource::collection($this->whenLoaded('authors')),
            'files' => SubmissionFileResource::collection($this->whenLoaded('files')),
            'reviews' => ReviewResource::collection($this->whenLoaded('reviews')),
        ];
    }
}
