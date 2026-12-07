<?php

namespace App\Models;

use App\Enums\ReviewRecommendation;
use App\Enums\ReviewStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Review extends Model
{
    protected $fillable = [
        'submission_id',
        'reviewer_id',
        'status',
        'recommendation',
        'comments_to_author',
        'confidential_notes',
        'completed_at',
    ];

    protected function casts(): array
    {
        return [
            'status' => ReviewStatus::class,
            'recommendation' => ReviewRecommendation::class,
            'completed_at' => 'datetime',
        ];
    }

    public function submission(): BelongsTo
    {
        return $this->belongsTo(Submission::class);
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewer_id');
    }
}
