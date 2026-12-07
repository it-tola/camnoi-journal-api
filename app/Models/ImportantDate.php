<?php

namespace App\Models;

use App\Enums\DateStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ImportantDate extends Model
{
    protected $fillable = [
        'conference_id',
        'label',
        'date_display',
        'due_date',
        'status',
        'description',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'due_date' => 'date',
            'status' => DateStatus::class,
            'sort_order' => 'integer',
        ];
    }

    public function conference(): BelongsTo
    {
        return $this->belongsTo(Conference::class);
    }
}
