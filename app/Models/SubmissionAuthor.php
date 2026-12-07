<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SubmissionAuthor extends Model
{
    protected $fillable = [
        'submission_id',
        'user_id',
        'full_name',
        'email',
        'institution',
        'department',
        'orcid',
        'is_corresponding',
        'author_order',
    ];

    protected function casts(): array
    {
        return [
            'is_corresponding' => 'boolean',
            'author_order' => 'integer',
        ];
    }

    public function submission(): BelongsTo
    {
        return $this->belongsTo(Submission::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
