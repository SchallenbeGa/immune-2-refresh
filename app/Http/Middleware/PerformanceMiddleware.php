<?php

namespace App\Http\Middleware;

use App\Jobs\StorePerformanceMetrics;
use App\Services\PerformanceCollector;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\MethodNotAllowedHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Throwable;

class PerformanceMiddleware
{
    protected PerformanceCollector $collector;

    public function __construct(PerformanceCollector $collector)
    {
        $this->collector = $collector;
    }

    public function handle(Request $request, Closure $next)
    {
        // Skip performance tracking in testing environment
        if (app()->environment('testing')) {
            return $next($request);
        }

        $this->collector->start();

        try {
            $response = $next($request);
        } catch (Throwable $e) {
            $metrics = $this->collector->stop();

            $data = [
                'route' => $request->path(),
                'method' => $request->method(),
                'metrics' => $metrics,
                'timestamp' => now()->toDateTimeString(),
                'exception' => get_class($e),
                'message' => $e->getMessage(),
            ];

            StorePerformanceMetrics::dispatch($data);

            // Rethrow all exceptions — let Laravel's exception handler show proper error pages
            throw $e;
        }

        $metrics = $this->collector->stop();

        $data = [
            'route' => $request->path(),
            'method' => $request->method(),
            'metrics' => $metrics,
            'timestamp' => now()->toDateTimeString(),
        ];

        StorePerformanceMetrics::dispatch($data);

        return $response;
    }
}
