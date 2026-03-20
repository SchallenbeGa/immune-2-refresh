<?php

namespace Database\Seeders;

use App\Domains\Publishing\Models\SiteSetting;
use Illuminate\Database\Seeder;

class MechanicSeeder extends Seeder
{
    public function run(): void
    {
        $defaults = [
            [
                'key' => 'navbar_color',
                'type' => 'color',
                'meta' => ['section' => 'header'],
                'draft_value' => '#3b82f6',
                'published_value' => '#3b82f6',
                'is_published' => true,
            ],
            [
                'key' => 'body_color',
                'type' => 'color',
                'meta' => ['section' => 'global'],
                'draft_value' => '#ffffff',
                'published_value' => '#ffffff',
                'is_published' => true,
            ],
            [
                'key' => 'header_html',
                'type' => 'html',
                'meta' => ['section' => 'header'],
                'draft_value' => '<a class="navbar-brand" href="/" hx-get="/htmx/home" hx-target="#app-body" hx-push-url="/">Zzz</a><div id="navToggle"  class="nav-toggle" onclick="toggleNav()">☰</div>',
                'published_value' => '<a class="navbar-brand" href="/" hx-get="/htmx/home" hx-target="#app-body" hx-push-url="/">Zzz</a><div id="navToggle" class="nav-toggle" onclick="toggleNav()">☰</div>',
                'is_published' => true,
            ],
            [
                'key' => 'footer_html',
                'type' => 'html',
                'meta' => ['section' => 'footer'],
                'draft_value' => 'immune-web',
                'published_value' => 'immune-web',
                'is_published' => true,
            ],
            [
                'key' => 'custom_css',
                'type' => 'css',
                'meta' => ['section' => 'global'],
                'draft_value' => '/* Add your global CSS here */',
                'published_value' => '/* Add your global CSS here */',
                'is_published' => true,
            ],
            [
                'key' => 'custom_js',
                'type' => 'js',
                'meta' => ['section' => 'global'],
                'draft_value' => '// Add your custom JS here',
                'published_value' => '// Add your custom JS here',
                'is_published' => true,
            ],
            [
                'key' => 'homepage_html',
                'type' => 'html',
                'meta' => ['section' => 'homepage'],
                'draft_value' => '<div id="homepage-content"><h1>Welcome to immune-web</h1></div>',
                'published_value' => '<div id="homepage-content"><h1>Welcome to immune-web</h1></div>',
                'is_published' => true,
            ],
            [
                'key' => 'homepage_feed',
                'type' => 'html',
                'meta' => ['section' => 'homepage'],
                'draft_value' => '<div id="feed-container"><!-- Article feed will render here --></div>',
                'published_value' => '<div id="feed-container"><!-- Article feed will render here --></div>',
                'is_published' => true,
            ],
            [
                'key' => 'homepage_sidebar',
                'type' => 'html',
                'meta' => ['section' => 'homepage'],
                'draft_value' => '<div id="sidebar-container"><!-- Sidebar will render here --></div>',
                'published_value' => '<div id="sidebar-container"><!-- Sidebar will render here --></div>',
                'is_published' => true,
            ],
            [
                'key' => 'homepage_ads',
                'type' => 'html',
                'meta' => ['section' => 'homepage'],
                'draft_value' => '<div id="ads-container"><!-- Ads placeholder --></div>',
                'published_value' => '<div id="ads-container"><!-- Ads placeholder --></div>',
                'is_published' => true,
            ],
        ];

        foreach ($defaults as $item) {
            SiteSetting::updateOrCreate(
                ['key' => $item['key']],
                $item
            );
        }

        $this->command->info('Default Mechanic keys seeded!');
    }
}
