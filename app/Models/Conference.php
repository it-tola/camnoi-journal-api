<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Conference extends Model
{
    protected $fillable = [
        'slug',
        'name',
        'full_name',
        'tagline',
        'venue',
        'format',
        'start_date',
        'end_date',
        'registration_closes_at',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'end_date' => 'date',
            'registration_closes_at' => 'datetime',
            'is_active' => 'boolean',
        ];
    }

    public function importantDates(): HasMany
    {
        return $this->hasMany(ImportantDate::class)->orderBy('sort_order');
    }

    public function programSessions(): HasMany
    {
        return $this->hasMany(ProgramSession::class)->orderBy('sort_order');
    }

    public function committeeMembers(): HasMany
    {
        return $this->hasMany(CommitteeMember::class)->orderBy('sort_order');
    }

    public function registrations(): HasMany
    {
        return $this->hasMany(ConferenceRegistration::class);
    }

    public function newsArticles(): HasMany
    {
        return $this->hasMany(NewsArticle::class)->orderByDesc('published_on');
    }
}
