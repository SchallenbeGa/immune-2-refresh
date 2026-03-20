<?php

return [
    // map types to handler classes
    'handlers' => [
        'http' => App\Services\Checks\HttpCheckHandler::class,
        'database' => App\Services\Checks\DatabaseCheckHandler::class,
        'content' => App\Services\Checks\ContentCheckHandler::class,
        'browser' => App\Services\Checks\BrowserCheckHandler::class,
    ],

    // default alert email (simple default; replace in .env or make per-check)
    'default_alert_email' => env('CHECKS_DEFAULT_ALERT_EMAIL', null),
];
