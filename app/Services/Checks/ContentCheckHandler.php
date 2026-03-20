<?php

namespace App\Services\Checks;

use App\Domains\Platform\Models\Check;
use App\Services\Checks\Contracts\CheckHandler;
use Illuminate\Support\Facades\Http;

class ContentCheckHandler implements CheckHandler
{
    public function handle(Check $check): array
    {
        $cfg = $check->config ?? [];
        $url = $cfg['url'] ?? null;
        $selector = $cfg['selector'] ?? null; // not using DOM parser in core — simple contains or optional simple DOM
        $expectedText = $cfg['expected_text'] ?? null;
        $timeout = $cfg['timeout'] ?? 10;

        if (! $url || ! $selector && ! $expectedText) {
            return ['success' => false, 'message' => 'url + selector or expected_text required', 'response_time' => null, 'meta' => null];
        }

        $start = microtime(true);
        try {
            $response = Http::timeout($timeout)->get($url);
            $body = $response->body();
            $responseTime = round(microtime(true) - $start, 3);

            // Default: try simple contains on expected_text
            $found = true;
            $messageParts = [];

            if ($expectedText !== null) {
                $found = str_contains($body, $expectedText);
                $messageParts[] = $found ? 'text found' : 'text not found';
            }

            // If selector is provided and we have DOMDocument available, try a basic parse
            if ($selector && class_exists('DOMDocument')) {
                libxml_use_internal_errors(true);
                $doc = new \DOMDocument;
                $doc->loadHTML($body);
                $xpath = new \DOMXPath($doc);
                // treat selector as XPath if starts with //, otherwise do simple tag search
                if (str_starts_with($selector, '//')) {
                    $nodes = $xpath->query($selector);
                    $present = $nodes && $nodes->length > 0;
                    $messageParts[] = $present ? 'selector matched' : 'selector not matched';
                    $found = $found && $present;
                } else {
                    // naive: search tag name in HTML
                    $present = str_contains($body, '<'.$selector);
                    $messageParts[] = $present ? 'selector-like element found' : 'selector-like element not found';
                    $found = $found && $present;
                }
            }

            $meta = ['status_code' => $response->status()];

            return ['success' => (bool) $found, 'message' => implode('; ', $messageParts) ?: 'checked', 'response_time' => $responseTime, 'meta' => $meta];

        } catch (\Exception $e) {
            $responseTime = round(microtime(true) - $start, 3);

            return ['success' => false, 'message' => $e->getMessage(), 'response_time' => $responseTime, 'meta' => null];
        }
    }
}
