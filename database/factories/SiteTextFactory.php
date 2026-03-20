<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

class SiteTextFactory extends Factory
{
    protected $model = \App\Domains\Publishing\Models\SiteText::class;

    public function definition(): array
    {
        return [
            'key' => $this->faker->unique()->slug(),
            'lang' => $this->faker->randomElement(['en', 'fr', 'es', 'de']),
            'value' => $this->faker->sentence(),
        ];
    }
}
