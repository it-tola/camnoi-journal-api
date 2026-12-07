<?php

namespace App\Models;

use Database\Factories\ArticleFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['manuscript_id', 'issue_id', 'doi', 'first_page', 'last_page', 'published_at'])]
class Article extends Model
{
    /** @use HasFactory<ArticleFactory> */
    use HasFactory, HasUuids;

    private const array IEEE_MONTHS = [
        1 => 'Jan.',
        2 => 'Feb.',
        3 => 'Mar.',
        4 => 'Apr.',
        5 => 'May',
        6 => 'June',
        7 => 'July',
        8 => 'Aug.',
        9 => 'Sep.',
        10 => 'Oct.',
        11 => 'Nov.',
        12 => 'Dec.',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'first_page' => 'integer',
            'last_page' => 'integer',
            'published_at' => 'date',
        ];
    }

    /**
     * @return BelongsTo<Manuscript, $this>
     */
    public function manuscript(): BelongsTo
    {
        return $this->belongsTo(Manuscript::class, 'manuscript_id');
    }

    /**
     * @return BelongsTo<Issue, $this>
     */
    public function issue(): BelongsTo
    {
        return $this->belongsTo(Issue::class, 'issue_id');
    }

    /**
     * @return HasMany<ArticleReference, $this>
     */
    public function references(): HasMany
    {
        return $this->hasMany(ArticleReference::class, 'article_id')->orderBy('position');
    }

    /**
     * @return HasMany<ArticleEvent, $this>
     */
    public function events(): HasMany
    {
        return $this->hasMany(ArticleEvent::class, 'article_id');
    }

    /**
     * Format the article as an IEEE-style bibliographic citation.
     */
    public function formatIeeeCitation(): string
    {
        $this->loadMissing(['manuscript.authors', 'issue.journal']);

        $manuscript = $this->manuscript;
        $issue = $this->issue;
        $journal = $issue->journal;

        $names = $manuscript->authors
            ->sortBy('author_order')
            ->map(fn (ManuscriptAuthor $author): string => $author->ieeeInitialedName())
            ->values()
            ->all();

        $authorCount = count($names);
        $authorsText = match (true) {
            $authorCount === 0 => '',
            $authorCount > 6 => "{$names[0]} et al.",
            $authorCount === 1 => $names[0],
            $authorCount === 2 => "{$names[0]} and {$names[1]}",
            default => implode(', ', array_slice($names, 0, -1)).', and '.end($names),
        };

        $month = self::IEEE_MONTHS[$issue->pub_date->month] ?? $issue->pub_date->format('M.');
        $pages = ($this->first_page !== null && $this->last_page !== null)
            ? ", pp. {$this->first_page}–{$this->last_page}"
            : '';
        $doi = ($this->doi !== null && $this->doi !== '')
            ? ", doi: {$this->doi}"
            : '';

        $prefix = $authorsText !== '' ? "{$authorsText}, " : '';

        return "{$prefix}“{$manuscript->title},” {$journal->abbrev_title}, vol. {$issue->volume}, no. {$issue->number}{$pages}, {$month} {$issue->pub_date->year}{$doi}.";
    }

    /**
     * @return Attribute<string, never>
     */
    protected function ieeeCitation(): Attribute
    {
        return Attribute::make(
            get: fn (): string => $this->formatIeeeCitation(),
        );
    }
}
