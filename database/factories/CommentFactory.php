<?php

namespace Database\Factories;

use App\Domains\Identity\Models\User;
use App\Domains\Publishing\Models\Article;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Domains\Publishing\Models\Comment>
 */
class CommentFactory extends Factory
{
    protected $model = \App\Domains\Publishing\Models\Comment::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'article_id' => Article::factory(),
            'body' => fake()->sentence(),
        ];
    }
}
