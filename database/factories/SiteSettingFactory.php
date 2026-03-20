<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

class SiteSettingFactory extends Factory
{
    protected $model = \App\Domains\Publishing\Models\SiteSetting::class;

    public function definition(): array
    {
        return [
            'key' => $this->faker->unique()->slug(),
            'type' => $this->faker->randomElement(['text', 'color', 'html', 'css', 'js', 'boolean', 'json']),
            'value' => $this->faker->sentence(),
            'meta' => null,
        ];
    }
}
