<?php

namespace App\Services;

use App\Domains\Publishing\Models\Website;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use ZipArchive;

class LaravelExportService
{
    protected $basePath;

    protected $tempPath;

    protected $website;

    public function __construct()
    {
        $this->basePath = base_path();
        // Use a temp path in storage
        $this->tempPath = storage_path('app/temp-export-'.uniqid());
    }

    public function export(Website $website)
    {
        $this->website = $website;

        try {
            // 1. Prepare Workspace
            $this->prepareDirectory();

            // 2. Copy Codebase
            $this->copyCodebase();

            // 3. Generate Seeder with Website Data
            $this->generateSeeder();

            // 4. Generate Static Blade Templates (replacesSingle unified description continues: database-driven rendering)
            $this->generateStaticBlades();

            // 5. Clean Routes and Config
            $this->cleanCodebase();

            // 5. Zip
            return $this->createZip();

        } catch (\Exception $e) {
            // Cleanup on fail
            File::deleteDirectory($this->tempPath);
            throw $e;
        }
    }

    protected function prepareDirectory()
    {
        if (File::exists($this->tempPath)) {
            File::deleteDirectory($this->tempPath);
        }
        File::makeDirectory($this->tempPath, 0755, true);
    }

    protected function copyCodebase()
    {
        // Directories to copy
        $directories = [
            'app',
            'bootstrap',
            'config',
            'database',
            'public',
            'resources',
            'routes',
            'tests',
        ];

        // Files to copy
        $files = [
            'artisan',
            'composer.json',
            'composer.lock',
            'package.json',
            'package-lock.json',
            'phpunit.xml',
            'vite.config.js',
            // .env.example should be created based on requirement
        ];

        foreach ($directories as $dir) {
            if (File::exists($this->basePath.'/'.$dir)) {
                File::copyDirectory($this->basePath.'/'.$dir, $this->tempPath.'/'.$dir);
            }
        }

        foreach ($files as $file) {
            if (File::exists($this->basePath.'/'.$file)) {
                File::copy($this->basePath.'/'.$file, $this->tempPath.'/'.$file);
            }
        }

        // Create .env.example
        File::put($this->tempPath.'/.env.example', $this->getEnvTemplate());

        // Clean storage directory (remove logs, frameworks/views, etc)
        // Re-create structure
        File::deleteDirectory($this->tempPath.'/storage');
        File::makeDirectory($this->tempPath.'/storage/app/public', 0755, true);
        File::makeDirectory($this->tempPath.'/storage/framework/cache', 0755, true);
        File::makeDirectory($this->tempPath.'/storage/framework/sessions', 0755, true);
        File::makeDirectory($this->tempPath.'/storage/framework/views', 0755, true);
        File::makeDirectory($this->tempPath.'/storage/logs', 0755, true);

        // Add .gitignore to keep directories
        $ignore = "*\n!.gitignore";
        File::put($this->tempPath.'/storage/app/public/.gitignore', $ignore);
        File::put($this->tempPath.'/storage/framework/cache/.gitignore', $ignore);
        File::put($this->tempPath.'/storage/framework/sessions/.gitignore', $ignore);
        File::put($this->tempPath.'/storage/framework/views/.gitignore', $ignore);
        File::put($this->tempPath.'/storage/logs/.gitignore', $ignore);

        // Also check bootstrap/cache
        if (! File::exists($this->tempPath.'/bootstrap/cache')) {
            File::makeDirectory($this->tempPath.'/bootstrap/cache', 0755, true);
        }
        File::put($this->tempPath.'/bootstrap/cache/.gitignore', $ignore);

        // Create README with setup instructions
        $this->createReadme();

        // Copy Public Storage assets if any (User uploads)
        // Realistically we should copy only the website's assets if separated?
        // For now, copy all public storage? Or just what is needed.
        // Assuming /storage/app/public links to /public/storage
        if (File::exists($this->basePath.'/storage/app/public')) {
            File::copyDirectory($this->basePath.'/storage/app/public', $this->tempPath.'/storage/app/public');
        }
    }

