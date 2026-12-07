<?php

namespace App\Models;

use App\Enums\ManuscriptFileType;
use Database\Factories\ManuscriptFileFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['manuscript_id', 'version', 'file_type', 'storage_path', 'uploaded_at'])]
class ManuscriptFile extends Model
{
    /** @use HasFactory<ManuscriptFileFactory> */
    use HasFactory, HasUuids;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'version' => 'integer',
            'file_type' => ManuscriptFileType::class,
            'uploaded_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Manuscript, $this>
     */
    public function manuscript(): BelongsTo
    {
        return $this->belongsTo(Manuscript::class, 'manuscript_id');
    }
}
