<?php

namespace Database\Factories;

use App\Domains\Publishing\Models\Website;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Domains\Publishing\Models\WebsitePage>
 */
class WebsitePageFactory extends Factory
{
    protected $model = \App\Domains\Publishing\Models\WebsitePage::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = fake()->words(2, true);

        return [
            'website_id' => Website::factory(),
            'name' => ucwords($name),
            'slug' => Str::slug($name),
            'content' => [],
            'styles' => [],
            'meta' => [
                'title' => ucwords($name),
                'description' => fake()->sentence(),
            ],
            'position' => 0,
            'is_homepage' => false,
            'is_published' => true,
            'x_pos' => fake()->numberBetween(100, 500),
            'y_pos' => fake()->numberBetween(100, 500),
        ];
    }

    /**
     * Indicate that the page is the homepage.
     */
    public function homepage(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_homepage' => true,
            'slug' => 'home',
            'name' => 'Home',
        ]);
    }

    /**
     * Indicate that the page is unpublished (draft).
     */
    public function draft(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_published' => false,
        ]);
    }

    /**
     * Add sample content blocks.
     */
    public function withBlocks(?array $blocks = null): static
    {
        $defaultBlocks = $blocks ?? [
            [
                'id' => Str::uuid()->toString(),
                'type' => 'heading',
                'settings' => ['content' => 'Welcome', 'level' => 'h1'],
                'children' => [],
            ],
            [
                'id' => Str::uuid()->toString(),
                'type' => 'paragraph',
                'settings' => ['content' => 'This is sample content.'],
                'children' => [],
            ],
        ];

        return $this->state(fn (array $attributes) => [
            'content' => $defaultBlocks,
        ]);
    }

    /**
     * Add nested container block structure.
     */
    public function withNestedBlocks(): static
    {
        $childId1 = Str::uuid()->toString();
        $childId2 = Str::uuid()->toString();
        $containerId = Str::uuid()->toString();

        return $this->state(fn (array $attributes) => [
            'content' => [
                [
                    'id' => $containerId,
                    'type' => 'container',
                    'settings' => ['padding' => 'py-4'],
                    'children' => [
                        [
                            'id' => $childId1,
                            'type' => 'heading',
                            'settings' => ['content' => 'Nested Heading'],
                            'children' => [],
                        ],
                        [
                            'id' => $childId2,
                            'type' => 'paragraph',
                            'settings' => ['content' => 'Nested paragraph.'],
                            'children' => [],
                        ],
                    ],
                ],
            ],
        ]);
    }
}