    protected function generateSeeder()
    {
        $stub = <<<'EOT'
<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use App\Domains\Publishing\Models\Website;
use App\Domains\Publishing\Models\WebsitePage;
use App\Domains\Platform\Models\CustomModel;
use App\Domains\Platform\Models\CustomEntry;
use App\Domains\Identity\Models\User;

class DatabaseSeeder extends Seeder
{
    public function run()
    {
        // 1. Create Default User
        $user = User::create([
            'name' => 'Admin',
            'email' => 'admin@example.com',
            'username' => 'admin',
            'password' => 'password', // User model will hash this automatically
            'role' => 1, // Admin role
        ]);

        // 2. Create Website
        $website = Website::create([
            'id' => {{WEBSITE_ID}},
            'user_id' => $user->id,
            'name' => '{{WEBSITE_NAME}}',
            'slug' => '{{WEBSITE_SLUG}}',
            'theme' => '{{WEBSITE_THEME}}',
            'is_published' => true,
            'settings' => {!! WEBSITE_SETTINGS !!},
        ]);

        // 3. Create Pages
        $pages = [
            {{PAGES_ARRAY}}
        ];

        foreach ($pages as $page) {
            $page['website_id'] = $website->id;
            WebsitePage::create($page);
        }

        // 4. Create Custom Models & Entries
        $models = [
            {{CUSTOM_MODELS_ARRAY}}
        ];

        foreach ($models as $modelData) {
            $entries = $modelData['entries'] ?? [];
            unset($modelData['entries']);
            $modelData['website_id'] = $website->id;
            
            $model = CustomModel::create($modelData);
            
            foreach ($entries as $entry) {
                $entry['custom_model_id'] = $model->id;
                CustomEntry::create($entry);
            }
        }
    }
}
EOT;

        // Populate Stub
        $stub = str_replace('{{WEBSITE_ID}}', $this->website->id, $stub);
        $stub = str_replace('{{WEBSITE_NAME}}', addslashes($this->website->name), $stub);
        $stub = str_replace('{{WEBSITE_SLUG}}', $this->website->slug, $stub);
        $stub = str_replace('{{WEBSITE_THEME}}', $this->website->theme, $stub);

        // Settings
        $settings = $this->website->settings ?? [];
        $stub = str_replace('{!! WEBSITE_SETTINGS !!}', var_export($settings, true), $stub);

        // Pages
        $pagesCode = '';
        foreach ($this->website->pages as $page) {
            $pageArr = $page->toArray();
            // Remove website_id - will be set dynamically in seeder
            unset($pageArr['website_id']);
            $export = var_export($pageArr, true);
            $pagesCode .= $export.",\n";
        }
        $stub = str_replace('{{PAGES_ARRAY}}', $pagesCode, $stub);

        // Models
        $modelsCode = '';
        foreach ($this->website->customModels as $model) {
            $modelArr = $model->toArray();
            // Remove website_id - will be set dynamically in seeder
            unset($modelArr['website_id']);

            // Entries
            $entriesArr = [];
            foreach ($model->entries as $entry) {
                $e = $entry->toArray();
                $entriesArr[] = $e;
            }
            $modelArr['entries'] = $entriesArr;

            $export = var_export($modelArr, true);
            $modelsCode .= $export.",\n";
        }
        $stub = str_replace('{{CUSTOM_MODELS_ARRAY}}', $modelsCode, $stub);

        File::put($this->tempPath.'/database/seeders/DatabaseSeeder.php', $stub);
    }

    protected function generateStaticBlades()
    {
        // Create pages directory
        $pagesDir = $this->tempPath.'/resources/views/pages';
        if (! File::exists($pagesDir)) {
            File::makeDirectory($pagesDir, 0755, true);
        }

        \Log::info('Generating static blades', ['pages_dir' => $pagesDir, 'website_id' => $this->website->id]);

        // Generate a Blade file for each page
        foreach ($this->website->pages as $page) {
            $bladeContent = $this->renderPageToStatic($page);
            $filename = $page->is_homepage ? 'home' : $page->slug;
            $filename = str_replace('/', '-', $filename); // Handle nested slugs
            $filepath = $pagesDir.'/'.$filename.'.blade.php';
            File::put($filepath, $bladeContent);
            \Log::info('Created static blade', ['file' => $filepath]);
        }
    }

    protected function renderPageToStatic($page)
    {
        $content = $page->content ?? [];
        $blocks = is_string($content) ? json_decode($content, true) : $content;

        $html = '';

        foreach ($blocks as $block) {
            $html .= $this->renderBlockToHtml($block);
        }

        // Wrap in layout
        $layout = <<<'BLADE'
@extends('layouts.app')

@section('title', '{PAGE_TITLE}')

@section('content')
{CONTENT}
@endsection
BLADE;

        return str_replace(
            ['{PAGE_TITLE}', '{CONTENT}'],
            [$page->name, $html],
            $layout
        );
    }

