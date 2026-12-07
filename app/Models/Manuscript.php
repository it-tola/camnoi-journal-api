<?php

namespace App\Models;

use App\Enums\ManuscriptStatus;
use Database\Factories\ManuscriptFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable(['journal_id', 'submitter_id', 'title', 'abstract', 'status', 'submitted_at', 'decided_at'])]
class Manuscript extends Model
{
    /** @use HasFactory<ManuscriptFactory> */
    use HasFactory, HasUuids;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => ManuscriptStatus::class,
            'submitted_at' => 'datetime',
            'decided_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Journal, $this>
     */
    public function journal(): BelongsTo
    {
        return $this->belongsTo(Journal::class, 'journal_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function submitter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'submitter_id');
    }

    /**
     * @return HasMany<ManuscriptAuthor, $this>
     */
    public function authors(): HasMany
    {
        return $this->hasMany(ManuscriptAuthor::class, 'manuscript_id')->orderBy('author_order');
    }

    /**
     * @return BelongsToMany<Keyword, $this>
     */
    public function keywords(): BelongsToMany
    {
        return $this->belongsToMany(Keyword::class, 'manuscript_keywords', 'manuscript_id', 'keyword_id');
    }

    /**
     * @return HasMany<ManuscriptFile, $this>
     */
    public function files(): HasMany
    {
        return $this->hasMany(ManuscriptFile::class, 'manuscript_id');
    }

    /**
     * @return HasMany<Review, $this>
     */
    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class, 'manuscript_id');
    }

    /**
     * @return HasOne<Article, $this>
     */
    public function article(): HasOne
    {
        return $this->hasOne(Article::class, 'manuscript_id');
    }
}
