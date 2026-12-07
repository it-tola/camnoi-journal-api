<?php

namespace Database\Factories;

use App\Enums\ManuscriptFileType;
use App\Models\Manuscript;
use App\Models\ManuscriptFile;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ManuscriptFile>
 */
class ManuscriptFileFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'manuscript_id' => Manuscript::factory(),
            'version' => 1,
            'file_type' => ManuscriptFileType::Manuscript,
            'storage_path' => 'manuscripts/'.fake()->uuid().'/v1/manuscript.pdf',
            'uploaded_at' => now(),
        ];
    }
}
