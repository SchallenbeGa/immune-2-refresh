<?php

namespace App\Http\Controllers\Builder;

use App\Domains\Publishing\Models\Website;
use App\Domains\Publishing\Models\WebsitePage;
use App\Http\Controllers\Controller;
use App\Services\BuilderService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

/**
 * PageController
 *
 * Handles page management operations for the website builder.
 * Extracted from WebsiteBuilderController for better separation of concerns.
 */
class PageController extends Controller
{
    protected BuilderService $builderService;

    public function __construct(BuilderService $builderService)
    {
        $this->builderService = $builderService;
    }

    /**
     * Store a new page
     */
    public function store(Request $request, $websiteId)
    {
        $website = Website::findOrFail($websiteId);
        $this->authorizeUser($website);

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'slug' => 'nullable|string|max:255',
            'template' => 'nullable|string',
            'x' => 'nullable|integer',
            'y' => 'nullable|integer',
        ]);

        $page = new WebsitePage;
        $page->website_id = $website->id;
        $page->name = $validated['name'];
        $page->slug = $validated['slug'] ?? Str::slug($validated['name']);

        // Handle Template
        if (! empty($validated['template'])) {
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

        return view('builder.partials.page-list', ['website' => $website]);
    }

    /**
     * Update a page
     */
    public function update(Request $request, $websiteId, $pageId)
    {
        $website = Website::findOrFail($websiteId);
        $this->authorizeUser($website);

        $page = WebsitePage::where('website_id', $website->id)->findOrFail($pageId);

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'slug' => 'nullable|string|max:255',
            'seo_title' => 'nullable|string|max:255',
            'seo_description' => 'nullable|string|max:255',
        ]);

        $page->name = $validated['name'];
        $page->slug = $validated['slug'] ?? Str::slug($validated['name']);

        if ($request->has('seo_title')) {
            $page->seo_title = $validated['seo_title'];
        }
        if ($request->has('seo_description')) {
            $page->seo_description = $validated['seo_description'];
        }

        $page->save();

        return response()->json(['success' => true, 'page' => $page]);
    }

    /**
     * Update page position (Flow View)
     */
    public function updatePosition(Request $request, $websiteId, $pageId)
    {
        $website = Website::findOrFail($websiteId);
        $this->authorizeUser($website);

        $page = $website->pages()->findOrFail($pageId);

        $validated = $request->validate([
            'x' => 'required|integer',
            'y' => 'required|integer',
        ]);

        $page->update([
            'x_pos' => $validated['x'],
            'y_pos' => $validated['y'],
        ]);

        return response()->json(['success' => true]);
    }

    /**
     * Delete a page
     */
    public function destroy(Request $request, $websiteId, $pageId)
    {
        $website = Website::findOrFail($websiteId);
        $this->authorizeUser($website);

        $page = WebsitePage::where('website_id', $website->id)->findOrFail($pageId);
        $page->delete();

        return response()->json(['success' => true]);
    }

    /**
     * Set page as homepage
     */
    public function setHomepage(Request $request, $websiteId, $pageId)
    {
        $website = Website::findOrFail($websiteId);
        $this->authorizeUser($website);

        // Unset current homepage
        $website->pages()->update(['is_homepage' => false]);

        // Set new homepage
        $page = $website->pages()->findOrFail($pageId);
        $page->is_homepage = true;
        $page->save();

        return response()->json(['success' => true, 'page' => $page]);
    }

    /**
     * Duplicate a page
     */
    public function duplicate(Request $request, $websiteId, $pageId)
    {
        $website = Website::findOrFail($websiteId);
        $this->authorizeUser($website);

        $original = $website->pages()->findOrFail($pageId);

        $newPage = $original->replicate();
        $newPage->name = $original->name.' (Copy)';
        $newPage->slug = $original->slug.'-copy-'.Str::random(4);
        $newPage->is_homepage = false;

        // Offset position if Flow View
        if ($original->x_pos !== null) {
            $newPage->x_pos = $original->x_pos + 50;
            $newPage->y_pos = $original->y_pos + 50;
        }

        $newPage->save();

        // Regenerate block IDs to ensure uniqueness
        $this->builderService->ensureBlockIds($newPage);

        return response()->json(['success' => true, 'page' => $newPage]);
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

    /**
     * Get template content for a new page
     */
    protected function getTemplateContent(string $template): array
    {
        $id = fn () => uniqid();

        return match ($template) {
            'home' => $this->getHomeTemplate($id),
            'about' => $this->getAboutTemplate($id),
            'services' => $this->getServicesTemplate($id),
            'product' => $this->getProductTemplate($id),
            'contact' => $this->getContactTemplate($id),
            'blog' => $this->getBlogTemplate($id),
            default => [],
        };
    }

    protected function getHomeTemplate(callable $id): array
    {
        return [
            [
                'id' => $id(),
                'type' => 'container',
                'settings' => ['padding' => 'py-5', 'bg_color' => 'bg-light', 'text_align' => 'center'],
                'children' => [
                    ['id' => $id(), 'type' => 'heading', 'settings' => ['text' => 'Welcome to Our Brand', 'tag' => 'h1', 'class' => 'display-4 mb-3']],
                    ['id' => $id(), 'type' => 'paragraph', 'settings' => ['text' => 'We create digital experiences that matter.', 'class' => 'lead mb-4']],
                    ['id' => $id(), 'type' => 'button', 'settings' => ['text' => 'Get Started', 'url' => '#', 'style' => 'primary']],
                ],
            ],
            ['id' => $id(), 'type' => 'testimonials', 'settings' => []],
        ];
    }

    protected function getAboutTemplate(callable $id): array
    {
        return [
            ['id' => $id(), 'type' => 'heading', 'settings' => ['text' => 'About Us', 'tag' => 'h1', 'align' => 'center', 'class' => 'my-5']],
            [
                'id' => $id(),
                'type' => 'grid-2',
                'children' => [
                    ['id' => $id(), 'type' => 'image', 'settings' => ['src' => 'https://via.placeholder.com/600x400', 'alt' => 'Team']],
                    [
                        'id' => $id(),
                        'type' => 'container',
                        'settings' => ['padding' => 'p-4'],
                        'children' => [
                            ['id' => $id(), 'type' => 'heading', 'settings' => ['text' => 'Our Story', 'tag' => 'h3']],
                            ['id' => $id(), 'type' => 'paragraph', 'settings' => ['text' => 'Founded in 2024 with a simple mission.']],
                        ],
                    ],
                ],
            ],
        ];
    }

    protected function getServicesTemplate(callable $id): array
    {
        return [
            ['id' => $id(), 'type' => 'heading', 'settings' => ['text' => 'Our Services', 'tag' => 'h1', 'align' => 'center', 'class' => 'my-5']],
            ['id' => $id(), 'type' => 'pricing-table', 'settings' => []],
        ];
    }

    protected function getProductTemplate(callable $id): array
    {
        return [
            [
                'id' => $id(),
                'type' => 'grid-2',
                'children' => [
                    ['id' => $id(), 'type' => 'image', 'settings' => ['src' => 'https://via.placeholder.com/500x500', 'alt' => 'Product']],
                    [
                        'id' => $id(),
                        'type' => 'container',
                        'settings' => ['padding' => 'p-4'],
                        'children' => [
                            ['id' => $id(), 'type' => 'heading', 'settings' => ['text' => 'Premium Product', 'tag' => 'h1']],
                            ['id' => $id(), 'type' => 'heading', 'settings' => ['text' => '$99.00', 'tag' => 'h3']],
                            ['id' => $id(), 'type' => 'paragraph', 'settings' => ['text' => 'This is a fantastic product.']],
                            ['id' => $id(), 'type' => 'button', 'settings' => ['text' => 'Add to Cart', 'style' => 'primary']],
                        ],
                    ],
                ],
            ],
        ];
    }

    protected function getContactTemplate(callable $id): array
    {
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
                            ['id' => $id(), 'type' => 'paragraph', 'settings' => ['text' => 'Email: info@example.com']],
                        ],
                    ],
                    ['id' => $id(), 'type' => 'form', 'settings' => []],
                ],
            ],
        ];
    }

    protected function getBlogTemplate(callable $id): array
    {
        return [
            ['id' => $id(), 'type' => 'heading', 'settings' => ['text' => 'Latest News', 'tag' => 'h1', 'align' => 'center', 'class' => 'my-5']],
            ['id' => $id(), 'type' => 'blog-list', 'settings' => ['limit' => 6]],
        ];
    }
}
