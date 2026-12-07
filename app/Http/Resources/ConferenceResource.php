<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ConferenceResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'slug' => $this->slug,
            'name' => $this->name,
            'full_name' => $this->full_name,
            'tagline' => $this->tagline,
            'venue' => $this->venue,
            'format' => $this->format,
            'start_date' => $this->start_date?->toDateString(),
            'end_date' => $this->end_date?->toDateString(),
            'registration_closes_at' => $this->registration_closes_at?->toIso8601String(),
            'important_dates' => $this->whenLoaded('importantDates', fn () => $this->importantDates->map(fn ($date) => [
                'label' => $date->label,
                'date' => $date->date_display,
                'status' => $date->status?->value,
                'description' => $date->description,
            ])),
            'program_days' => $this->whenLoaded('programSessions', fn () => $this->programSessions
                ->groupBy('day_key')
                ->map(fn ($sessions, $dayKey) => [
                    'id' => $dayKey,
                    'label' => $sessions->first()->day_label,
                    'sessions' => $sessions->map(fn ($session) => [
                        'time' => $session->start_time,
                        'title' => $session->title,
                        'speaker' => $session->speaker,
                        'type' => $session->session_type?->value,
                    ])->values(),
                ])->values()),
            'committees' => $this->whenLoaded('committeeMembers', fn () => $this->committeeMembers
                ->groupBy(fn ($member) => $member->group_type?->value)
                ->map(fn ($members, $group) => [
                    'id' => $group,
                    'people' => $members->map(fn ($member) => [
                        'name' => $member->name,
                        'role' => $member->role,
                        'affiliation' => $member->affiliation,
                    ])->values(),
                ])->values()),
        ];
    }
}
