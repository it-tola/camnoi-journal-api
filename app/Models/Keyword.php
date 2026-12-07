<?php

namespace App\Models;

use Database\Factories\KeywordFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

#[Fillable(['term'])]
class Keyword extends Model
{
    /** @use HasFactory<KeywordFactory> */
    use HasFactory, HasUuids;

    /**
     * @return BelongsToMany<Manuscript, $this>
     */
    public function manuscripts(): BelongsToMany
    {
        return $this->belongsToMany(Manuscript::class, 'manuscript_keywords', 'keyword_id', 'manuscript_id');
    }
}