    protected function renderBlockToHtml($block)
    {
        $type = $block['type'] ?? 'html';
        $settings = $block['settings'] ?? [];
        $blockId = $block['id'] ?? uniqid();

        // 1. Check for pre-rendered HTML (features, footer, etc.)
        if (! empty($block['html'])) {
            return $block['html']."\n";
        }

        // 2. Prepare common styles
        $style = $this->renderBlockStyles($settings, $type);

        switch ($type) {
            case 'container':
                $children = $this->renderChildren($block['children'] ?? []);
                $class = $settings['class'] ?? 'container';
                if ($style) {
                    return "<div class=\"{$class}\" style=\"{$style}\">\n{$children}</div>\n";
                }

                return "<div class=\"{$class}\">\n{$children}</div>\n";

            case 'grid':
            case 'grid-2':
                $children = $this->renderChildren($block['children'] ?? []);
                $gridStyle = $type === 'grid-2' ? 'display: grid; grid-template-columns: 1fr 1fr; gap: 1rem;' : '';

                return "<div style=\"{$style} {$gridStyle}\">\n{$children}</div>\n";

            case 'card':
                $children = $this->renderChildren($block['children'] ?? []);
                $shadow = $settings['shadow'] ?? '';
                $radius = $settings['border_radius'] ?? '0';

                return "<div class=\"card {$shadow}\" style=\"border-radius: {$radius}; {$style}\">\n<div class=\"card-body\">\n{$children}</div>\n</div>\n";

            case 'heading':
                $level = $settings['tag'] ?? ($settings['level'] ?? 'h2');
                $text = $settings['text'] ?? '';

                return "<{$level} style=\"{$style}\">{$text}</{$level}>\n";

            case 'text':
            case 'paragraph':
                $text = $settings['text'] ?? '';

                return "<div style=\"{$style}\"><p>{$text}</p></div>\n";

            case 'button':
                $text = $settings['text'] ?? 'Button';
                $href = $settings['url'] ?? ($settings['href'] ?? '#');
                $btnStyle = $settings['style'] ?? ($settings['variant'] ?? 'primary');

                return "<a href=\"{$href}\" class=\"btn btn-{$btnStyle}\" style=\"{$style}\">{$text}</a>\n";

            case 'image':
                $src = $settings['url'] ?? ($settings['src'] ?? '');
                $alt = $settings['alt'] ?? '';

                return "<img src=\"{$src}\" alt=\"{$alt}\" class=\"img-fluid\" style=\"{$style}\">\n";

            case 'hero':
                return $this->renderHeroBlock($settings);

            case 'video':
                return $this->renderVideoBlock($settings);

            case 'audio':
                return $this->renderAudioBlock($settings);

            case 'faq':
                return $this->renderFaqBlock($settings, $blockId);

            case 'accordion':
                return $this->renderAccordionBlock($settings, $blockId);

            case 'testimonials':
                return $this->renderTestimonialsBlock($settings, $blockId);

            case 'blog-list':
                return $this->renderBlogListBlock($block); // Pass full block (needs modelId)

            case 'html':
            case 'custom-code':
                return $settings['code'] ?? ($block['html'] ?? '');

            default:
                // Fallback for unknown types
                return "<!-- Unknown block type: {$type} -->\n";
        }
    }

    protected function renderHeroBlock($settings)
    {
        $bgType = $settings['bg_type'] ?? 'image';
        $bgStyle = '';

        if ($bgType === 'gradient') {
            $bgStyle = 'background: linear-gradient(135deg, var(--primary-color, #667eea) 0%, var(--secondary-color, #764ba2) 100%);';
        } elseif ($bgType === 'color') {
            $bgColor = $settings['bg_color'] ?? '#000000';
            $bgStyle = "background-color: $bgColor;";
        } else {
            $bgImage = $settings['background_image'] ?? 'https://images.unsplash.com/photo-1557683316-973673baf926';
            $bgStyle = "background-image: url('$bgImage'); background-size: cover; background-position: center;";
        }

        $minHeight = $settings['min_height'] ?? '60vh';
        $overlay = '';
        if ($bgType === 'image') {
            $opacity = $settings['overlay_opacity'] ?? 0.5;
            $overlay = "<div style=\"position: absolute; top: 0; left: 0; right: 0; bottom: 0; background: rgba(0,0,0, {$opacity});\"></div>";
        }

        $title = $settings['title'] ?? 'Hero Title';
        $subtitle = $settings['subtitle'] ?? 'Subtitle goes here';

        // Buttons
        $buttonsHtml = '';
        if (isset($settings['buttons']) && is_array($settings['buttons'])) {
            foreach ($settings['buttons'] as $button) {
                $url = $button['url'] ?? '#';
                $text = $button['text'] ?? 'Button';
                $style = ($button['style'] ?? 'primary') == 'outline-light' ? 'btn-outline-light' : 'btn-primary';
                $buttonsHtml .= "<a href=\"{$url}\" class=\"btn {$style} btn-lg shadow-lg px-5 py-3 me-3 mb-3\" style=\"border-radius: 50px;\">{$text}</a>\n";
            }
        } elseif (! empty($settings['button_text'])) {
            // Legacy
            $url = $settings['button_url'] ?? '#';
            $buttonsHtml .= "<a href=\"{$url}\" class=\"btn btn-primary btn-lg shadow-lg px-5 py-3 me-3 mb-3\" style=\"border-radius: 50px;\">{$settings['button_text']}</a>\n";
        }

        return <<<HTML
<section class="d-flex align-items-center justify-content-center text-center text-white position-relative" style="min-height: {$minHeight}; {$bgStyle} padding: 4rem 1rem;">
    {$overlay}
    <div class="container position-relative">
        <h1 class="display-3 fw-bold mb-3">{$title}</h1>
        <p class="lead mb-5 mx-auto opacity-75" style="max-width: 700px; font-size: 1.25rem;">{$subtitle}</p>
        <div class="hero-actions">
            {$buttonsHtml}
        </div>
    </div>
</section>
HTML;
    }

