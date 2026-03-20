<?php

namespace Database\Factories;

use App\Domains\Identity\Models\User;
use App\Domains\Publishing\Models\Website;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Domains\Publishing\Models\Website>
 */
class WebsiteFactory extends Factory
{
    protected $model = \App\Domains\Publishing\Models\Website::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = fake()->company();

        return [
            'user_id' => User::factory(),
            'name' => $name,
            'slug' => Str::slug($name).'-'.fake()->unique()->randomNumber(4),
            'template_type' => fake()->randomElement(['blank', 'business', 'portfolio', 'blog']),
            'meta_title' => $name.' - '.fake()->catchPhrase(),
            'meta_description' => fake()->sentence(10),
            'theme' => json_encode(['primary_color' => '#007bff', 'font' => 'Inter']),
            'is_published' => false,
            'settings' => [],
            'custom_domain' => null,
            'stripe_enabled' => false,
            'aliexpress_enabled' => false,
            'archived_at' => null,
        ];
    }

    /**
     * Indicate that the website is published.
     */
    public function published(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_published' => true,
        ]);
    }

    /**
     * Indicate that the website is archived.
     */
    public function archived(): static
    {
        return $this->state(fn (array $attributes) => [
            'archived_at' => now(),
        ]);
    }

    /**
     * Set specific template type.
     */
    public function template(string $type): static
    {
        return $this->state(fn (array $attributes) => [
            'template_type' => $type,
        ]);
    }
}
