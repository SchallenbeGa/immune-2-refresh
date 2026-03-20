<?php

namespace App\Services;

use App\Domains\Publishing\Models\WebsitePage;
use App\Enums\BlockType;
use Illuminate\Support\Str;

class BuilderService
{
    /**
     * Add a block to a page
     */
    public function addBlock(WebsitePage $page, array $data)
    {
        $content = $page->content ?? [];

        $type = $data['type'] ?? 'text';
        $parentId = $data['parent_id'] ?? null;
        $index = $data['index'] ?? null;

        $newBlock = [
            'id' => Str::uuid()->toString(),
            'type' => $type,
            'settings' => $this->getDefaultSettings($type),
            'children' => [],
        ];

        if ($parentId) {
            $inserted = false;
            $content = $this->addBlockRecursive($content, $parentId, $newBlock, $index, $inserted);
        } else {
            // Append to root or insert at index
            if ($index !== null) {
                array_splice($content, $index, 0, [$newBlock]);
            } else {
                $content[] = $newBlock;
            }
        }

        $page->content = $content;
        $page->save();

        return $newBlock;
    }

    private function addBlockRecursive($blocks, $parentId, $newBlock, $index, &$inserted)
    {
        foreach ($blocks as &$block) {
            if (isset($block['id']) && $block['id'] === $parentId) {
                if (! isset($block['children'])) {
                    $block['children'] = [];
                }

                if ($index !== null) {
                    array_splice($block['children'], $index, 0, [$newBlock]);
                } else {
                    $block['children'][] = $newBlock;
                }

                $inserted = true;

                return $blocks;
            }

            if (! empty($block['children'])) {
                $block['children'] = $this->addBlockRecursive($block['children'], $parentId, $newBlock, $index, $inserted);
                if ($inserted) {
                    return $blocks;
                }
            }
        }

        return $blocks;
    }

    /**
     * Get default settings for a block type
     *
     * Uses the BlockType enum for type-safe settings generation.
     */
    public function getDefaultSettings(string $type): array
    {
        $blockType = BlockType::tryFrom($type);

        if ($blockType) {
            return $blockType->defaultSettings();
        }

        // Fallback for unknown block types
        return [
            'padding' => '2rem',
            'background' => 'transparent',
            'text_color' => 'inherit',
            'data_source' => null,
            'data_model' => null,
            'data_field' => null,
            'show_when' => null,
            'hide_when' => null,
        ];
    }

    /**
     * Check if a block type is a container (can have children)
     */
    public function isContainerType(string $type): bool
    {
        $blockType = BlockType::tryFrom($type);

        return $blockType ? $blockType->isContainer() : false;
    }

    /**
     * Validate block type
     */
    public function isValidBlockType(string $type): bool
    {
        return BlockType::isValid($type);
    }

    /**
     * Get all available block types grouped by category
     */
    public function getBlockTypesGrouped(): array
    {
        return BlockType::groupedByCategory();
    }

    /**
     * Get commonly used blocks
     */
    public function getCommonBlocks(): array
    {
        return array_map(
            fn (BlockType $type) => [
                'value' => $type->value,
                'label' => $type->label(),
                'icon' => $type->icon(),
            ],
            BlockType::common()
        );
    }

    /**
     * Update a block's settings
     */
    public function updateBlock(\App\Domains\Publishing\Models\WebsitePage $page, string $blockId, array $data)
    {
        $content = $page->content ?? [];
        $updated = false;

        // Recursive function to find and update block
        $content = $this->updateBlockRecursive($content, $blockId, $data, $updated);

        if ($updated) {
            $page->content = $content;
            $page->save();
        }

        return $updated;
    }

    private function updateBlockRecursive($blocks, $targetId, $data, &$updated)
    {
        foreach ($blocks as &$block) {
            if (isset($block['id']) && $block['id'] === $targetId) {
                if (isset($data['settings'])) {
                    $newSettings = $data['settings'];
                    if (is_array($newSettings)) {
                        // Ensure existing settings is an array before merging
                        $existingSettings = $block['settings'] ?? [];
                        if (! is_array($existingSettings)) {
                            $existingSettings = [];
                        }
                        $block['settings'] = array_merge($existingSettings, $newSettings);
                    }
                }
                if (isset($data['html'])) {
                    $block['html'] = $data['html'];
                }
                $updated = true;

                return $blocks;
            }

            if (! empty($block['children'])) {
                $block['children'] = $this->updateBlockRecursive($block['children'], $targetId, $data, $updated);
            }
        }

        return $blocks;
    }

