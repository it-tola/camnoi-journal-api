<?php

namespace App\Models;

use App\Enums\SessionType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProgramSession extends Model
{
    protected $fillable = [
        'conference_id',
        'day_key',
        'day_label',
        'session_date',
        'start_time',
        'title',
        'speaker',
        'session_type',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'session_date' => 'date',
            'session_type' => SessionType::class,
            'sort_order' => 'integer',
        ];
    }

    public function conference(): BelongsTo
    {
        return $this->belongsTo(Conference::class);
    }
}
