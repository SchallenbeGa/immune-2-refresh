<?php

namespace App\Services\Checks;

use App\Domains\Platform\Models\Check;
use App\Services\Checks\Contracts\CheckHandler;
use Illuminate\Support\Facades\DB;

class DatabaseCheckHandler implements CheckHandler
{
    public function handle(Check $check): array
    {
        $cfg = $check->config ?? [];
        \Log::debug('DatabaseCheckHandler connection config', ['connection' => $cfg['connection'] ?? null]);

        $connection = $cfg['connection'] ?? config('database.default');
        $query = $cfg['query'] ?? 'SELECT 1';
        $expected = $cfg['expected_result'] ?? null; // e.g. ['min_rows' => 1']

        // If connection config is an array, create a temporary DB connection
        if (is_array($connection)) {
            $connectionName = 'dynamic_'.md5(json_encode($connection));

            // Register the temporary connection
            config([
                "database.connections.$connectionName" => [
                    'driver' => $connection['type'] ?? 'mysql',
                    'host' => $connection['host'] ?? '127.0.0.1',
                    'port' => $connection['port'] ?? 3306,
                    'database' => $connection['database'] ?? '',
                    'username' => $connection['username'] ?? '',
                    'password' => $connection['password'] ?? '',
                    'charset' => 'utf8mb4',
                    'collation' => 'utf8mb4_unicode_ci',
                    'prefix' => '',
                    'prefix_indexes' => true,
                    'strict' => false,
                    'engine' => null,
                ],
            ]);

            \Log::info('Temporary database connection created', ['connection_name' => $connectionName]);
            $connection = $connectionName;
        }

        $start = microtime(true);

        try {
            $rows = DB::connection($connection)->select($query);
            $responseTime = round(microtime(true) - $start, 3);

            $meta = ['rows' => count($rows)];
            $success = true;

            if ($expected && isset($expected['min_rows']) && count($rows) < (int) $expected['min_rows']) {
                $success = false;
            }

            return [
                'success' => $success,
                'message' => 'Query executed',
                'response_time' => $responseTime,
                'meta' => $meta,
            ];

        } catch (\Exception $e) {
            $responseTime = round(microtime(true) - $start, 3);

            \Log::error('Database check failed', [
                'error' => $e->getMessage(),
                'connection' => $connection,
            ]);

            return [
                'success' => false,
                'message' => $e->getMessage(),
                'response_time' => $responseTime,
                'meta' => null,
            ];
        }
    }
}