    /**
     * Delete a block recursively
     */
    public function deleteBlock(\App\Domains\Publishing\Models\WebsitePage $page, string $blockId)
    {
        $content = $page->content ?? [];
        $deleted = false;

        $content = $this->deleteBlockRecursive($content, $blockId, $deleted);

        if ($deleted) {
            $page->content = $content;
            $page->save();
        }

        return $deleted;
    }

    private function deleteBlockRecursive($blocks, $targetId, &$deleted)
    {
        foreach ($blocks as $key => &$block) {
            if (isset($block['id']) && $block['id'] === $targetId) {
                unset($blocks[$key]);
                $deleted = true;

                return array_values($blocks); // Reindex array
            }

            if (! empty($block['children'])) {
                $block['children'] = $this->deleteBlockRecursive($block['children'], $targetId, $deleted);
                if ($deleted) {
                    return $blocks;
                }
            }
        }

        return $blocks;
    }

    /**
     * Move a block
     */
    public function moveBlock(\App\Domains\Publishing\Models\WebsitePage $page, string $blockId, ?string $newParentId, int $newIndex)
    {
        $content = $page->content ?? [];

        // 1. Find and remove the block from its old position
        $block = null;
        $found = false;

        // Helper to extract block
        $content = $this->extractBlockRecursive($content, $blockId, $block, $found);

        if (! $found || ! $block) {
            return false; // Block not found
        }

        // 2. Insert block at new position
        if ($newParentId) {
            $inserted = false;
            $content = $this->insertBlockRecursive($content, $newParentId, $block, $newIndex, $inserted);
        } else {
            // Root level
            array_splice($content, $newIndex, 0, [$block]);
        }

        $page->content = $content;
        $page->save();

        return true;
    }

    private function extractBlockRecursive($blocks, $targetId, &$foundBlock, &$found)
    {
        foreach ($blocks as $key => &$block) {
            if (isset($block['id']) && $block['id'] === $targetId) {
                $foundBlock = $block;
                unset($blocks[$key]);
                $found = true;

                return array_values($blocks);
            }

            if (! empty($block['children'])) {
                $block['children'] = $this->extractBlockRecursive($block['children'], $targetId, $foundBlock, $found);
                if ($found) {
                    return $blocks;
                }
            }
        }

        return $blocks;
    }

    private function insertBlockRecursive($blocks, $parentId, $blockToInsert, $index, &$inserted)
    {
        foreach ($blocks as &$block) {
            if (isset($block['id']) && $block['id'] === $parentId) {
                if (! isset($block['children'])) {
                    $block['children'] = [];
                }
                // Splice into children array
                array_splice($block['children'], $index, 0, [$blockToInsert]);
                $inserted = true;

                return $blocks;
            }

            if (! empty($block['children'])) {
                $block['children'] = $this->insertBlockRecursive($block['children'], $parentId, $blockToInsert, $index, $inserted);
                if ($inserted) {
                    return $blocks;
                }
            }
        }

        return $blocks;
    }

    /**
     * Find a block recursively
     */
    public function findBlock(\App\Domains\Publishing\Models\WebsitePage $page, string $blockId)
    {
        $content = $page->content ?? [];
        $block = null;

        $this->findBlockRecursive($content, $blockId, $block);

        return $block;
    }

    private function findBlockRecursive($blocks, $targetId, &$foundBlock)
    {
        foreach ($blocks as $block) {
            if (isset($block['id']) && $block['id'] === $targetId) {
                $foundBlock = $block;

                return;
            }

            if (! empty($block['children'])) {
                $this->findBlockRecursive($block['children'], $targetId, $foundBlock);
                if ($foundBlock) {
                    return;
                }
            }
        }
    }

    /**
     * Ensure all blocks have IDs (self-healing)
     */
    public function ensureBlockIds(\App\Domains\Publishing\Models\WebsitePage $page)
    {
        $content = $page->content ?? [];
        $updated = false;

        $content = $this->ensureBlockIdsRecursive($content, $updated);

        if ($updated) {
            $page->content = $content;
            $page->save();
        }
    }

    private function ensureBlockIdsRecursive($blocks, &$updated)
    {
        // Safety: decode if string
        if (is_string($blocks)) {
            $blocks = json_decode($blocks, true) ?? [];
        }
        if (! is_array($blocks)) {
            $blocks = [];
        }

        foreach ($blocks as &$block) {
            if (! isset($block['id']) || empty($block['id'])) {
                $block['id'] = Str::uuid()->toString();
                $updated = true;
            }

            if (! empty($block['children'])) {
                $block['children'] = $this->ensureBlockIdsRecursive($block['children'], $updated);
            }
        }

        return $blocks;
    }
}
