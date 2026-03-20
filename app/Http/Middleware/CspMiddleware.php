<?php

namespace App\Http\Middleware;

use Spatie\Csp\AddCspHeaders;

class CspMiddleware extends AddCspHeaders
{
    public function configure()
    {
        // Allow scripts from self, CKEditor CDN, Google Ads, etc.
        $this->addDirective('script-src', [
            'self',
            'https://cdn.jsdelivr.net',
            'https://cdn.ckeditor.com',
            'https://pagead2.googlesyndication.com',
            'https://www.googletagservices.com',
            'https://www.googletagmanager.com',
            'https://www.google-analytics.com',
        ])
            ->addDirective('style-src', [
                'self',
                "'unsafe-inline'", // for inline styles
            ])
            ->addDirective('style-src-elem', [
                'self',
                'https://fonts.googleapis.com',
                'https://cdn.jsdelivr.net',
                'https://cdnjs.cloudflare.com',
            ])

            // Allow fonts from self, Google Fonts, jsDelivr
            ->addDirective('font-src', [
                'self',
                'https://fonts.gstatic.com',
                'https://cdn.jsdelivr.net',
            ])

            // Allow images from self, data URIs, and HTTPS sources
            ->addDirective('img-src', [
                'self',
                'data:',
                'https://avatars.githubusercontent.com',
            ])

            // Allow framing only from self (prevents clickjacking)
            ->addDirective('frame-ancestors', [
                'self',
            ])

            // Default fallback for all other resource types
            ->addDirective('default-src', [
                'self',
            ]);
    }
}
