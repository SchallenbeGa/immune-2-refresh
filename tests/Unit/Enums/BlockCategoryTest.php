<?php

namespace Tests\Unit\Enums;

use App\Enums\BlockCategory;
use PHPUnit\Framework\TestCase;

class BlockCategoryTest extends TestCase
{
    /** @test */
    public function it_has_all_expected_categories()
    {
        $categories = BlockCategory::cases();
        $this->assertCount(8, $categories);

        $this->assertNotNull(BlockCategory::tryFrom('layout'));
        $this->assertNotNull(BlockCategory::tryFrom('content'));
        $this->assertNotNull(BlockCategory::tryFrom('media'));
        $this->assertNotNull(BlockCategory::tryFrom('interactive'));
        $this->assertNotNull(BlockCategory::tryFrom('marketing'));
        $this->assertNotNull(BlockCategory::tryFrom('ecommerce'));
        $this->assertNotNull(BlockCategory::tryFrom('navigation'));
        $this->assertNotNull(BlockCategory::tryFrom('social'));
    }

    /** @test */
    public function it_returns_labels_for_all_categories()
    {
        foreach (BlockCategory::cases() as $category) {
            $label = $category->label();
            $this->assertNotEmpty($label);
            $this->assertIsString($label);
        }

        $this->assertEquals('Layout', BlockCategory::LAYOUT->label());
        $this->assertEquals('E-Commerce', BlockCategory::ECOMMERCE->label());
    }

    /** @test */
    public function it_returns_icons_for_all_categories()
    {
        foreach (BlockCategory::cases() as $category) {
            $icon = $category->icon();
            $this->assertNotEmpty($icon);
            $this->assertStringStartsWith('bi-', $icon);
        }
    }

    /** @test */
    public function it_returns_descriptions_for_all_categories()
    {
        foreach (BlockCategory::cases() as $category) {
            $description = $category->description();
            $this->assertNotEmpty($description);
            $this->assertIsString($description);
        }
    }

    /** @test */
    public function it_returns_correct_order()
    {
        $this->assertEquals(1, BlockCategory::LAYOUT->order());
        $this->assertEquals(2, BlockCategory::CONTENT->order());
        $this->assertEquals(8, BlockCategory::SOCIAL->order());
    }

    /** @test */
    public function sorted_returns_categories_in_order()
    {
        $sorted = BlockCategory::sorted();

        $this->assertSame(BlockCategory::LAYOUT, $sorted[0]);
        $this->assertSame(BlockCategory::CONTENT, $sorted[1]);
        $this->assertSame(BlockCategory::SOCIAL, $sorted[7]);
    }

    /** @test */
    public function as_options_returns_correct_format()
    {
        $options = BlockCategory::asOptions();

        $this->assertIsArray($options);
        $this->assertCount(8, $options);

        foreach ($options as $option) {
            $this->assertArrayHasKey('value', $option);
            $this->assertArrayHasKey('label', $option);
        }

        // First option should be layout
        $this->assertEquals('layout', $options[0]['value']);
        $this->assertEquals('Layout', $options[0]['label']);
    }
}
