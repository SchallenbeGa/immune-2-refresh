<?php

namespace Tests\Unit\Services;

use App\Domains\Publishing\Models\WebsitePage;
use App\Services\BuilderService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BuilderServiceTest extends TestCase
{
    use RefreshDatabase;

    protected BuilderService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = new BuilderService;
    }

    // =====================
    // ADD BLOCK TESTS
    // =====================

    public function test_add_block_appends_to_empty_page(): void
    {
        $page = WebsitePage::factory()->create(['content' => []]);

        $block = $this->service->addBlock($page, ['type' => 'heading']);

        $page->refresh();

        $this->assertCount(1, $page->content);
        $this->assertEquals('heading', $page->content[0]['type']);
        $this->assertNotEmpty($page->content[0]['id']);
        $this->assertIsArray($page->content[0]['settings']);
    }

    public function test_add_block_appends_to_existing_content(): void
    {
        $existingBlock = [
            'id' => 'existing-block-id',
            'type' => 'paragraph',
            'settings' => ['content' => 'Existing'],
            'children' => [],
        ];

        $page = WebsitePage::factory()->create(['content' => [$existingBlock]]);

        $this->service->addBlock($page, ['type' => 'image']);

        $page->refresh();

        $this->assertCount(2, $page->content);
        $this->assertEquals('paragraph', $page->content[0]['type']);
        $this->assertEquals('image', $page->content[1]['type']);
    }

    public function test_add_block_at_specific_index(): void
    {
        $blocks = [
            ['id' => 'block-1', 'type' => 'heading', 'settings' => [], 'children' => []],
            ['id' => 'block-2', 'type' => 'paragraph', 'settings' => [], 'children' => []],
        ];

        $page = WebsitePage::factory()->create(['content' => $blocks]);

        $this->service->addBlock($page, ['type' => 'button', 'index' => 1]);

        $page->refresh();

        $this->assertCount(3, $page->content);
        $this->assertEquals('heading', $page->content[0]['type']);
        $this->assertEquals('button', $page->content[1]['type']);
        $this->assertEquals('paragraph', $page->content[2]['type']);
    }

    public function test_add_block_inside_parent_container(): void
    {
        $containerId = 'container-123';
        $blocks = [
            [
                'id' => $containerId,
                'type' => 'container',
                'settings' => [],
                'children' => [],
            ],
        ];

        $page = WebsitePage::factory()->create(['content' => $blocks]);

        $this->service->addBlock($page, [
            'type' => 'paragraph',
            'parent_id' => $containerId,
        ]);

        $page->refresh();

        $this->assertCount(1, $page->content);
        $this->assertCount(1, $page->content[0]['children']);
        $this->assertEquals('paragraph', $page->content[0]['children'][0]['type']);
    }

    public function test_add_block_generates_unique_id(): void
    {
        $page = WebsitePage::factory()->create(['content' => []]);

        $block1 = $this->service->addBlock($page, ['type' => 'heading']);
        $block2 = $this->service->addBlock($page, ['type' => 'paragraph']);

        $this->assertNotEquals($block1['id'], $block2['id']);
        $this->assertMatchesRegularExpression(
            '/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/',
            $block1['id']
        );
    }

    // =====================
    // UPDATE BLOCK TESTS
    // =====================

    public function test_update_block_modifies_settings(): void
    {
        $blockId = 'update-test-block';
        $blocks = [
            [
                'id' => $blockId,
                'type' => 'heading',
                'settings' => ['content' => 'Original Title'],
                'children' => [],
            ],
        ];

        $page = WebsitePage::factory()->create(['content' => $blocks]);

        $result = $this->service->updateBlock($page, $blockId, [
            'settings' => ['content' => 'Updated Title'],
        ]);

        $page->refresh();

        $this->assertTrue($result);
        $this->assertEquals('Updated Title', $page->content[0]['settings']['content']);
    }

    public function test_update_block_in_nested_structure(): void
    {
        $nestedBlockId = 'nested-block-id';
        $blocks = [
            [
                'id' => 'container-1',
                'type' => 'container',
                'settings' => [],
                'children' => [
                    [
                        'id' => $nestedBlockId,
                        'type' => 'paragraph',
                        'settings' => ['content' => 'Original'],
                        'children' => [],
                    ],
                ],
            ],
        ];

        $page = WebsitePage::factory()->create(['content' => $blocks]);

        $result = $this->service->updateBlock($page, $nestedBlockId, [
            'settings' => ['content' => 'Updated Nested'],
        ]);

        $page->refresh();

        $this->assertTrue($result);
        $this->assertEquals('Updated Nested', $page->content[0]['children'][0]['settings']['content']);
    }

    public function test_update_nonexistent_block_returns_false(): void
    {
        $page = WebsitePage::factory()->create(['content' => []]);

        $result = $this->service->updateBlock($page, 'nonexistent-id', [
            'settings' => ['content' => 'Test'],
        ]);

        $this->assertFalse($result);
    }

    // =====================
    // DELETE BLOCK TESTS
    // =====================

    public function test_delete_block_removes_from_root(): void
    {
        $blockId = 'delete-me';
        $blocks = [
            ['id' => $blockId, 'type' => 'heading', 'settings' => [], 'children' => []],
            ['id' => 'keep-me', 'type' => 'paragraph', 'settings' => [], 'children' => []],
        ];

        $page = WebsitePage::factory()->create(['content' => $blocks]);

        $result = $this->service->deleteBlock($page, $blockId);

        $page->refresh();

        $this->assertTrue($result);
        $this->assertCount(1, $page->content);
        $this->assertEquals('keep-me', $page->content[0]['id']);
    }

    public function test_delete_nested_block(): void
    {
        $nestedId = 'nested-delete-me';
        $blocks = [
            [
                'id' => 'container-1',
                'type' => 'container',
                'settings' => [],
                'children' => [
                    ['id' => $nestedId, 'type' => 'paragraph', 'settings' => [], 'children' => []],
                    ['id' => 'keep-nested', 'type' => 'heading', 'settings' => [], 'children' => []],
                ],
            ],
        ];

        $page = WebsitePage::factory()->create(['content' => $blocks]);

        $result = $this->service->deleteBlock($page, $nestedId);

        $page->refresh();

        $this->assertTrue($result);
        $this->assertCount(1, $page->content[0]['children']);
        $this->assertEquals('keep-nested', $page->content[0]['children'][0]['id']);
    }

    public function test_delete_nonexistent_block_returns_false(): void
    {
        $page = WebsitePage::factory()->create(['content' => []]);

        $result = $this->service->deleteBlock($page, 'nonexistent');

        $this->assertFalse($result);
    }

    // =====================
    // MOVE BLOCK TESTS
    // =====================

    public function test_move_block_reorders_at_root(): void
    {
        $blocks = [
            ['id' => 'block-a', 'type' => 'heading', 'settings' => [], 'children' => []],
            ['id' => 'block-b', 'type' => 'paragraph', 'settings' => [], 'children' => []],
            ['id' => 'block-c', 'type' => 'button', 'settings' => [], 'children' => []],
        ];

        $page = WebsitePage::factory()->create(['content' => $blocks]);

        // Move block-c to position 0
        $result = $this->service->moveBlock($page, 'block-c', null, 0);

        $page->refresh();

        $this->assertTrue($result);
        $this->assertEquals('block-c', $page->content[0]['id']);
        $this->assertEquals('block-a', $page->content[1]['id']);
        $this->assertEquals('block-b', $page->content[2]['id']);
    }

    public function test_move_block_into_container(): void
    {
        $blocks = [
            ['id' => 'block-a', 'type' => 'paragraph', 'settings' => [], 'children' => []],
            ['id' => 'container-1', 'type' => 'container', 'settings' => [], 'children' => []],
        ];

        $page = WebsitePage::factory()->create(['content' => $blocks]);

        // Move block-a into container-1
        $result = $this->service->moveBlock($page, 'block-a', 'container-1', 0);

        $page->refresh();

        $this->assertTrue($result);
        $this->assertCount(1, $page->content); // Only container at root now
        $this->assertCount(1, $page->content[0]['children']);
        $this->assertEquals('block-a', $page->content[0]['children'][0]['id']);
    }

    public function test_move_nonexistent_block_returns_false(): void
    {
        $page = WebsitePage::factory()->create(['content' => []]);

        $result = $this->service->moveBlock($page, 'nonexistent', null, 0);

        $this->assertFalse($result);
    }

    // =====================
    // DEFAULT SETTINGS TESTS
    // =====================

    public function test_add_block_includes_default_settings(): void
    {
        $page = WebsitePage::factory()->create(['content' => []]);

        $block = $this->service->addBlock($page, ['type' => 'heading']);

        $this->assertArrayHasKey('settings', $block);
        $this->assertIsArray($block['settings']);
        // Heading should have text and tag defaults
        $this->assertArrayHasKey('text', $block['settings']);
        $this->assertArrayHasKey('tag', $block['settings']);
    }

    public function test_add_button_block_has_button_specific_defaults(): void
    {
        $page = WebsitePage::factory()->create(['content' => []]);

        $block = $this->service->addBlock($page, ['type' => 'button']);

        $page->refresh();

        $settings = $page->content[0]['settings'];
        $this->assertArrayHasKey('text', $settings);
        $this->assertArrayHasKey('url', $settings);
        $this->assertArrayHasKey('style', $settings);
    }
}
