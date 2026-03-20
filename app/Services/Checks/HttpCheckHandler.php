<?php

namespace App\Services\Checks;

use App\Domains\Platform\Models\Check;
use App\Services\Checks\Contracts\CheckHandler;
use Illuminate\Support\Facades\Http;

class HttpCheckHandler implements CheckHandler
{
    public function handle(Check $check): array
    {
        $cfg = $check->config ?? [];
        $url = $cfg['url'] ?? null;
        if (! $url) {
            return [
                'success' => false,
                'message' => 'No URL configured',
                'response_time' => null,
                'meta' => null,
            ];
        }

        $method = strtoupper($cfg['method'] ?? 'GET');
        $timeout = $cfg['timeout'] ?? 10;
        $expectedStatus = $cfg['expected_status'] ?? null;
        $contains = $cfg['contains'] ?? null;
        $verify = $cfg['verify_ssl'] ?? true;
        $headers = $cfg['headers'] ?? [];
        $cookies = $cfg['cookies'] ?? [];
        $body = $cfg['body'] ?? null;

        $start = microtime(true);

        try {
            $client = Http::withHeaders($headers)->withOptions(['verify' => $verify])->timeout($timeout);

            if (! empty($cookies)) {
                $cookiePairs = [];
                foreach ($cookies as $k => $v) {
                    $cookiePairs[] = rawurlencode($k).'='.rawurlencode($v);
                }
                $client = $client->withHeaders(['Cookie' => implode('; ', $cookiePairs)]);
            }

            $response = match ($method) {
                'POST' => $client->post($url, $body),
                'PUT' => $client->put($url, $body),
                'PATCH' => $client->patch($url, $body),
                'DELETE' => $client->delete($url, $body),
                default => $client->get($url),
            };

            $responseTime = round((microtime(true) - $start) * 1000, 2); // ms
            $status = $response->status();
            $bodyContent = $response->body();

            // Determine success
            $isSuccess = true;
            if ($expectedStatus !== null && $status != $expectedStatus) {
                $isSuccess = false;
            }
            if ($contains !== null && ! str_contains($bodyContent, $contains)) {
                $isSuccess = false;
            }

            return [
                'success' => $isSuccess,
                'message' => $bodyContent,
                'response_time' => $responseTime,
                'status' => $status,
                'meta' => [
                    'headers' => $response->headers(),
                    'url' => $url,
                    'method' => $method,
                ],
            ];

        } catch (\Exception $e) {
            return [
                'success' => false,
                'message' => $e->getMessage(),
                'response_time' => round((microtime(true) - $start) * 1000, 2),
                'meta' => null,
            ];
        }
    }
}