    protected function renderVideoBlock($settings)
    {
        $url = $settings['url'] ?? '';
        $type = $settings['type'] ?? 'html5';
        $controls = ! empty($settings['controls']) ? 'controls' : '';
        $autoplay = ! empty($settings['autoplay']) ? 'autoplay' : '';

        $content = '';
        if ($type === 'youtube') {
            $params = [];
            if ($autoplay) {
                $params[] = 'autoplay=1';
            }
            if ($controls) {
                $params[] = 'controls=1';
            }
            $qs = implode('&', $params);
            $content = "<iframe src=\"{$url}?{$qs}\" style=\"position: absolute; top: 0; left: 0; width: 100%; height: 100%;\" frameborder=\"0\" allow=\"accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture\" allowfullscreen></iframe>";
        } elseif ($type === 'vimeo') {
            $content = "<iframe src=\"{$url}\" style=\"position: absolute; top: 0; left: 0; width: 100%; height: 100%;\" frameborder=\"0\" allow=\"autoplay; fullscreen; picture-in-picture\" allowfullscreen></iframe>";
        } else {
            $content = "<video {$controls} {$autoplay} style=\"position: absolute; top: 0; left: 0; width: 100%; height: 100%;\"><source src=\"{$url}\" type=\"video/mp4\"></video>";
        }

        return "<div class=\"position-relative\" style=\"padding-bottom: 56.25%; height: 0; overflow: hidden; background: #000;\">{$content}</div>";
    }

    protected function renderAudioBlock($settings)
    {
        $url = $settings['url'] ?? '';
        $title = $settings['title'] ?? '';
        $controls = ! empty($settings['controls']) ? 'controls' : '';
        $autoplay = ! empty($settings['autoplay']) ? 'autoplay' : '';
        $loop = ! empty($settings['loop']) ? 'loop' : '';

        $titleHtml = $title ? "<h6 class=\"mb-2\">{$title}</h6>" : '';

        return <<<HTML
<div class="p-3 border rounded bg-light">
    {$titleHtml}
    <audio {$controls} {$autoplay} {$loop} style="width: 100%;">
        <source src="{$url}" type="audio/mpeg">
        Your browser does not support the audio element.
    </audio>
</div>
HTML;
    }

    protected function renderFaqBlock($settings, $blockId)
    {
        $title = $settings['title'] ?? '';
        $titleHtml = $title ? "<h3 class=\"mb-4\">{$title}</h3>" : '';
        $items = $settings['questions'] ?? [];

        $accordionHtml = "<div class=\"accordion\" id=\"faq-{$blockId}\">";
        foreach ($items as $index => $item) {
            $isFirst = $index === 0;
            $show = $isFirst ? 'show' : '';
            $collapsed = $isFirst ? '' : 'collapsed';
            $expanded = $isFirst ? 'true' : 'false';

            $accordionHtml .= <<<HTML
    <div class="card mb-2">
        <div class="card-header" id="heading-{$blockId}-{$index}">
            <h5 class="mb-0">
                <button class="btn btn-link {$collapsed}" type="button" data-bs-toggle="collapse" data-bs-target="#collapse-{$blockId}-{$index}" aria-expanded="{$expanded}" aria-controls="collapse-{$blockId}-{$index}">
                    {$item['question']}
                </button>
            </h5>
        </div>
        <div id="collapse-{$blockId}-{$index}" class="accordion-collapse collapse {$show}" aria-labelledby="heading-{$blockId}-{$index}" data-bs-parent="#faq-{$blockId}">
            <div class="card-body">
                {$item['answer']}
            </div>
        </div>
    </div>
HTML;
        }
        $accordionHtml .= '</div>';

        return "<div>{$titleHtml}{$accordionHtml}</div>";
    }

    protected function renderAccordionBlock($settings, $blockId)
    {
        // Similar to FAQ but generic
        $items = $settings['items'] ?? [];
        $accordionHtml = "<div class=\"accordion\" id=\"accordion-{$blockId}\">";

        foreach ($items as $index => $item) {
            $isOpen = ! empty($item['open']);
            $show = $isOpen ? 'show' : '';
            $collapsed = $isOpen ? '' : 'collapsed';

            $accordionHtml .= <<<HTML
    <div class="card mb-2">
        <div class="card-header" id="heading-{$blockId}-{$index}">
            <h5 class="mb-0">
                <button class="btn btn-link {$collapsed}" type="button" data-bs-toggle="collapse" data-bs-target="#collapse-{$blockId}-{$index}">
                    {$item['title']}
                </button>
            </h5>
        </div>
        <div id="collapse-{$blockId}-{$index}" class="accordion-collapse collapse {$show}" data-bs-parent="#accordion-{$blockId}">
            <div class="card-body">
                {$item['content']}
            </div>
        </div>
    </div>
HTML;
        }
        $accordionHtml .= '</div>';

        return $accordionHtml;
    }

