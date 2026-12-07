<?php

namespace App\Models;

use Database\Factories\JournalFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;

#[Fillable(['title', 'abbrev_title', 'issn_print', 'issn_online'])]
class Journal extends Model
{
    /** @use HasFactory<JournalFactory> */
    use HasFactory, HasUuids;

    /**
     * @return HasMany<Issue, $this>
     */
    public function issues(): HasMany
    {
        return $this->hasMany(Issue::class, 'journal_id');
    }

    /**
     * @return HasMany<Manuscript, $this>
     */
    public function manuscripts(): HasMany
    {
        return $this->hasMany(Manuscript::class, 'journal_id');
    }

    /**
     * @return HasManyThrough<Article, Issue, $this>
     */
    public function articles(): HasManyThrough
    {
        return $this->hasManyThrough(Article::class, Issue::class, 'journal_id', 'issue_id');
    }
}
