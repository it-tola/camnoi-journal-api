<?php

namespace App\Models;

use Database\Factories\ManuscriptAuthorFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['manuscript_id', 'author_order', 'user_id', 'given_name', 'family_name', 'affiliation', 'is_corresponding'])]
class ManuscriptAuthor extends Model
{
    /** @use HasFactory<ManuscriptAuthorFactory> */
    use HasFactory, HasUuids;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'author_order' => 'integer',
            'is_corresponding' => 'boolean',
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
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * Format author name using IEEE initials (e.g., "J. A. Doe").
     */
    public function ieeeInitialedName(): string
    {
        $parts = preg_split('/\s+/', trim($this->given_name), -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $initials = implode(' ', array_map(
            fn (string $part): string => mb_substr($part, 0, 1).'.',
            $parts,
        ));

        return trim("{$initials} {$this->family_name}");
    }
}
