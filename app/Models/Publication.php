<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Publication extends Model
{
    protected $fillable = [
        'submission_id',
        'journal_id',
        'discipline_id',
        'slug',
        'title',
        'abstract',
        'authors_display',
        'primary_affiliation',
        'doi',
        'citations_count',
        'open_access',
        'published_on',
    ];

    protected function casts(): array
    {
        return [
            'citations_count' => 'integer',
            'open_access' => 'boolean',
            'published_on' => 'datetime',
        ];
    }

    public function submission(): BelongsTo
    {
        return $this->belongsTo(Submission::class);
    }

    public function journal(): BelongsTo
    {
        return $this->belongsTo(Journal::class);
    }

    public function discipline(): BelongsTo
    {
        return $this->belongsTo(Discipline::class);
    }

    public function tags(): BelongsToMany
    {
        return $this->belongsToMany(Tag::class, 'publication_tags');
    }
}
