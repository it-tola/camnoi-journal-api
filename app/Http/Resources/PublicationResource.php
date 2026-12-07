<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PublicationResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'slug' => $this->slug,
            'title' => $this->title,
            'category' => $this->whenLoaded('discipline', fn () => $this->discipline->name),
            'authors' => $this->authors_display,
            'affiliation' => $this->primary_affiliation,
            'published_on' => $this->published_on?->format('d M Y'),
            'abstract' => $this->abstract,
            'tags' => $this->whenLoaded('tags', fn () => $this->tags->pluck('name')->values()),
            'citations' => $this->citations_count,
            'journal' => $this->whenLoaded('journal', fn () => $this->journal->name),
            'doi' => $this->doi,
            'open_access' => $this->open_access,
        ];
    }
}
