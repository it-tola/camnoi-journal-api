<?php

namespace Database\Factories;

use App\Enums\ArticleEventType;
use App\Models\Article;
use App\Models\ArticleEvent;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ArticleEvent>
 */
class ArticleEventFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'article_id' => Article::factory(),
            'event_type' => fake()->randomElement(ArticleEventType::cases()),
            'created_at' => now(),
        ];
    }
}
