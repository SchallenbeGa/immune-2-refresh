<?php

namespace App\Http\Controllers;

use App\Domains\Publishing\Models\Website;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

class SitesController extends Controller
{
    /**
     * Display all user's websites
     */
    public function index(Request $request)
    {
        $status = $request->query('status', 'active'); // 'active' or 'archived'
        $search = $request->query('search');
        $view = $request->query('view', 'grid'); // 'grid' or 'list'

        $query = Website::where('user_id', Auth::id())
            ->with(['pages', 'orders', 'payments'])
            ->withCount(['pages', 'orders', 'payments'])
            ->orderBy('updated_at', 'desc');

        if ($status === 'archived') {
            $query->whereNotNull('archived_at');
        } else {
            $query->whereNull('archived_at');
        }

        // Search filter
        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', '%'.$search.'%')
                    ->orWhere('slug', 'like', '%'.$search.'%')
                    ->orWhere('custom_domain', 'like', '%'.$search.'%');
            });
        }

        $websites = $query->get();

        // Calculate analytics for each website
        $websites->each(function ($website) {
            $website->total_revenue = $website->payments()->where('status', 'completed')->sum('amount') / 100; // cents to dollars
            $website->pending_orders = $website->orders()->where('status', 'pending')->count();
        });

        return view('sites.index', [
            'websites' => $websites,
            'page_title' => 'My Websites',
            'navbar_active' => 'sites',
            'current_status' => $status,
            'search' => $search,
            'view' => $view,
        ]);
    }

    /**
     * Show create website form
     */
    public function create()
    {
        return view('sites.create', [
            'page_title' => 'Create Website',
            'navbar_active' => 'sites',
        ]);
    }

    /**
     * Store a new website
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
        ]);

        $website = Website::create([
            'name' => $validated['name'],
            'slug' => Str::slug($validated['name']).'-'.Str::random(5),
            'user_id' => Auth::id(),
            'is_published' => false,
        ]);

        // Create a default homepage
        $website->pages()->create([
            'name' => 'Home',
            'slug' => 'home',
            'is_homepage' => true,
            'content' => [],
        ]);

        return redirect()->route('builder.edit', $website->id)
            ->with('success', 'Website created! Start building.');
    }

    /**
     * Duplicate a website
     */
    public function duplicate($id)
    {
        $original = Website::where('user_id', Auth::id())->findOrFail($id);

        // Create a copy
        $copy = $original->replicate();
        $copy->name = $original->name.' (Copy)';
        $copy->slug = $original->slug.'-copy-'.Str::random(5);
        $copy->is_published = false; // reset published status
        $copy->save();

        // Copy pages
        foreach ($original->pages as $page) {
            $newPage = $page->replicate();
            $newPage->website_id = $copy->id;
            $newPage->save();
        }

        // Copy data models
        foreach ($original->dataModels as $model) {
            $newModel = $model->replicate();
            $newModel->website_id = $copy->id;
            $newModel->save();

            // Copy fields
            foreach ($model->fields as $field) {
                $newField = $field->replicate();
                $newField->data_model_id = $newModel->id;
                $newField->save();
            }

            // Note: We don't copy records by default
        }

        return redirect()->route('sites.index')->with('success', 'Website duplicated successfully!');
    }

    /**
     * Delete a website
     */
    public function destroy($id)
    {
        $website = Website::where('user_id', Auth::id())->findOrFail($id);
        $website->delete();

        return redirect()->route('sites.index')->with('success', 'Website deleted successfully!');
    }

    /**
     * Edit a website - redirects to the website builder
     */
    public function edit(Website $website)
    {
        // Ensure the website belongs to the authenticated user
        if ($website->user_id !== Auth::id()) {
            abort(403, 'Unauthorized');
        }

        // Redirect to the dedicated website builder
        return redirect()->route('builder.edit', $website->id);
    }

    public function archive($id)
    {
        $website = Website::where('user_id', Auth::id())->findOrFail($id);
        $website->update(['archived_at' => now()]);

        return back()->with('success', 'Website archived successfully.');
    }

    public function restore($id)
    {
        $website = Website::where('user_id', Auth::id())->findOrFail($id);
        $website->update(['archived_at' => null]);

        return back()->with('success', 'Website restored successfully.');
    }

    public function settings($id)
    {
        $website = Website::where('user_id', Auth::id())->findOrFail($id);

        return view('sites.settings', compact('website') + ['navbar_active' => 'sites']);
    }

    public function updateSettings(Request $request, $id)
    {
        $website = Website::where('user_id', Auth::id())->findOrFail($id);

        $validated = $request->validate([
            'custom_domain' => 'nullable|string|unique:websites,custom_domain,'.$id,
        ]);

        $website->update($validated);

        return back()->with('success', 'Settings updated successfully.');
    }
}
