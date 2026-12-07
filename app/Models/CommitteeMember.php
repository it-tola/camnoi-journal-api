<?php

namespace App\Models;

use App\Enums\CommitteeGroup;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CommitteeMember extends Model
{
    protected $fillable = [
        'conference_id',
        'group_type',
        'name',
        'role',
        'affiliation',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'group_type' => CommitteeGroup::class,
            'sort_order' => 'integer',
        ];
    }

    public function conference(): BelongsTo
    {
        return $this->belongsTo(Conference::class);
    }
}