    protected function renderTestimonialsBlock($settings, $blockId)
    {
        $layout = $settings['layout'] ?? 'carousel';
        $items = $settings['testimonials'] ?? [];

        if ($layout === 'carousel') {
            $slides = '';
            foreach ($items as $index => $t) {
                $active = $index === 0 ? 'active' : '';
                $slides .= <<<HTML
            <div class="carousel-item {$active} text-center py-5">
                <img src="{$t['image']}" class="rounded-circle mb-3" width="80" height="80" alt="{$t['author']}">
                <blockquote class="blockquote">
                    <p class="mb-3">"{$t['quote']}"</p>
                    <footer class="blockquote-footer">{$t['author']}, <cite>{$t['role']}</cite></footer>
                </blockquote>
            </div>
HTML;
            }

            return <<<HTML
<div id="testimonials-{$blockId}" class="carousel slide" data-bs-ride="carousel">
    <div class="carousel-inner">
        {$slides}
    </div>
    <button class="carousel-control-prev" type="button" data-bs-target="#testimonials-{$blockId}" data-bs-slide="prev">
        <span class="carousel-control-prev-icon bg-dark rounded-circle p-3" aria-hidden="true"></span>
        <span class="visually-hidden">Previous</span>
    </button>
    <button class="carousel-control-next" type="button" data-bs-target="#testimonials-{$blockId}" data-bs-slide="next">
        <span class="carousel-control-next-icon bg-dark rounded-circle p-3" aria-hidden="true"></span>
        <span class="visually-hidden">Next</span>
    </button>
</div>
HTML;
        } else {
            // Grid layout
            $grid = '';
            foreach ($items as $t) {
                $grid .= <<<HTML
            <div class="col-md-6 mb-4">
                <div class="card h-100">
                    <div class="card-body text-center">
                        <img src="{$t['image']}" class="rounded-circle mb-3" width="60" height="60" alt="{$t['author']}">
                        <p class="card-text">"{$t['quote']}"</p>
                        <footer class="blockquote-footer mt-3">{$t['author']}, {$t['role']}</footer>
                    </div>
                </div>
            </div>
HTML;
            }

            return "<div class=\"row\">{$grid}</div>";
        }
    }

    protected function renderBlogListBlock($block)
    {
        $modelId = $block['modelId'] ?? null;
        if (! $modelId) {
            return '<!-- Blog List: No Model Connected -->';
        }

        // Return Generate Blade PHP code
        return <<<BLADE
@php
    \$model = \App\Domains\Platform\Models\CustomModel::find({$modelId});
    \$postId = request('post'); // Support single post via query param
    \$singlePost = \$postId && \$model ? \$model->entries()->find(\$postId) : null;
    \$posts = \$model ? \$model->entries()->latest()->take(6)->get() : collect();
@endphp
@if(\$model)
    <div class="container py-5">
        @if(\$singlePost)
            {{-- Single Post View --}}
            @php
                \$data = \$singlePost->data ?? [];
                \$title = \$data['title'] ?? \$data['name'] ?? 'Untitled';
                \$content = \$data['content'] ?? \$data['description'] ?? '';
                \$image = \$data['image'] ?? null;
                \$date = \$singlePost->created_at->format('M d, Y');
            @endphp
            <div class="row justify-content-center">
                <div class="col-lg-8">
                    <div class="mb-4">
                        <a href="{{ url()->current() }}" class="btn btn-link px-0 text-muted">&larr; Back to {{ \$model->name }}</a>
                    </div>
                    @if(\$image)
                        <img src="{{ \$image }}" class="img-fluid rounded shadow-sm mb-4 w-100" alt="{{ \$title }}" style="max-height: 500px; object-fit: cover;">
                    @endif
                    <h1 class="font-weight-bold mb-3">{{ \$title }}</h1>
                    <p class="text-muted mb-4">Published on {{ \$date }}</p>
                    <div class="prose">
                        {!! \$content !!}
                    </div>
                </div>
            </div>
        @else
            {{-- List View --}}
            <h2 class="text-center mb-5">Latest from {{ \$model->name }}</h2>
            <div class="row">
                @foreach(\$posts as \$post)
                    @php
                        \$data = \$post->data ?? [];
                        \$title = \$data['title'] ?? \$data['name'] ?? 'Untitled';
                        \$excerpt = \$data['excerpt'] ?? \$data['description'] ?? \Illuminate\Support\Str::limit(strip_tags(\$data['content'] ?? ''), 100);
                        \$image = \$data['image'] ?? 'https://via.placeholder.com/400x250';
                        \$date = \$post->created_at->format('M d, Y');
                        // Use query param for single post link
                        \$postUrl = url()->current() . '?post=' . \$post->id;
                    @endphp
                    <div class="col-md-4 mb-4">
                        <div class="card h-100 border-0 shadow-sm">
                            <img src="{{ \$image }}" class="card-img-top" alt="{{ \$title }}" style="height: 200px; object-fit: cover;">
                            <div class="card-body">
                                <small class="text-muted">{{ \$date }}</small>
                                <h5 class="card-title mt-2">{{ \$title }}</h5>
                                <p class="card-text text-muted small">{{ \$excerpt }}</p>
                                <a href="{{ \$postUrl }}" class="btn btn-link px-0 stretched-link">Read More &rarr;</a>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </div>
@endif
BLADE;
    }

