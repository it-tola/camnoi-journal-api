<?php

namespace App\Models;

use App\Enums\ArticleType;
use App\Enums\SubmissionStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Str;

class Submission extends Model
{
    protected $fillable = [
        'paper_code',
        'submitter_id',
        'journal_id',
        'discipline_id',
        'conference_id',
        'title',
        'abstract',
        'keywords',
        'article_type',
        'funding_declaration',
        'conflict_declaration',
        'ethics_declaration',
        'originality_confirmed',
        'author_approval_confirmed',
        'ethics_confirmed',
        'status',
        'submitted_at',
    ];

    protected function casts(): array
    {
        return [
            'article_type' => ArticleType::class,
            'status' => SubmissionStatus::class,
            'originality_confirmed' => 'boolean',
            'author_approval_confirmed' => 'boolean',
            'ethics_confirmed' => 'boolean',
            'submitted_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Submission $submission): void {
            if (empty($submission->paper_code)) {
                $submission->paper_code = 'CN-' . strtoupper(Str::random(6));
            }
        });
    }

    public function submitter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'submitter_id');
    }

    public function journal(): BelongsTo
    {
        return $this->belongsTo(Journal::class);
    }

    public function discipline(): BelongsTo
    {
        return $this->belongsTo(Discipline::class);
    }

    public function conference(): BelongsTo
    {
        return $this->belongsTo(Conference::class);
    }

    public function authors(): HasMany
    {
        return $this->hasMany(SubmissionAuthor::class)->orderBy('author_order');
    }

    public function files(): HasMany
    {
        return $this->hasMany(SubmissionFile::class);
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class);
    }

    public function publication(): HasOne
    {
        return $this->hasOne(Publication::class);
    }

    public function conferenceRegistrations(): HasMany
    {
        return $this->hasMany(ConferenceRegistration::class);
    }
}
