<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class DatabaseActionController extends Controller
{
    /**
     * Whitelist of allowed tables and their corresponding models.
     * Add new tables here as needed.
     */
    protected $allowedTables = [
        'articles' => \App\Domains\Publishing\Models\Article::class,
        'article_translations' => \App\Domains\Publishing\Models\ArticleTranslation::class,
        'users' => \App\Domains\Identity\Models\User::class,
        'websites' => \App\Domains\Publishing\Models\Website::class,
        'workflows' => \App\Domains\Intelligence\Models\Workflow::class,
        'site_settings' => \App\Domains\Publishing\Models\SiteSetting::class,
    ];

    /**
     * Execute a database action (CRUD) on a whitelisted table.
     *
     * @param  string  $table
     * @param  string  $operation  (create, read, update, delete)
     * @return \Illuminate\Http\JsonResponse
     */
    public function execute(Request $request, $table, $operation)
    {
        // Allow internal service calls with token
        $internalToken = $request->header('X-Internal-Token');
        $expectedToken = config('services.internal_token', env('INTERNAL_SERVICE_TOKEN', 'secret123'));
        
        $isAuthenticated = auth()->check() || ($internalToken && $internalToken === $expectedToken);
        
        if (!$isAuthenticated) {
            abort(401, 'Unauthorized');
        }

        // Require Admin Role for user-initiated requests (not internal)
        if (auth()->check() && auth()->user()->role < 3) {
            abort(403, 'Unauthorized: Admin access required.');
        }

        // Validate table is whitelisted
        if (!isset($this->allowedTables[$table])) {
            return response()->json([
                'success' => false,
                'error' => 'Invalid table: ' . $table,
                'allowed_tables' => array_keys($this->allowedTables),
            ], 400);
        }

        $model = $this->allowedTables[$table];
        $where = $request->input('where', []);
        $fields = $request->input('fields', []);

        try {
            switch ($operation) {
                case 'create':
                    return $this->handleCreate($model, $fields);

                case 'read':
                    return $this->handleRead($model, $where, $request);

                case 'update':
                    return $this->handleUpdate($model, $where, $fields);

                case 'upsert':
                    return $this->handleUpsert($model, $where, $fields);

                case 'delete':
                    return $this->handleDelete($model, $where);

                default:
                    return response()->json([
                        'success' => false,
                        'error' => 'Invalid operation: ' . $operation,
                        'allowed_operations' => ['create', 'read', 'update', 'delete'],
                    ], 400);
            }
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Create a new record.
     */
    protected function handleCreate($model, $fields)
    {
        $record = $model::create($fields);

        return response()->json([
            'success' => true,
            'operation' => 'create',
            'id' => $record->id,
            'data' => $record,
        ]);
    }

    /**
     * Read records with optional filtering.
     */
    protected function handleRead($model, $where, $request)
    {
        $query = $model::query();

        // Apply where conditions
        foreach ($where as $key => $value) {
            if (is_array($value)) {
                // Support for operators: {"field": {"operator": ">", "value": 10}}
                $operator = $value['operator'] ?? '=';
                $val = $value['value'] ?? null;
                $query->where($key, $operator, $val);
            } else {
                $query->where($key, $value);
            }
        }

        // Optional: limit results
        $limit = $request->input('limit', 100);
        $query->limit($limit);

        // Optional: order by
        if ($request->has('order_by')) {
            $orderDir = $request->input('order_dir', 'asc');
            $query->orderBy($request->input('order_by'), $orderDir);
        }

        $records = $query->get();

        return response()->json([
            'success' => true,
            'operation' => 'read',
            'count' => $records->count(),
            'data' => $records,
        ]);
    }

    /**
     * Update records matching conditions.
     */
    protected function handleUpdate($model, $where, $fields)
    {
        if (empty($where)) {
            return response()->json([
                'success' => false,
                'error' => 'Update requires at least one where condition for safety',
            ], 400);
        }

        $query = $model::query();

        foreach ($where as $key => $value) {
            $query->where($key, $value);
        }

        // To trigger model events (saving, updated), we need to fetch the models
        $records = $query->get();
        foreach ($records as $record) {
            $record->update($fields);
        }

        return response()->json([
            'success' => true,
            'operation' => 'update',
            'affected' => $records->count(),
        ]);
    }

    /**
     * Update or create a record.
     */
    protected function handleUpsert($model, $where, $fields)
    {
        if (empty($where)) {
            return response()->json([
                'success' => false,
                'error' => 'Upsert requires at least one where condition (unique keys)',
            ], 400);
        }

        $record = $model::updateOrCreate($where, $fields);

        return response()->json([
            'success' => true,
            'operation' => 'upsert',
            'id' => $record->id,
            'data' => $record,
        ]);
    }

    /**
     * Delete records matching conditions.
     */
    protected function handleDelete($model, $where)
    {
        if (empty($where)) {
            return response()->json([
                'success' => false,
                'error' => 'Delete requires at least one where condition for safety',
            ], 400);
        }

        $query = $model::query();

        foreach ($where as $key => $value) {
            $query->where($key, $value);
        }

        $affected = $query->delete();

        return response()->json([
            'success' => true,
            'operation' => 'delete',
            'affected' => $affected,
        ]);
    }

    /**
     * Get list of available tables (for UI dropdown).
     */
    public function tables()
    {
        return response()->json([
            'success' => true,
            'tables' => array_keys($this->allowedTables),
        ]);
    }
}