    protected function renderChildren($children)
    {
        $html = '';
        foreach ($children as $child) {
            $html .= $this->renderBlockToHtml($child);
        }

        return $html;
    }

    protected function renderBlockStyles($settings, $type)
    {
        $styles = [];

        if (isset($settings['padding'])) {
            $styles[] = "padding: {$settings['padding']}";
        }
        if (isset($settings['background'])) {
            $styles[] = "background-color: {$settings['background']}";
        }
        if (isset($settings['text_color'])) {
            $styles[] = "color: {$settings['text_color']}";
        }
        if (isset($settings['max_width'])) {
            $styles[] = "max-width: {$settings['max_width']}";
        }

        if (isset($settings['text_align'])) {
            $styles[] = "text-align: {$settings['text_align']}";
        }

        if (isset($settings['block_align'])) {
            if ($settings['block_align'] === 'center') {
                $styles[] = 'margin-left: auto; margin-right: auto';
            } elseif ($settings['block_align'] === 'left') {
                $styles[] = 'margin-right: auto';
            } elseif ($settings['block_align'] === 'right') {
                $styles[] = 'margin-left: auto';
            }
        }

        return implode('; ', $styles);
    }

    protected function cleanCodebase()
    {
        // 1. Generate routes for static Blade files
        $routesStub = "<?php\n\nuse Illuminate\\Support\\Facades\\Route;\n\n";

        foreach ($this->website->pages as $page) {
            $viewName = $page->is_homepage ? 'home' : str_replace('/', '-', $page->slug);
            $route = $page->is_homepage ? '/' : '/'.$page->slug;

            $routesStub .= "Route::get('{$route}', function() {\n";
            $routesStub .= "    return view('pages.{$viewName}');\n";
            $routesStub .= "})->name('".($page->is_homepage ? 'home' : 'page.'.$viewName)."');\n\n";
        }

        File::put($this->tempPath.'/routes/web.php', $routesStub);

        // 2. Create minimal app layout
        $this->createAppLayout();

        // Remove builder-specific files
        $this->cleanupBuilderFiles();
    }

