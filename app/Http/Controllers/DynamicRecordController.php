<?php

namespace App\Http\Controllers;

use App\Domains\Publishing\Models\Website;
use Illuminate\Http\Request;

class DynamicRecordController extends Controller
{
    /**
     * List entries for a model via API
     * Route: GET /site/{website}/api/{modelSlug}
     */
    public function index(Request $request, $websiteId, $modelSlug)
    {
        $website = Website::findOrFail($websiteId);

        $model = $website->customModels()->where('slug', $modelSlug)->firstOrFail();

        // Optional filtering/pagination can be added later
        $entries = $model->entries()->latest()->simplePaginate(50);

        return response()->json([
            'model' => [
                'name' => $model->name,
                'slug' => $model->slug,
                'fields' => $model->fields,
            ],
            'data' => $entries->items(),
            'meta' => [
                'current_page' => $entries->currentPage(),
                'per_page' => $entries->perPage(),
                'has_more' => $entries->hasMorePages(),
            ],
        ]);
    }

    /**
     * Get single entry via API
     * Route: GET /site/{website}/api/{modelSlug}/{entryId}
     */
    public function show(Request $request, $websiteId, $modelSlug, $entryId)
    {
        $website = Website::findOrFail($websiteId);
        $model = $website->customModels()->where('slug', $modelSlug)->firstOrFail();

        $entry = $model->entries()->findOrFail($entryId);

        return response()->json([
            'data' => $entry->data,
            'created_at' => $entry->created_at,
            'updated_at' => $entry->updated_at,
        ]);
    }

    /**
     * Create entry via API
     * Route: POST /site/{website}/api/{modelSlug}
     */
    public function store(Request $request, $websiteId, $modelSlug)
    {
        $website = Website::findOrFail($websiteId);
        $model = $website->customModels()->where('slug', $modelSlug)->firstOrFail();

        // --- Dynamic Validation ---
        $rules = [];
        foreach ($model->fields ?? [] as $field) {
            $fieldName = $field['name'];
            $fieldRules = [];

            if (! empty($field['required'])) {
                $fieldRules[] = 'required';
            } else {
                $fieldRules[] = 'nullable';
            }

            if (! empty($field['rules'])) {
                $fieldRules[] = $field['rules'];
            }

            if ($field['type'] === 'number') {
                $fieldRules[] = 'numeric';
            }
            if ($field['type'] === 'date') {
                $fieldRules[] = 'date';
            }

            if (! empty($fieldRules)) {
                // For API, we expect json body, so nested validation works: 'key' => 'rule'
                // However, structure is typically flatten data or nested?
                // Assuming POST body IS the data: { "title": "Foo", ... }
                // So rules are just 'title' => ...
                $rules[$fieldName] = implode('|', $fieldRules);
            }
        }

        $data = $request->validate($rules);

        $entry = $model->entries()->create(['data' => $data]);

        return response()->json([
            'data' => $entry->data,
            'id' => $entry->id,
            'created_at' => $entry->created_at,
        ], 201);
    }
}
