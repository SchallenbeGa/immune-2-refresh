<?php

namespace App\Http\Controllers\Builder;

use App\Domains\Publishing\Models\Website;
use App\Domains\Publishing\Models\WebsitePage;
use App\Enums\BlockType;
use App\Http\Controllers\Controller;
use App\Services\BuilderService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

/**
 * BlockController
 *
 * Handles all block-related CRUD operations for the website builder.
 * Extracted from WebsiteBuilderController for better separation of concerns.
 */
class BlockController extends Controller
{
    protected BuilderService $builderService;

    public function __construct(BuilderService $builderService)
    {
        $this->builderService = $builderService;
    }

    /**
     * Add a block to the page
     */
    public function store(Request $request, $websiteId)
    {
        $website = Website::findOrFail($websiteId);
        $this->authorizeUser($website);

        $page = $this->resolvePage($website, $request->input('page_id'));

        // Handle "null" string from JS
        $parentId = $request->input('parent_id');
        if ($parentId === 'null') {
            $parentId = null;
        }

        $type = $request->input('type', 'text');

        // Validate block type if provided
        if (!BlockType::isValid($type)) {
            Log::warning("Invalid block type requested: {$type}");
            // Fall back to text if invalid
            $type = 'text';
        }

        $this->captureState($page);

        $index = $request->input('index');
        $newBlock = $this->builderService->addBlock($page, [
            'type' => $type,
            'parent_id' => $parentId,
            'index' => $index !== null ? (int) $index : null,
        ]);

        Log::info('Block added', ['type' => $type, 'blockId' => $newBlock['id'], 'pageId' => $page->id]);

        return $this->renderCanvas($request, $website);
    }

    /**
     * Update block settings
     */
    public function update(Request $request, $websiteId, $blockId)
    {
        $website = Website::findOrFail($websiteId);
        $this->authorizeUser($website);

        $page = $this->resolvePage($website, $request->input('page_id') ?? $request->query('page_id'));

        if (!$page) {
            return response('Page not found', 404);
        }

        $this->captureState($page);

        $data = $request->only(['settings', 'html']);

        // Sanitize rich text settings
        if (isset($data['settings']) && is_array($data['settings'])) {
            $data['settings'] = $this->sanitizeSettings($data['settings']);
        }

        $updated = $this->builderService->updateBlock($page, $blockId, $data);

        $page->refresh();
        $block = $this->builderService->findBlock($page, $blockId);

        if (!$block) {
            Log::error('Block not found after update', ['blockId' => $blockId, 'pageId' => $page->id]);

            return '<span id="save-indicator" hx-swap-oob="true" class="text-danger ml-2"><i class="bi bi-exclamation-circle"></i> Block not found</span>';
        }

        $blockHtml = $this->renderBlock($block, $website, $page->id);

        return '<span id="save-indicator" hx-swap-oob="true" class="text-success ml-2"><i class="bi bi-check-circle"></i></span>' .
            '<div id="block-' . $blockId . '" hx-swap-oob="outerHTML">' . $blockHtml . '</div>';
    }

    /**
     * Delete a block
     */
    public function destroy(Request $request, $websiteId, $blockId)
    {
        Log::info("Delete Block Request: Website $websiteId, Block $blockId. User: " . Auth::id());

        $website = Website::findOrFail($websiteId);
        $this->authorizeUser($website);

        $page = $this->resolvePage($website, $request->input('page_id'));

        $this->captureState($page);
        $deleted = $this->builderService->deleteBlock($page, $blockId);

        Log::info('Block deleted', ['blockId' => $blockId, 'success' => $deleted]);

        return $this->renderCanvas($request, $website);
    }

    /**
     * Move a block to a new position
     */
    public function move(Request $request, $websiteId)
    {
        $website = Website::findOrFail($websiteId);
        $this->authorizeUser($website);

        $page = $this->resolvePage($website, $request->input('page_id'));

        $blockId = $request->input('block_id');
        $parentId = $request->input('parent_id') === 'null' ? null : $request->input('parent_id');
        $newIndex = (int) $request->input('new_index', 0);

        if ($blockId) {
            $this->captureState($page);
            $this->builderService->moveBlock($page, $blockId, $parentId, $newIndex);
        }

        return $this->renderCanvas($request, $website);
    }

    /**
     * Get block settings form
     */
    public function settings(Request $request, $websiteId, $blockId)
    {
        $website = Website::findOrFail($websiteId);
        $this->authorizeUser($website);
        $page = $this->resolvePage($website, $request->query('page_id'));

        if (!$page) {
            return '<div class="alert alert-danger">Page not found</div>';
        }

        $block = $this->builderService->findBlock($page, $blockId);

        if (!$block) {
            return '<div class="alert alert-warning">Block not found</div>';
        }

        return view('builder.partials.block-settings', [
            'website' => $website,
            'block' => $block,
        ]);
    }

    /**
     * Get available block types grouped by category
     */
    public function types()
    {
        return response()->json([
            'grouped' => BlockType::groupedByCategory(),
            'common' => $this->builderService->getCommonBlocks(),
        ]);
    }

    // =====================
    // HELPER METHODS
    // =====================

    protected function authorizeUser(Website $website): void
    {
        if ($website->user_id !== Auth::id()) {
            abort(403);
        }
    }

    protected function resolvePage(Website $website, ?string $pageId): WebsitePage
    {
        if ($pageId && $pageId !== 'null') {
            $page = $website->pages()->find($pageId);
            if ($page) {
                return $page;
            }
        }

        // Fallback to homepage
        $page = $website->pages()->where('is_homepage', true)->first();
        if ($page) {
            return $page;
        }

        // Final fallback to first page
        return $website->pages()->firstOrFail();
    }

    protected function sanitizeSettings(array $settings): array
    {
        foreach ($settings as $key => $value) {
            if (is_string($value) && in_array($key, ['text', 'content'])) {
                $settings[$key] = strip_tags($value, '<b><strong><i><em><u><a><br><span>');
            }
        }

        return $settings;
    }

    protected function captureState(WebsitePage $page): void
    {
        $history = session('builder_history_' . $page->id, []);
        $history[] = $page->content;

        if (count($history) > 20) {
            array_shift($history);
        }

        session(['builder_history_' . $page->id => $history]);
        session()->forget('builder_redo_' . $page->id);
    }

    protected function renderCanvas(Request $request, Website $website)
    {
        $pageId = $request->input('page_id');
        $page = $pageId ? $website->pages()->find($pageId) : $website->pages()->where('is_homepage', true)->first();

        if (!$page) {
            $page = $website->pages()->first();
        }

        if ($page) {
            $this->builderService->ensureBlockIds($page);
        }

        return view('builder.canvas', [
            'website' => $website,
            'page' => $page,
            'blocks' => $page ? ($page->content ?? []) : [],
        ]);
    }

    protected function renderBlock(array $block, Website $website, int $pageId): string
    {
        $componentTypes = [
            'video',
            'audio',
            'heading',
            'text',
            'paragraph',
            'button',
            'image',
            'container',
            'card',
            'grid',
            'grid-2',
            'table',
            'tabs',
            'accordion',
            'progress-bar',
            'pricing-table',
            'testimonials',
            'faq',
            'blog-list',
            'chat-bubble',
        ];

        $useComponentRenderer = in_array($block['type'], $componentTypes);

        if ($useComponentRenderer) {
            return view('builder.partials.component-renderer', [
                'block' => $block,
                'website' => $website,
                'pageId' => $pageId,
            ])->render();
        }

        return view('builder.partials.block', [
            'block' => $block,
            'website' => $website,
            'pageId' => $pageId,
        ])->render();
    }
}