    protected function cleanupBuilderFiles()
    {
        // 1. Delete Controllers
        // We delete EVERYTHING in Controllers except specific ones
        $controllersPath = $this->tempPath.'/app/Http/Controllers';
        $keepControllers = [
            'Controller.php',
            'SingleSiteController.php',
            'PublicWebsiteController.php', // Kept for logic if needed (or move logic to SingleSite)
        ];

        // Delete subdirectories in Controllers
        $subdirs = File::directories($controllersPath);
        foreach ($subdirs as $dir) {
            // Optional: Keep 'Auth' if needed, but for now assuming clean start
            // Check if it's 'Auth' and if we want to keep it?
            // Let's delete all strict builder subdirs. Standard Laravel auth is in 'Auth'.
            if (basename($dir) !== 'Auth') {
                File::deleteDirectory($dir);
            }
        }

        // Delete files in Controllers
        $files = File::files($controllersPath);
        foreach ($files as $file) {
            if (! in_array($file->getFilename(), $keepControllers)) {
                File::delete($file);
            }
        }

        // 2. Delete Views - Keep ONLY what's needed for public website
        $viewsPath = $this->tempPath.'/resources/views';
        $deleteViewDirs = [
            'admin',
            'administration',
            'articles', // Platform feature
            'auth', // Auth views
            'chat',
            'chats',
            'checks',
            'command_history',
            'dashboard',
            'database', // Builder database UI
            'docs',
            'editor',
            'emails',
            'flashcards',
            'home', // Platform home
            'notebooks',
            'onboarding',
            // 'pages', // KEEP - we generate static pages here
            'partials',
            'payment',
            'products',
            'settings',
            'settings_trans',
            'shop',
            'site_settings', // Builder settings
            'site_texts',
            'sites', // SaaS dashboard
            'subscriptions',
            'symbols',
            'trading',
            'tts',
            'users',
            'visits',
            'website-templates',
        ];

        foreach ($deleteViewDirs as $dir) {
            if (File::exists($viewsPath.'/'.$dir)) {
                File::deleteDirectory($viewsPath.'/'.$dir);
            }
        }

        // Handle Builder Directory Selectively
        // We MUST keep 'builder/partials' as they are used by components
        $builderPath = $viewsPath.'/builder';
        if (File::exists($builderPath)) {
            // Delete only top-level files (not recursive)
            $builderFiles = File::files($builderPath);
            foreach ($builderFiles as $file) {
                File::delete($file);
            }

            // Delete subdirectories except 'partials'
            $builderDirs = File::directories($builderPath);
            foreach ($builderDirs as $dir) {
                if (basename($dir) !== 'partials') {
                    File::deleteDirectory($dir);
                }
            }
        }

        // Keep: websites, components, layouts, errors, builder/partials, vendor (for package views)

        // 3. Delete Middleware - Keep only essential Laravel defaults
        $middlewarePath = $this->tempPath.'/app/Http/Middleware';
        $keepMiddleware = [
            'Authenticate.php',
            'EncryptCookies.php',
            'PreventRequestsDuringMaintenance.php',
            'RedirectIfAuthenticated.php',
            'TrimStrings.php',
            'TrustHosts.php',
            'TrustProxies.php',
            'ValidateSignature.php',
            'VerifyCsrfToken.php',
        ];

        if (File::exists($middlewarePath)) {
            $middlewareFiles = File::files($middlewarePath);
            foreach ($middlewareFiles as $file) {
                if (! in_array($file->getFilename(), $keepMiddleware)) {
                    File::delete($file);
                }
            }
        }

        // 4. Patch Kernel.php to remove deleted middleware references
        $kernelPath = $this->tempPath.'/app/Http/Kernel.php';
        if (File::exists($kernelPath)) {
            $kernel = File::get($kernelPath);

            // Remove deleted middleware class references (entire lines)
            $deletedMiddleware = [
                'PerformanceMiddleware',
                'LogVisit',
                'CheckRole',
                'CoopMiddleware',
                'CspMiddleware',
                'EnsureFeatureEnabled',
                'HstsMiddleware',
                'SetLocale',
            ];

            foreach ($deletedMiddleware as $mw) {
                // Remove lines containing this middleware class
                $kernel = preg_replace('/.*\\\\'.$mw.'::class.*\n/', '', $kernel);
            }

            // Also remove middleware alias entries that might be orphaned
            $kernel = preg_replace('/^\s*\'visit\'\s*=>.*\n/m', '', $kernel);
            $kernel = preg_replace('/^\s*\'role\'\s*=>.*\n/m', '', $kernel);
            $kernel = preg_replace('/^\s*\'feature\'\s*=>.*\n/m', '', $kernel);

            File::put($kernelPath, $kernel);
        }

        // 5. Patch website views to remove multi-tenant route parameters
        $showViewPath = $this->tempPath.'/resources/views/websites/show.blade.php';
        if (File::exists($showViewPath)) {
            $view = File::get($showViewPath);
            // Change route('public.site.home', $website->id) to route('home')
            $view = str_replace("route('public.site.home', \$website->id)", "route('home')", $view);
            // Change route('public.site.page', [$website->id, $navPage->slug]) to route('page', \$navPage->slug)
            $view = str_replace("route('public.site.page', [\$website->id, \$navPage->slug])", "route('page', \$navPage->slug)", $view);
            File::put($showViewPath, $view);
        }

        // 6. Remove Broadcasting Files completely to prevent errors
        $broadcastFiles = [
            $this->tempPath.'/routes/channels.php',
            $this->tempPath.'/app/Providers/BroadcastServiceProvider.php',
        ];
        foreach ($broadcastFiles as $file) {
            if (File::exists($file)) {
                File::delete($file);
            }
        }
    }

    protected function createAppLayout()
    {
        $layoutsDir = $this->tempPath.'/resources/views/layouts';
        if (! File::exists($layoutsDir)) {
            File::makeDirectory($layoutsDir, 0755, true);
        }

        $layout = <<<'BLADE'
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', config('app.name'))</title>
    
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body>
    @yield('content')
    
    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
BLADE;

        File::put($layoutsDir.'/app.blade.php', $layout);
    }

