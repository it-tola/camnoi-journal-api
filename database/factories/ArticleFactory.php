<?php

namespace Database\Factories;

use App\Models\Article;
use App\Models\Issue;
use App\Models\Manuscript;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Article>
 */
class ArticleFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $firstPage = fake()->numberBetween(1, 200);

        return [
            'manuscript_id' => Manuscript::factory(),
            'issue_id' => Issue::factory(),
            'doi' => '10.1109/CAMNOI.'.fake()->year().'.'.fake()->unique()->numberBetween(100000, 999999),
            'first_page' => $firstPage,
            'last_page' => $firstPage + fake()->numberBetween(6, 15),
            'published_at' => fake()->date(),
        ];
    }
}
