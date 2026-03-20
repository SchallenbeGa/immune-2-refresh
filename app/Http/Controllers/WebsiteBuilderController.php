<?php

namespace App\Http\Controllers;

use App\Domains\Publishing\Models\Website;
use App\Services\BuilderService;
use App\Services\LaravelExportService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class WebsiteBuilderController extends Controller
{
    /**
     * Show the builder interface
     */
    public function edit($id)
    {
        $website = Website::findOrFail($id);

        if ($website->user_id !== Auth::id()) {
            abort(403);
        }

        return view('builder.edit', [
            'website' => $website,
            'page_title' => 'Editor: ' . $website->name,
        ]);
    }

    /**
     * Show the Flow View
     */
    public function flow($id)
    {
        $website = Website::findOrFail($id);
        if ($website->user_id !== Auth::id()) {
            abort(403);
        }

        $pages = $website->pages()->get();

        return view('builder.flow', [
            'website' => $website,
            'pages' => $pages,
        ]);
    }

    /**
     * Update page position (Flow View)
     */
    public function updatePagePosition(Request $request, $id, $pageId)
    {
        $website = Website::findOrFail($id);
        if ($website->user_id !== Auth::id()) {
            abort(403);
        }

        $page = $website->pages()->findOrFail($pageId);

        $data = $request->validate([
            'x' => 'required|integer',
            'y' => 'required|integer',
        ]);

        $page->update([
            'x_pos' => $data['x'],
            'y_pos' => $data['y'],
        ]);

        return response()->json(['success' => true]);
    }

    /**
     * Return the canvas HTML (HTMX target)
     */
    public function canvas(Request $request, $id)
    {
        $website = Website::findOrFail($id);
        if ($website->user_id !== Auth::id()) {
            abort(403);
        }


        // Get active page
        $pageId = $request->input('page_id');
        $page = $pageId ? $website->pages()->find($pageId) : $website->pages()->where('is_homepage', true)->first();

        if (!$page) {
            // Fallback if no homepage
            $page = $website->pages()->first();
        }

        if ($page) {
            $this->builderService->ensureBlockIds($page);
        }

        return view('builder.canvas', [
            'website' => $website,
            'page' => $page,
            'blocks' => $page ? ($page->content ?? []) : [], // Reload content after save
        ]);
    }

    protected $builderService;

    protected $exportService;

    public function __construct(BuilderService $builderService, LaravelExportService $exportService)
    {
        $this->builderService = $builderService;
        $this->exportService = $exportService;
    }

    public function exportLaravel($website)
    {
        $websiteModel = Website::findOrFail($website);

        try {
            $zipPath = $this->exportService->export($websiteModel);

            return response()->download($zipPath, 'laravel-app-' . $websiteModel->slug . '.zip')->deleteFileAfterSend(true);
        } catch (\Exception $e) {
            \Log::error('Export failed: ' . $e->getMessage() . "\n" . $e->getTraceAsString());

            return back()->with('error', 'Export failed: ' . $e->getMessage());
        }
    }

    /**
     * Add a block to the page
     */
    public function addBlock(Request $request, $id)
    {
        $website = Website::findOrFail($id);
        if ($website->user_id !== Auth::id()) {
            abort(403);
        }

        // Validate inputs
        // Note: page_id might be "null" string from JS if strictly passed as such, handle that.
        $pageId = $request->input('page_id');
        if ($pageId === 'null') {
            $pageId = null;
        }

        $type = $request->input('type');
        $parentId = $request->input('parent_id');
        if ($parentId === 'null') {
            $parentId = null;
        }

        // Find page or default to homepage
        if ($pageId) {
            $page = $website->pages()->find($pageId);
        }

        // Fallback: search for homepage, or just first page
        if (empty($page)) {
            $page = $website->pages()->where('is_homepage', true)->first();
        }
        if (empty($page)) {
            $page = $website->pages()->firstOrFail();
        }

        // Use Service
        $this->captureState($page);

        $index = $request->input('index');

        $this->builderService->addBlock($page, [
            'type' => $type,
            'parent_id' => $parentId,
            'index' => $index !== null ? (int) $index : null,
        ]);

        return $this->canvas($request, $id);
    }

    // getDefaultSettings removed - moved to Service

    /**
     * Move block
     */
    public function moveBlock(Request $request, $id)
    {
        $website = Website::findOrFail($id);
        if ($website->user_id !== Auth::id()) {
            abort(403);
        }

        $pageId = $request->input('page_id');
        $page = $pageId ? $website->pages()->find($pageId) : $website->pages()->first();

        // Get inputs from SortableJS
        $blockId = $request->input('block_id'); // We need to ensure JS sends this
        $parentId = $request->input('parent_id') === 'null' ? null : $request->input('parent_id');
        $newIndex = (int) $request->input('new_index', 0);

        if ($blockId) {
            $this->captureState($page);
            $this->builderService->moveBlock($page, $blockId, $parentId, $newIndex);
        }

        return $this->canvas($request, $id);
    }

    /**
     * Delete block
     */
    public function deleteBlock(Request $request, $websiteId, $blockId)
    {
        \Illuminate\Support\Facades\Log::info("Delete Block Request: Website $websiteId, Block $blockId. User: " . Auth::id());

        $website = Website::findOrFail($websiteId);
        if ($website->user_id !== Auth::id()) {
            abort(403);
        }

        $pageId = $request->input('page_id');
        $page = $pageId ? $website->pages()->find($pageId) : $website->pages()->first();

        $this->captureState($page);
        $this->builderService->deleteBlock($page, $blockId);

        return $this->canvas($request, $websiteId);
    }

    /**
     * Get block settings form
     */
    public function blockSettings(Request $request, $websiteId, $blockId)
    {
        $website = Website::findOrFail($websiteId);
        if ($website->user_id !== Auth::id()) {
            abort(403);
        }

        $pageId = $request->query('page_id');
        $page = $pageId ? $website->pages()->find($pageId) : $website->pages()->first();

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
     * Update block settings
     */
    public function updateBlock(Request $request, $websiteId, $blockId)
    {
        $website = Website::findOrFail($websiteId);
        if ($website->user_id !== Auth::id()) {
            abort(403);
        }

        $pageId = $request->input('page_id') ?? $request->query('page_id');
        $page = $pageId ? $website->pages()->find($pageId) : $website->pages()->first();

        if (!$page) {
            return response('Page not found', 404);
        }

        $this->captureState($page); // Undo history

        $data = $request->only(['settings', 'html']);

        // Sanitize rich text settings to avoid double escaping or harmful tags
        if (isset($data['settings']) && is_array($data['settings'])) {
            foreach ($data['settings'] as $key => $value) {
                if (is_string($value) && ($key === 'text' || $key === 'content')) {
                    // Allow only basic formatting
                    $data['settings'][$key] = strip_tags($value, '<b><strong><i><em><u><a><br><span>');
                }
            }
        }

        $updated = $this->builderService->updateBlock($page, $blockId, $data);

        // Re-fetch page content to get the updated block
        $page->refresh();
        $block = $this->builderService->findBlock($page, $blockId);

        if (!$block) {
            \Log::error('Block not found after update', ['blockId' => $blockId, 'pageId' => $page->id]);

            return '<span id="save-indicator" hx-swap-oob="true" class="text-danger ml-2"><i class="bi bi-exclamation-circle"></i> Block not found</span>';
        }

        // Logic to determine renderer (Must match canvas.blade.php)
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
        ];
        $useComponentRenderer = in_array($block['type'], $componentTypes);

        if ($useComponentRenderer) {
            $blockHtml = view('builder.partials.component-renderer', [
                'block' => $block,
                'website' => $website,
                'pageId' => $page->id,
            ])->render();
        } else {
            $blockHtml = view('builder.partials.block', [
                'block' => $block,
                'website' => $website,
                'pageId' => $page->id,
            ])->render();
        }

        // Return success indicator + OOB swap for the block on canvas
        // Note: We use hx-swap-oob="true" for the indicator to ensure it updates even if main swap is none
        return '<span id="save-indicator" hx-swap-oob="true" class="text-success ml-2"><i class="bi bi-check-circle"></i></span>' .
            '<div id="block-' . $blockId . '" hx-swap-oob="outerHTML">' . $blockHtml . '</div>';
    }

    /**
     * Save builder changes
     */
    public function save(Request $request, $id)
    {
        $website = Website::findOrFail($id);
        if (!app()->isLocal() && $website->user_id && $website->user_id !== Auth::id()) {
            abort(403);
        }

        // Auto-save is handled by individual block updates
        // This endpoint just confirms the save operation

        // Check if AJAX/HTMX request
        if ($request->ajax() || $request->header('HX-Request')) {
            return '<span id="save-indicator" class="text-success"><i class="bi bi-check"></i></span>';
        }

        // Fallback for non-AJAX requests
        return response()->json(['success' => true, 'message' => 'Saved']);
    }

    /**
     * Publish the website
     */
    public function publish($id)
    {
        $website = Website::findOrFail($id);
        if ($website->user_id !== Auth::id()) {
            abort(403);
        }

        $website->is_published = true;
        $website->save();

        return response()->json(['success' => true]);
    }

    /**
     * Preview the website
     */
    public function preview($id)
    {
        $website = Website::findOrFail($id);
        if ($website->user_id !== Auth::id()) {
            abort(403);
        }

        return view('builder.preview', [
            'website' => $website,
        ]);
    }

    /**
     * Add a new page
     */
    public function storePage(Request $request, $id)
    {
        $website = Website::findOrFail($id);
        if ($website->user_id !== Auth::id()) {
            abort(403);
        }

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'slug' => 'nullable|string|max:255',
            'template' => 'nullable|string',
            'x' => 'nullable|integer',
            'y' => 'nullable|integer',
        ]);

        $page = new \App\Domains\Publishing\Models\WebsitePage;
        $page->website_id = $website->id;
        $page->name = $validated['name'];
        $page->slug = $validated['slug'] ?? \Illuminate\Support\Str::slug($validated['name']);

        // Handle Template
        if (!empty($validated['template'])) {
            $page->content = $this->getTemplateContent($validated['template']);
        } else {
            $page->content = [];
        }

        // Handle Position (Flow View)
        if (isset($validated['x']) && isset($validated['y'])) {
            $page->x_pos = $validated['x'];
            $page->y_pos = $validated['y'];
        }

        $page->save();

        if ($request->wantsJson()) {
            return response()->json(['success' => true, 'page' => $page]);
        }

        // Return the updated page list partial (for editor sidebar)
        return view('builder.partials.page-list', ['website' => $website]);
    }

    public function updatePage(Request $request, $websiteId, $pageId)
    {
        $website = Website::findOrFail($websiteId);
        if ($website->user_id !== Auth::id()) {
            abort(403);
        }

        $page = \App\Domains\Publishing\Models\WebsitePage::where('website_id', $website->id)->findOrFail($pageId);

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'slug' => 'nullable|string|max:255',
            'seo_title' => 'nullable|string|max:255',
            'seo_description' => 'nullable|string|max:255',
        ]);

        $page->name = $validated['name'];
        $page->slug = $validated['slug'] ?? \Illuminate\Support\Str::slug($validated['name']);

        if ($request->has('seo_title')) {
            $page->seo_title = $validated['seo_title'];
        }
        if ($request->has('seo_description')) {
            $page->seo_description = $validated['seo_description'];
        }

        $page->save();

        return response()->json(['success' => true, 'page' => $page]);
    }

    public function destroyPage(Request $request, $websiteId, $pageId)
    {
        $website = Website::findOrFail($websiteId);
        if ($website->user_id !== Auth::id()) {
            abort(403);
        }

        $page = \App\Domains\Publishing\Models\WebsitePage::where('website_id', $website->id)->findOrFail($pageId);
        $page->delete();

        if ($request->wantsJson()) {
            return response()->json(['success' => true]);
        }

        return response()->json(['success' => true]); // Default to JSON for Flow View
    }

    private function getTemplateContent($template)
    {
        $faker = \Faker\Factory::create();

        // Helper to generate IDs
        $id = fn() => uniqid();

        switch ($template) {
            case 'home':
                return [
                    [
                        'id' => $id(),
                        'type' => 'container',
                        'settings' => ['padding' => 'py-5', 'bg_color' => 'bg-light', 'text_align' => 'center'],
                        'children' => [
                            ['id' => $id(), 'type' => 'heading', 'settings' => ['text' => 'Welcome to Our Brand', 'tag' => 'h1', 'class' => 'display-4 mb-3']],
                            ['id' => $id(), 'type' => 'paragraph', 'settings' => ['text' => 'We create digital experiences that matter. Start building your future today.', 'class' => 'lead mb-4']],
                            ['id' => $id(), 'type' => 'button', 'settings' => ['text' => 'Get Started', 'url' => '#', 'style' => 'primary', 'size' => 'lg']],
                        ],
                    ],
                    [
                        'id' => $id(),
                        'type' => 'grid-2',
                        'children' => [ // Feature 1
                            [
                                'id' => $id(),
                                'type' => 'container',
                                'settings' => ['padding' => 'p-4'],
                                'children' => [
                                    ['id' => $id(), 'type' => 'heading', 'settings' => ['text' => 'Innovative Design', 'tag' => 'h3']],
                                    ['id' => $id(), 'type' => 'paragraph', 'settings' => ['text' => 'Our designs are crafted with precision and care to ensure the best user experience.']],
                                ],
                            ],
                            // Feature 2
                            [
                                'id' => $id(),
                                'type' => 'container',
                                'settings' => ['padding' => 'p-4'],
                                'children' => [
                                    ['id' => $id(), 'type' => 'heading', 'settings' => ['text' => 'Powerful Features', 'tag' => 'h3']],
                                    ['id' => $id(), 'type' => 'paragraph', 'settings' => ['text' => 'Packed with all the tools you need to succeed and grow your business.']],
                                ],
                            ],
                        ],
                    ],
                    ['id' => $id(), 'type' => 'testimonials', 'settings' => []],
                    [
                        'id' => $id(),
                        'type' => 'container',
                        'settings' => ['padding' => 'py-5', 'bg_color' => 'bg-primary text-white', 'text_align' => 'center'],
                        'children' => [
                            ['id' => $id(), 'type' => 'heading', 'settings' => ['text' => 'Ready to Launch?', 'tag' => 'h2']],
                            ['id' => $id(), 'type' => 'button', 'settings' => ['text' => 'Join Now', 'style' => 'light', 'class' => 'mt-3']],
                        ],
                    ],
                ];

            case 'about':
                return [
                    ['id' => $id(), 'type' => 'heading', 'settings' => ['text' => 'About Us', 'tag' => 'h1', 'align' => 'center', 'class' => 'my-5']],
                    [
                        'id' => $id(),
                        'type' => 'grid-2',
                        'children' => [
                            ['id' => $id(), 'type' => 'image', 'settings' => ['src' => 'https://via.placeholder.com/600x400?text=Our+Team', 'alt' => 'Team']],
                            [
                                'id' => $id(),
                                'type' => 'container',
                                'settings' => ['padding' => 'p-4'],
                                'children' => [
                                    ['id' => $id(), 'type' => 'heading', 'settings' => ['text' => 'Our Story', 'tag' => 'h3']],
                                    ['id' => $id(), 'type' => 'paragraph', 'settings' => ['text' => 'Founded in 2024, we started with a simple mission: to make web design accessible to everyone. We believe in the power of creativity and technology combined.']],
                                ],
                            ],
                        ],
                    ],
                    ['id' => $id(), 'type' => 'heading', 'settings' => ['text' => 'Our Team', 'tag' => 'h2', 'align' => 'center', 'class' => 'mt-5 mb-4']],
                    [
                        'id' => $id(),
                        'type' => 'grid',
                        'settings' => ['columns' => 3], // Generic grid if available, else 3 cols manually
                        'children' => [
                            ['id' => $id(), 'type' => 'card', 'settings' => ['title' => 'Jane Doe', 'subtitle' => 'CEO', 'content' => 'Visionary leader with 10+ years exp.']],
                            ['id' => $id(), 'type' => 'card', 'settings' => ['title' => 'John Smith', 'subtitle' => 'CTO', 'content' => 'Tech wizard and code guru.']],
                            ['id' => $id(), 'type' => 'card', 'settings' => ['title' => 'Alice Johnson', 'subtitle' => 'Design', 'content' => 'Creative soul behind our look.']],
                        ],
                    ],
                ];

            case 'services':
                return [
                    ['id' => $id(), 'type' => 'heading', 'settings' => ['text' => 'Our Services', 'tag' => 'h1', 'align' => 'center', 'class' => 'my-5']],
                    [
                        'id' => $id(),
                        'type' => 'grid',
                        'children' => [
                            ['id' => $id(), 'type' => 'card', 'settings' => ['title' => 'Consulting', 'content' => 'Expert advice to guide your strategy.']],
                            ['id' => $id(), 'type' => 'card', 'settings' => ['title' => 'Development', 'content' => 'High quality code for your apps.']],
                            ['id' => $id(), 'type' => 'card', 'settings' => ['title' => 'Marketing', 'content' => 'Reach your audience effectively.']],
                        ],
                    ],
                    ['id' => $id(), 'type' => 'pricing-table', 'settings' => []],
                ];

            case 'product':
                return [
                    [
                        'id' => $id(),
                        'type' => 'grid-2',
                        'children' => [
                            ['id' => $id(), 'type' => 'image', 'settings' => ['src' => 'https://via.placeholder.com/500x500?text=Product', 'alt' => 'Product Image']],
                            [
                                'id' => $id(),
                                'type' => 'container',
                                'settings' => ['padding' => 'p-4'],
                                'children' => [
                                    ['id' => $id(), 'type' => 'heading', 'settings' => ['text' => 'Premium Product', 'tag' => 'h1']],
                                    ['id' => $id(), 'type' => 'heading', 'settings' => ['text' => '$99.00', 'tag' => 'h3', 'class' => 'text-primary']],
                                    ['id' => $id(), 'type' => 'paragraph', 'settings' => ['text' => 'This is a fantastic product that will solve all your problems. It is made with high quality materials and designed to last.']],
                                    ['id' => $id(), 'type' => 'button', 'settings' => ['text' => 'Add to Cart', 'style' => 'primary', 'width' => 'w-100']],
                                ],
                            ],
                        ],
                    ],
                    ['id' => $id(), 'type' => 'heading', 'settings' => ['text' => 'Related Products', 'tag' => 'h3', 'class' => 'mt-5 mb-3']],
                    [
                        'id' => $id(),
                        'type' => 'grid',
                        'children' => [
                            ['id' => $id(), 'type' => 'card', 'settings' => ['title' => 'Product A', 'content' => '$49.00']],
                            ['id' => $id(), 'type' => 'card', 'settings' => ['title' => 'Product B', 'content' => '$59.00']],
                            ['id' => $id(), 'type' => 'card', 'settings' => ['title' => 'Product C', 'content' => '$69.00']],
                        ],
                    ],
                ];

            case 'contact':
                return [
                    ['id' => $id(), 'type' => 'heading', 'settings' => ['text' => 'Contact Us', 'tag' => 'h1', 'align' => 'center', 'class' => 'my-5']],
                    [
                        'id' => $id(),
                        'type' => 'grid-2',
                        'children' => [
                            [
                                'id' => $id(),
                                'type' => 'container',
                                'children' => [
                                    ['id' => $id(), 'type' => 'heading', 'settings' => ['text' => 'Get in Touch', 'tag' => 'h3']],
                                    ['id' => $id(), 'type' => 'paragraph', 'settings' => ['text' => '123 Main St, New York, NY 10001']],
                                    ['id' => $id(), 'type' => 'paragraph', 'settings' => ['text' => 'Email: info@example.com']],
                                    ['id' => $id(), 'type' => 'paragraph', 'settings' => ['text' => 'Phone: (555) 123-4567']],
                                ],
                            ],
                            [
                                'id' => $id(),
                                'type' => 'container',
                                'settings' => ['bg_color' => 'bg-light p-4 rounded'],
                                'children' => [
                                    ['id' => $id(), 'type' => 'heading', 'settings' => ['text' => 'Send us a Message', 'tag' => 'h4']],
                                    ['id' => $id(), 'type' => 'text', 'settings' => ['text' => '[Form Placeholder]']],
                                ],
                            ],
                        ],
                    ],
                ];

            case 'blog':
                return [
                    ['id' => $id(), 'type' => 'heading', 'settings' => ['text' => 'Latest News', 'tag' => 'h1', 'align' => 'center', 'class' => 'my-5']],
                    [
                        'id' => $id(),
                        'type' => 'grid-2',
                        'children' => [
                            ['id' => $id(), 'type' => 'card', 'settings' => ['title' => 'The Future of Web', 'content' => 'Read about the latest trends...', 'image' => 'https://via.placeholder.com/300x200']],
                            ['id' => $id(), 'type' => 'card', 'settings' => ['title' => 'Design Tips', 'content' => 'How to make your site pop...', 'image' => 'https://via.placeholder.com/300x200']],
                        ],
                    ],
                ];

            default:
                // Default / Blank
                return [];
        }
    }

    /**
     * History / Undo / Redo
     */
    protected function captureState($page)
    {
        $history = session('builder_history_' . $page->id, []);
        // Push current state
        $history[] = $page->content;

        // Limit history size (e.g. 20 steps)
        if (count($history) > 20) {
            array_shift($history);
        }

        session(['builder_history_' . $page->id => $history]);

        // Clear redo stack on new action
        session()->forget('builder_redo_' . $page->id);
    }

    public function undo(Request $request, $id)
    {
        $website = Website::findOrFail($id);
        $pageId = $request->input('page_id');
        $page = $pageId ? $website->pages()->find($pageId) : $website->pages()->first();
        if (!$page) {
            return;
        }

        $history = session('builder_history_' . $page->id, []);

        if (empty($history)) {
            return $this->canvas($request, $id);
        }

        // Pop last state
        $previousState = array_pop($history);

        // Push current state to Redo
        $redo = session('builder_redo_' . $page->id, []);
        $redo[] = $page->content;
        session(['builder_redo_' . $page->id => $redo]);

        // Restore
        $page->content = $previousState;
        $page->save();

        session(['builder_history_' . $page->id => $history]);

        return $this->canvas($request, $id);
    }

    public function redo(Request $request, $id)
    {
        $website = Website::findOrFail($id);
        $pageId = $request->input('page_id');
        $page = $pageId ? $website->pages()->find($pageId) : $website->pages()->first();
        if (!$page) {
            return;
        }

        $redo = session('builder_redo_' . $page->id, []);

        if (empty($redo)) {
            return $this->canvas($request, $id);
        }

        // Pop from redo
        $nextState = array_pop($redo);

        // Push current to history
        $history = session('builder_history_' . $page->id, []);
        $history[] = $page->content;
        session(['builder_history_' . $page->id => $history]);

        // Restore
        $page->content = $nextState;
        $page->save();

        session(['builder_redo_' . $page->id => $redo]);

        return $this->canvas($request, $id);
    }
}