    protected function cleanComposerJson()
    {
        $composerPath = $this->tempPath.'/composer.json';
        if (! File::exists($composerPath)) {
            return;
        }

        $content = json_decode(File::get($composerPath), true);

        // Packages to REMOVE from require or require-dev
        $remove = [
            'arthurkushman/php-wss',
            'spatie/browsershot',
            'textalk/websocket',
            'laravel/reverb', // Broadcasting - not needed for static sites
            'pusher/pusher-php-server', // Broadcasting
            'laravel/socialite', // Remove unless needed
            'socialiteproviders/apple',
            'socialiteproviders/facebook',
            'socialiteproviders/github',
            'socialiteproviders/google',
            'socialiteproviders/linkedin',
            'socialiteproviders/microsoft',
            'nunomaduro/larastan', // Abandoned, use larastan/larastan
        ];

        if (isset($content['require'])) {
            foreach ($remove as $pkg) {
                if (isset($content['require'][$pkg])) {
                    unset($content['require'][$pkg]);
                }
            }
        }

        if (isset($content['require-dev'])) {
            foreach ($remove as $pkg) {
                if (isset($content['require-dev'][$pkg])) {
                    unset($content['require-dev'][$pkg]);
                }
            }
        }

        File::put($composerPath, json_encode($content, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));

        // Also patch config/app.php to remove BroadcastServiceProvider
        $appConfigPath = $this->tempPath.'/config/app.php';
        if (File::exists($appConfigPath)) {
            $appConfig = File::get($appConfigPath);
            // Use regex to robustly comment out the provider class
            $appConfig = preg_replace(
                '/^(\s*)App\\\\Providers\\\\BroadcastServiceProvider::class,/m',
                '$1// App\\Providers\\BroadcastServiceProvider::class,',
                $appConfig
            );
            File::put($appConfigPath, $appConfig);
        }
    }

    protected function createReadme()
    {
        $readme = <<<'EOT'
# Exported Laravel Website

This is a standalone Laravel application exported from the website builder.

## Setup Instructions

1. **Install Dependencies**
```bash
composer install
npm install
```

2. **Configure Environment** (Optional - only needed if using database features)
```bash
cp .env.example .env
```

Edit `.env` and configure your database credentials (if needed):
```
DB_DATABASE=your_database_name
DB_USERNAME=your_username
DB_PASSWORD=your_password
```

3. **Set Permissions** (Important!)
```bash
chmod -R 775 storage bootstrap/cache
```

4. **Generate Application Key**
```bash
php artisan key:generate
```

5. **Run Migrations & Seed Data** (Optional - only if you need database features)
```bash
php artisan migrate --seed
```

6. **Build Frontend Assets**
```bash
npm run build
```

7. **Serve the Application**
```bash
php artisan serve
```

Visit `http://localhost:8000` to see your website!

## Editing Your Website

Your website pages are now **static Blade templates** that you can edit directly:

- **Page Templates**: `resources/views/pages/*.blade.php`
- **Layout**: `resources/views/layouts/app.blade.php`
- **Routes**: `routes/web.php`
- **Styles**: `resources/css/app.css`

Simply edit the Blade files to modify your website. No database required!

## Notes

- The site data has been pre-seeded in `database/seeders/DatabaseSeeder.php`
- This is a single-tenant application (only one website)
- All builder/admin code has been removed for a clean deployment
EOT;

        File::put($this->tempPath.'/README.md', $readme);
    }

    protected function getEnvTemplate()
    {
        return <<<'EOT'
APP_NAME=Laravel
APP_ENV=local
APP_KEY=
APP_DEBUG=true
APP_URL=http://localhost

LOG_CHANNEL=stack

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=laravel
DB_USERNAME=root
DB_PASSWORD=

BROADCAST_DRIVER=log
CACHE_DRIVER=file
FILESYSTEM_DRIVER=local
QUEUE_CONNECTION=sync
SESSION_DRIVER=file
SESSION_LIFETIME=120
EOT;
    }

    protected function createZip()
    {
        $zipFile = storage_path('app/public/laravel-export-'.$this->website->id.'.zip');
        if (File::exists($zipFile)) {
            File::delete($zipFile);
        }

        $zip = new ZipArchive;
        if ($zip->open($zipFile, ZipArchive::CREATE) === true) {
            $files = File::allFiles($this->tempPath);
            foreach ($files as $file) {
                $relativePath = $file->getRelativePathname();
                $zip->addFile($file->getRealPath(), $relativePath);
            }

            // Explicitly add .env.example (allFiles may skip dotfiles)
            $envExample = $this->tempPath.'/.env.example';
            if (File::exists($envExample)) {
                $zip->addFile($envExample, '.env.example');
            }

            // Explicitly add storage .gitignore files to ensure directories are preserved
            $storageGitignores = [
                'storage/app/public/.gitignore',
                'storage/framework/cache/.gitignore',
                'storage/framework/sessions/.gitignore',
                'storage/framework/views/.gitignore',
                'storage/logs/.gitignore',
                'bootstrap/cache/.gitignore',
            ];
            foreach ($storageGitignores as $gitignore) {
                $path = $this->tempPath.'/'.$gitignore;
                if (File::exists($path)) {
                    $zip->addFile($path, $gitignore);
                }
            }

            $zip->close();
        }

        // Cleanup
        File::deleteDirectory($this->tempPath);

        return $zipFile;
    }
}
