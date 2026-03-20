<?php

namespace Tests\Unit\Enums;

use App\Enums\BlockCategory;
use App\Enums\BlockType;
use PHPUnit\Framework\TestCase;

class BlockTypeTest extends TestCase
{
    /** @test */
    public function it_has_all_expected_block_types()
    {
        // Ensure we have a substantial number of block types
        $types = BlockType::cases();
        $this->assertGreaterThan(40, count($types));

        // Check core types exist
        $this->assertNotNull(BlockType::tryFrom('heading'));
        $this->assertNotNull(BlockType::tryFrom('paragraph'));
        $this->assertNotNull(BlockType::tryFrom('button'));
        $this->assertNotNull(BlockType::tryFrom('image'));
        $this->assertNotNull(BlockType::tryFrom('container'));
        $this->assertNotNull(BlockType::tryFrom('hero'));
    }

    /** @test */
    public function it_validates_block_types()
    {
        $this->assertTrue(BlockType::isValid('heading'));
        $this->assertTrue(BlockType::isValid('button'));
        $this->assertTrue(BlockType::isValid('container'));
        $this->assertFalse(BlockType::isValid('invalid-type'));
        $this->assertFalse(BlockType::isValid(''));
    }

    /** @test */
    public function it_returns_values_array()
    {
        $values = BlockType::values();

        $this->assertIsArray($values);
        $this->assertContains('heading', $values);
        $this->assertContains('button', $values);
        $this->assertContains('image', $values);
    }

    /** @test */
    public function it_identifies_container_types()
    {
        $this->assertTrue(BlockType::CONTAINER->isContainer());
        $this->assertTrue(BlockType::GRID_2->isContainer());
        $this->assertTrue(BlockType::SECTION->isContainer());
        $this->assertTrue(BlockType::CARD->isContainer());
        $this->assertTrue(BlockType::TABS->isContainer());
        $this->assertTrue(BlockType::ACCORDION->isContainer());

        $this->assertFalse(BlockType::HEADING->isContainer());
        $this->assertFalse(BlockType::BUTTON->isContainer());
        $this->assertFalse(BlockType::IMAGE->isContainer());
    }

    /** @test */
    public function it_identifies_leaf_types()
    {
        $this->assertTrue(BlockType::HEADING->isLeaf());
        $this->assertTrue(BlockType::BUTTON->isLeaf());
        $this->assertTrue(BlockType::IMAGE->isLeaf());
        $this->assertTrue(BlockType::VIDEO->isLeaf());

        $this->assertFalse(BlockType::CONTAINER->isLeaf());
        $this->assertFalse(BlockType::GRID_2->isLeaf());
    }

    /** @test */
    public function it_returns_labels_for_all_types()
    {
        foreach (BlockType::cases() as $type) {
            $label = $type->label();
            $this->assertNotEmpty($label);
            $this->assertIsString($label);
        }
    }

    /** @test */
    public function it_returns_icons_for_all_types()
    {
        foreach (BlockType::cases() as $type) {
            $icon = $type->icon();
            $this->assertNotEmpty($icon);
            $this->assertStringStartsWith('bi-', $icon);
        }
    }

    /** @test */
    public function it_returns_categories_for_all_types()
    {
        foreach (BlockType::cases() as $type) {
            $category = $type->category();
            $this->assertInstanceOf(BlockCategory::class, $category);
        }
    }

    /** @test */
    public function it_returns_default_settings_for_all_types()
    {
        foreach (BlockType::cases() as $type) {
            $settings = $type->defaultSettings();
            $this->assertIsArray($settings);

            // All types should have base settings
            $this->assertArrayHasKey('padding', $settings);
            $this->assertArrayHasKey('background', $settings);
            $this->assertArrayHasKey('text_color', $settings);
        }
    }

    /** @test */
    public function heading_has_correct_default_settings()
    {
        $settings = BlockType::HEADING->defaultSettings();

        $this->assertArrayHasKey('text', $settings);
        $this->assertArrayHasKey('tag', $settings);
        $this->assertEquals('New Heading', $settings['text']);
        $this->assertEquals('h2', $settings['tag']);
    }

    /** @test */
    public function button_has_correct_default_settings()
    {
        $settings = BlockType::BUTTON->defaultSettings();

        $this->assertArrayHasKey('text', $settings);
        $this->assertArrayHasKey('url', $settings);
        $this->assertArrayHasKey('style', $settings);
        $this->assertEquals('Click Me', $settings['text']);
        $this->assertEquals('#', $settings['url']);
        $this->assertEquals('primary', $settings['style']);
    }

    /** @test */
    public function it_groups_blocks_by_category()
    {
        $grouped = BlockType::groupedByCategory();

        $this->assertIsArray($grouped);
        $this->assertArrayHasKey('layout', $grouped);
        $this->assertArrayHasKey('content', $grouped);
        $this->assertArrayHasKey('media', $grouped);
        $this->assertArrayHasKey('interactive', $grouped);
        $this->assertArrayHasKey('marketing', $grouped);

        // Check that grouped items have expected structure
        foreach ($grouped as $category => $blocks) {
            foreach ($blocks as $block) {
                $this->assertArrayHasKey('value', $block);
                $this->assertArrayHasKey('label', $block);
                $this->assertArrayHasKey('icon', $block);
                $this->assertArrayHasKey('isContainer', $block);
            }
        }
    }

    /** @test */
    public function it_returns_common_blocks()
    {
        $common = BlockType::common();

        $this->assertIsArray($common);
        $this->assertGreaterThan(5, count($common));

        // Check that common blocks include essential types
        $commonValues = array_map(fn ($type) => $type->value, $common);
        $this->assertContains('heading', $commonValues);
        $this->assertContains('button', $commonValues);
        $this->assertContains('image', $commonValues);
    }

    /** @test */
    public function try_from_string_returns_correct_type()
    {
        $type = BlockType::tryFromString('heading');
        $this->assertSame(BlockType::HEADING, $type);

        $invalid = BlockType::tryFromString('invalid');
        $this->assertNull($invalid);
    }
}
