<?php

namespace Database\Factories;

use App\Models\Article;
use App\Models\ArticleReference;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ArticleReference>
 */
class ArticleReferenceFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'article_id' => Article::factory(),
            'position' => 1,
            'raw_text' => sprintf(
                '%s. %s, "%s," IEEE Trans. Knowl. Data Eng., vol. %d, pp. %d-%d, %d.',
                strtoupper(fake()->randomLetter()),
                fake()->lastName(),
                rtrim(fake()->sentence(6), '.'),
                fake()->numberBetween(1, 35),
                fake()->numberBetween(10, 100),
                fake()->numberBetween(105, 130),
                fake()->numberBetween(2018, 2026),
            ),
            'doi' => '10.1109/TKDE.'.fake()->numberBetween(2018, 2026).'.'.fake()->numberBetween(1000000, 9999999),
        ];
    }
}
