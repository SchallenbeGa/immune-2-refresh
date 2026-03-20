<?php

namespace Database\Factories;

use App\Domains\Publishing\Models\Article;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class ArticleTranslationFactory extends Factory
{
    protected $model = \App\Domains\Publishing\Models\ArticleTranslation::class;

    /**
     * Define the model's default state.
     *
     * @return array
     */
    public function definition()
    {
        $title = $this->faker->sentence;

        return [
            'article_id' => Article::factory(),
            'lang' => 'en',
            'slug' => Str::slug($title),
            'title' => $title,
            'description' => $this->faker->paragraph,
            'body' => '<p>'.$this->faker->paragraph.'</p>',
            'content' => json_encode([]),
        ];
    }
}
