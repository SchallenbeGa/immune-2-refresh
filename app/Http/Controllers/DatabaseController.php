<?php

namespace App\Http\Controllers;

use App\Domains\Platform\Models\CustomModel;
use App\Domains\Publishing\Models\Website;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

class DatabaseController extends Controller
{
    /**
     * List all models for the website
     */
    public function index(Website $website)
    {
        // Check ownership (relax for local like builder)
        if ($website->user_id && $website->user_id !== Auth::id()) {
            abort(403);
        }

        $models = $website->customModels()->latest()->get();

        return view('builder.database.index', compact('website', 'models'));
    }

    /**
     * Store a new custom model
     */
    public function store(Request $request, Website $website)
    {
        if ($website->user_id && $website->user_id !== Auth::id()) {
            abort(403);
        }

        $request->validate([
            'name' => 'required|string|max:255',
        ]);

        $slug = Str::slug($request->name);

        // Ensure unique slug
        $count = 1;
        $originalSlug = $slug;
        while ($website->customModels()->where('slug', $slug)->exists()) {
            $slug = $originalSlug . '-' . $count++;
        }

        $website->customModels()->create([
            'name' => $request->name,
            'slug' => $slug,
            'fields' => [], // Start empty
        ]);

        return redirect()->route('builder.database.index', $website);
    }

    /**
     * Show model schema editor
     */
    public function edit(Website $website, CustomModel $model)
    {
        if ($website->user_id && $website->user_id !== Auth::id()) {
            abort(403);
        }

        return view('builder.database.schema', compact('website', 'model'));
    }

    /**
     * Update model schema (fields)
     */
    public function update(Request $request, Website $website, CustomModel $model)
    {
        if ($website->user_id && $website->user_id !== Auth::id()) {
            abort(403);
        }

        $data = $request->validate([
            'fields' => 'required|array', // [{name, type, label}]
        ]);

        $model->update(['fields' => $data['fields']]);

        // HTMX response handy? Or redirect
        return redirect()->route('builder.database.edit', ['website' => $website, 'model' => $model]);
    }

    /**
     * List entries for a model
     */
    public function entries(Website $website, CustomModel $model)
    {
        if ($website->user_id && $website->user_id !== Auth::id()) {
            abort(403);
        }

        $entries = $model->entries()->latest()->paginate(20);

        return view('builder.database.entries', compact('website', 'model', 'entries'));
    }

    /**
     * Store/Update entry
     */
    public function storeEntry(Request $request, Website $website, CustomModel $model)
    {
        if ($website->user_id && $website->user_id !== Auth::id()) {
            abort(403);
        }

        // --- Dynamic Validation ---
        $rules = [];
        foreach ($model->fields ?? [] as $field) {
            $fieldName = $field['name'];
            $fieldRules = [];

            if (!empty($field['required'])) {
                $fieldRules[] = 'required';
            } else {
                $fieldRules[] = 'nullable';
            }

            if (!empty($field['rules'])) {
                // simple splitting by | might be needed if not fully supported by array merge
                // but Laravel validator handles string rules: 'required|min:5'
                // We'll append it.
                $fieldRules[] = $field['rules'];
            }

            // Type based basic validation (optional, can be expanded)
            if ($field['type'] === 'number') {
                $fieldRules[] = 'numeric';
            }
            if ($field['type'] === 'date') {
                $fieldRules[] = 'date';
            }

            if (!empty($fieldRules)) {
                $rules['data.' . $fieldName] = implode('|', $fieldRules);
            }
        }

        $validatedData = $request->validate($rules);
        $data = $request->input('data', []);

        // Allow updating existing via ID if provided, else create
        $entryId = $request->input('entry_id');

        if ($entryId) {
            $entry = $model->entries()->find($entryId);
            if ($entry) {
                $entry->update(['data' => $data]);
            }
        } else {
            $model->entries()->create(['data' => $data]);
        }

        return redirect()->route('builder.database.entries', ['website' => $website, 'model' => $model]);
    }

    /**
     * Show create entry form
     */
    public function createEntry(Website $website, CustomModel $model)
    {
        if ($website->user_id && $website->user_id !== Auth::id()) {
            abort(403);
        }

        return view('builder.database.entry-form', compact('website', 'model'));
    }

    /**
     * Show edit entry form
     */
    public function editEntry(Website $website, CustomModel $model, $entryId)
    {
        if ($website->user_id && $website->user_id !== Auth::id()) {
            abort(403);
        }

        $entry = $model->entries()->findOrFail($entryId);

        return view('builder.database.entry-form', compact('website', 'model', 'entry'));
    }
}
