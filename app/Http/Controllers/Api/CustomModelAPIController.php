<?php

namespace App\Http\Controllers\Api;

use App\Domains\Platform\Models\CustomModel;
use App\Http\Controllers\Controller;
use App\Services\FormBuilderService;
use Illuminate\Http\Request;

class CustomModelAPIController extends Controller
{
    protected $formBuilder;

    public function __construct(FormBuilderService $formBuilder)
    {
        $this->formBuilder = $formBuilder;
    }

    /**
     * Get all entries for a model
     *
     * @param string $slug
     * @return \Illuminate\Http\JsonResponse
     */
    public function index($slug)
    {
        $model = CustomModel::where('slug', $slug)->firstOrFail();

        // Ownership check
        if ($model->website->user_id !== auth()->id()) {
            abort(403);
        }

        $entries = $model->entries()
            ->orderBy('created_at', 'desc')
            ->get()
            ->map(function ($entry) {
                return [
                    'id' => $entry->id,
                    'data' => $entry->data,
                    'created_at' => $entry->created_at,
                    'updated_at' => $entry->updated_at,
                ];
            });

        return response()->json([
            'model' => [
                'name' => $model->name,
                'slug' => $model->slug,
                'fields' => $model->fields,
            ],
            'entries' => $entries,
        ]);
    }

    /**
     * Get a single entry
     */
    public function show($slug, $id)
    {
        $model = CustomModel::where('slug', $slug)->firstOrFail();

        if ($model->website->user_id !== auth()->id()) {
            abort(403);
        }

        $entry = $model->entries()->findOrFail($id);

        return response()->json([
            'id' => $entry->id,
            'data' => $entry->data,
            'created_at' => $entry->created_at,
            'updated_at' => $entry->updated_at,
        ]);
    }

    /**
     * Create a new entry
     */
    public function store(Request $request, $slug)
    {
        $model = CustomModel::where('slug', $slug)->firstOrFail();

        if ($model->website->user_id !== auth()->id()) {
            abort(403);
        }

        // Validate using form builder service
        $rules = $this->formBuilder->validateData($model, $request->all());
        $validated = $request->validate($rules);

        $entry = $model->entries()->create([
            'data' => $validated['data'] ?? [],
        ]);

        return response()->json([
            'message' => 'Entry created successfully',
            'entry' => [
                'id' => $entry->id,
                'data' => $entry->data,
                'created_at' => $entry->created_at,
            ],
        ], 201);
    }

    /**
     * Update an entry
     */
    public function update(Request $request, $slug, $id)
    {
        $model = CustomModel::where('slug', $slug)->firstOrFail();

        if ($model->website->user_id !== auth()->id()) {
            abort(403);
        }

        $entry = $model->entries()->findOrFail($id);

        // Validate using form builder service
        $rules = $this->formBuilder->validateData($model, $request->all());
        $validated = $request->validate($rules);

        $entry->update([
            'data' => array_merge($entry->data ?? [], $validated['data'] ?? []),
        ]);

        return response()->json([
            'message' => 'Entry updated successfully',
            'entry' => [
                'id' => $entry->id,
                'data' => $entry->data,
                'updated_at' => $entry->updated_at,
            ],
        ]);
    }

    /**
     * Delete an entry
     */
    public function destroy($slug, $id)
    {
        $model = CustomModel::where('slug', $slug)->firstOrFail();

        if ($model->website->user_id !== auth()->id()) {
            abort(403);
        }

        $entry = $model->entries()->findOrFail($id);

        $entry->delete();

        return response()->json([
            'message' => 'Entry deleted successfully',
        ]);
    }

    /**
     * Get schema for a model
     */
    public function schema($slug)
    {
        $model = CustomModel::where('slug', $slug)->firstOrFail();

        if ($model->website->user_id !== auth()->id()) {
            abort(403);
        }

        return response()->json([
            'name' => $model->name,
            'slug' => $model->slug,
            'description' => $model->description,
            'fields' => $model->fields,
            'relationships' => $model->relationships,
        ]);
    }
}
