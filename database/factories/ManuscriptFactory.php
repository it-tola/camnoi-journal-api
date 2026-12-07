<?php

namespace Database\Factories;

use App\Enums\ManuscriptStatus;
use App\Models\Journal;
use App\Models\Manuscript;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Manuscript>
 */
class ManuscriptFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'journal_id' => Journal::factory(),
            'submitter_id' => User::factory(),
            'title' => rtrim(fake()->sentence(8), '.'),
            'abstract' => fake()->paragraphs(2, true),
            'status' => ManuscriptStatus::Submitted,
            'submitted_at' => now()->subDays(14),
            'decided_at' => null,
        ];
    }
}
