<?php

namespace App\Models;

use App\Enums\FileKind;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SubmissionFile extends Model
{
    protected $fillable = [
        'submission_id',
        'file_kind',
        'file_name',
        'storage_key',
        'mime_type',
        'size_bytes',
    ];

    protected function casts(): array
    {
        return [
            'file_kind' => FileKind::class,
            'size_bytes' => 'integer',
        ];
    }

    public function submission(): BelongsTo
    {
        return $this->belongsTo(Submission::class);
    }
}
