<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class NewsArticle extends Model
{
    protected $fillable = [
        'conference_id',
        'slug',
        'title',
        'category',
        'summary',
        'body',
        'published_on',
    ];

    protected function casts(): array
    {
        return [
            'body' => 'array',
            'published_on' => 'datetime',
        ];
    }

    public function conference(): BelongsTo
    {
        return $this->belongsTo(Conference::class);
    }
}
