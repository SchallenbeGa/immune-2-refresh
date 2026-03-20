<?php

namespace App\Http\Controllers;

use App\Domains\Publishing\Models\Website;
use App\Domains\Publishing\Models\WebsitePage;

class PublicWebsiteController extends Controller
{
    /**
     * Show the website home page
     */
    public function index($id)
    {
        $website = Website::findOrFail($id);

        // Find homepage or fallback to first published page
        $page = $website->pages()
            ->where('is_published', true)
            ->where(function ($query) {
                $query->where('is_homepage', true)
                    ->orWhere('position', 0); // Try position 0 or just order by position
            })
            ->orderBy('is_homepage', 'desc') // Homepage priority
            ->orderBy('position', 'asc')
            ->first();

        if (! $page) {
            // Fallback to literally any published page
            $page = $website->pages()
                ->where('is_published', true)
                ->orderBy('position', 'asc')
                ->first();
        }

        if (! $page) {
            return response()->view('websites.empty', compact('website'), 404);
        }

        return $this->renderPage($website, $page);
    }

    /**
     * Show a specific page (supports dynamic routing)
     */
    public function show($id, $slug)
    {
        $website = Website::findOrFail($id);

        // 1. Try exact match
        $page = $website->pages()
            ->where('slug', $slug)
            ->where('is_published', true)
            ->first();

        // 2. Try Dynamic Match (e.g. /product/123 -> matches page 'product' and passes '123' as ID)
        $dynamicData = null;
        if (! $page) {
            // Split slug? e.g. "product/my-item"
            // We look for the longest matching page slug prefix
            // This is a naive router implementation
            $parts = explode('/', $slug);
            while (count($parts) > 0) {
                $subSlug = implode('/', $parts);
                $candidate = $website->pages()->where('slug', $subSlug)->where('is_published', true)->first();
                if ($candidate) {
                    // Found a parent page!
                    $page = $candidate;
                    // The rest involves the dynamic parameters
                    // e.g. slug="product/123", subSlug="product", dynamic="123"
                    $remainder = substr($slug, strlen($subSlug) + 1);
                    $dynamicData = ['param' => $remainder];

                    // Here we could resolve against a DataModel if the page is bound to one
                    // For now, we pass the parameter to the view
                    break;
                }
                array_pop($parts);
            }
        }

        if (! $page) {
            abort(404);
        }

        return $this->renderPage($website, $page, $dynamicData);
    }

    /**
     * Render the page view
     */
    private function renderPage(Website $website, WebsitePage $page, $dynamicData = null)
    {
        // Get navigation items (published pages)
        $navPages = $website->pages()
            ->where('is_published', true)
            ->orderBy('position')
            ->get(['name', 'slug', 'is_homepage']);

        return view('websites.show', compact('website', 'page', 'navPages', 'dynamicData'));
    }
}
