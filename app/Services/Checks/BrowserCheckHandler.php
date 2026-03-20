<?php

namespace App\Services\Checks;

use Exception;
use Spatie\Browsershot\Browsershot;

class BrowserCheckHandler
{
    public function handle($check)
    {
        $config = $check->config ?? [];
        $url = $config['url'] ?? null;

        if (! $url) {
            return [
                'success' => false,
                'message' => 'No URL provided',
                'meta' => [],
            ];
        }

        $start = microtime(true);

        try {
            $browsershot = Browsershot::url($url)
                ->timeout($config['timeout_seconds'] ?? 15)
                ->waitUntilNetworkIdle();
            // ⚡ Explicit Node & npm paths
            $browsershot->setNodeBinary('/opt/alt/alt-nodejs16/root/usr/bin/node');
            $browsershot->setNpmBinary('/opt/alt/alt-nodejs16/root/usr/bin/npm');

            if (! empty($config['headers']) && is_array($config['headers'])) {
                $browsershot->setExtraHttpHeaders($config['headers']);
            }

            if (! empty($config['wait_for_selector'])) {
                $browsershot->waitForSelector($config['wait_for_selector']);
            }

            $html = $browsershot->bodyHtml();
            $duration = round((microtime(true) - $start) * 1000, 2);

            $contains = true;
            if (! empty($config['contains'])) {
                $contains = str_contains($html, $config['contains']);
            }

            return [
                'success' => $contains,
                'message' => $contains ? '✅ Text found in rendered page' : '❌ Expected text not found',
                'response_time' => $duration,
                'meta' => [
                    'url' => $url,
                    'contains_check' => $config['contains'] ?? null,
                    'html_length' => strlen($html),
                ],
            ];
        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => '❌ Browser check failed: '.$e->getMessage(),
                'meta' => ['url' => $url],
            ];
        }
    }
}
