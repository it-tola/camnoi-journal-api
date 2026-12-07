<?php

namespace Database\Factories;

use App\Models\Issue;
use App\Models\Journal;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Issue>
 */
class IssueFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'journal_id' => Journal::factory(),
            'volume' => fake()->numberBetween(1, 20),
            'number' => fake()->numberBetween(1, 12),
            'pub_date' => fake()->date(),
        ];
    }
}
