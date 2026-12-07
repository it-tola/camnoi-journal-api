<?php

namespace App\Models;

use App\Enums\ReviewRecommendation;
use Database\Factories\ReviewFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'manuscript_id',
    'reviewer_id',
    'round',
    'invited_at',
    'due_date',
    'completed_at',
    'recommendation',
    'comments_author',
    'comments_editor',
])]
class Review extends Model
{
    /** @use HasFactory<ReviewFactory> */
    use HasFactory, HasUuids;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'round' => 'integer',
            'invited_at' => 'datetime',
            'due_date' => 'date',
            'completed_at' => 'datetime',
            'recommendation' => ReviewRecommendation::class,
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
     * @return BelongsTo<User, $this>
     */
    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewer_id');
    }
}
