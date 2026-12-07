<?php

namespace Database\Factories;

use App\Enums\ReviewRecommendation;
use App\Models\Manuscript;
use App\Models\Review;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Review>
 */
class ReviewFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'manuscript_id' => Manuscript::factory(),
            'reviewer_id' => User::factory(),
            'round' => 1,
            'invited_at' => now()->subDays(14),
            'due_date' => now()->addDays(7)->toDateString(),
            'completed_at' => now()->subDays(2),
            'recommendation' => ReviewRecommendation::MinorRevision,
            'comments_author' => fake()->paragraph(),
            'comments_editor' => fake()->sentence(),
        ];
    }
}
