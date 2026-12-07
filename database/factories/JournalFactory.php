<?php

namespace Database\Factories;

use App\Models\Journal;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Journal>
 */
class JournalFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'title' => 'Camnoi Journal of '.fake()->words(3, true),
            'abbrev_title' => 'Camnoi J. '.ucfirst(fake()->word()),
            'issn_print' => sprintf('%04d-%04d', fake()->numberBetween(1000, 9999), fake()->numberBetween(1000, 9999)),
            'issn_online' => sprintf('%04d-%04d', fake()->numberBetween(1000, 9999), fake()->numberBetween(1000, 9999)),
        ];
    }
}
