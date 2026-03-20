<?php

namespace App\Http\Controllers;

use App\Domains\Publishing\Models\Website;
use App\Domains\Publishing\Models\WebsiteVersion;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class WebsiteVersionController extends Controller
{
    /**
     * List versions for a website
     */
    public function index(Website $website)
    {
        if ($website->user_id !== Auth::id()) {
            abort(403);
        }

        return response()->json([
            'versions' => $website->versions()->latest()->take(20)->get(['id', 'name', 'created_at']),
        ]);
    }

    /**
     * Create a new version (snapshot)
     */
    public function store(Request $request, Website $website)
    {
        if ($website->user_id !== Auth::id()) {
            abort(403);
        }

        $validated = $request->validate([
            'name' => 'required|string|max:255',
        ]);

        // Capture current state
        $website->load('pages');

        $pagesData = $website->pages->mapWithKeys(function ($page) {
            return [
                $page->id => [
                    'name' => $page->name,
                    'slug' => $page->slug,
                    'content' => $page->content,
                    'is_homepage' => $page->is_homepage,
                ],
            ];
        });

        $version = $website->versions()->create([
            'user_id' => Auth::id(),
            'name' => $validated['name'],
            'pages_data' => $pagesData,
            'styles' => $website->settings['styles'] ?? null,
        ]);

        return response()->json([
            'success' => true,
            'version' => $version,
            'message' => 'Version saved successfully',
        ]);
    }

    /**
     * Restore a version
     */
    public function restore(Website $website, WebsiteVersion $version)
    {
        if ($website->user_id !== Auth::id() || $version->website_id !== $website->id) {
            abort(403);
        }

        try {
            // Restore Pages
            $pagesData = $version->pages_data;

            foreach ($pagesData as $pageId => $data) {
                $page = $website->pages()->find($pageId);
                if ($page) {
                    $page->update([
                        'name' => $data['name'],
                        'content' => $data['content'] ?? [],
                        'is_homepage' => $data['is_homepage'] ?? false,
                    ]);
                } else {
                    // Start: Handle restoring deleted pages?
                    // For now, simpler to only update existing.
                    // Ideally we should recreate them but IDs would change unless we force them (not recommended in standard increment)
                    // Let's assume for this MVP we only update content of matching pages.
                }
            }

            // Restore Styles
            if ($version->styles) {
                $settings = $website->settings ?? [];
                $settings['styles'] = $version->styles;
                $website->update(['settings' => $settings]);
            }

            return response()->json([
                'success' => true,
                'message' => 'Version restored successfully. Reloading...',
            ]);

        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }
}
