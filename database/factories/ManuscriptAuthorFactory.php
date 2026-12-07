<?php

namespace Database\Factories;

use App\Models\Manuscript;
use App\Models\ManuscriptAuthor;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ManuscriptAuthor>
 */
class ManuscriptAuthorFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'manuscript_id' => Manuscript::factory(),
            'author_order' => 1,
            'user_id' => User::factory(),
            'given_name' => fake()->firstName(),
            'family_name' => fake()->lastName(),
            'affiliation' => fake()->company().', Department of Computer Science',
            'is_corresponding' => true,
        ];
    }
}
