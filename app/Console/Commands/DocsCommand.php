<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

class DocsCommand extends Command
{
    protected $signature = 'docs:compile {--check : Only check for validity, do not generate output} {--out=public/docs.html : Output file path} {--llm : Generate compressed text output for LLMs}';
    protected $description = 'Compile project documentation into a single HTML file, validate, and rewrite links.';

    public function handle()
    {
        $docsPath = realpath(base_path('docs'));
        $checkOnly = $this->option('check');
        $llmMode = $this->option('llm');
        $outputPath = $this->option('out');

        // Default output change for LLM mode if not specified
        if ($llmMode && $outputPath === 'public/docs.html') {
            $outputPath = 'public/docs.llm.txt';
        }

        if (!$docsPath || !File::exists($docsPath)) {
            $this->error("Docs directory not found at " . base_path('docs'));
            return 1;
        }

        $this->info("Scanning $docsPath...");

        $files = File::allFiles($docsPath);
        $mdFiles = array_filter($files, fn($f) => $f->getExtension() === 'md');

        // 1. Build File Index & Sort
        usort($mdFiles, function ($a, $b) {
            if ($a->getFilename() === 'index.md')
                return -1;
            if ($b->getFilename() === 'index.md')
                return 1;
            return strnatcmp($a->getPathname(), $b->getPathname());
        });

        // Map: RelativePath => Slug
        $fileMap = [];
        foreach ($mdFiles as $file) {
            $relPath = $this->getRelativePath($docsPath, $file->getPathname());
            $slug = Str::slug(str_replace('.md', '', $relPath)); // standard slug usually works
            // Make index always top
            if ($relPath === 'index.md')
                $slug = 'index';

            // Or just slug the whole path to be safe/unique
            $slug = Str::slug($relPath);

            $fileMap[$relPath] = $slug;
        }

        $compiledContent = "";
        $errors = 0;
        $toc = [];

        foreach ($mdFiles as $file) {
            $content = File::get($file->getPathname());
            $relativePath = $this->getRelativePath($docsPath, $file->getPathname());
            $this->comment("Processing $relativePath...");

            // Rewrite Links & Validation
            $content = preg_replace_callback('/\[([^\]]+)\]\(([^)]+)\)/', function ($matches) use ($file, $docsPath, $fileMap, $relativePath, &$errors) {
                $text = $matches[1];
                $link = $matches[2];

                // Skip external links, anchors, and mailto
                if (Str::startsWith($link, ['http', 'https', '#', 'mailto:'])) {
                    return $matches[0]; // No change
                }

                // Remove anchor from link target for file lookup
                $anchorPart = '';
                if (str_contains($link, '#')) {
                    $parts = explode('#', $link, 2);
                    $link = $parts[0];
                    $anchorPart = '#' . $parts[1]; // We can't really map anchors inside files easily in single-page doc yet without parsing headers. Ignoring for now.
                }

                // Resolve absolute path of the target
                $currentDir = dirname($file->getPathname());
                $absoluteTarget = realpath($currentDir . '/' . $link);

                if (!$absoluteTarget || !File::exists($absoluteTarget)) {
                    // Try relative to docs root as fallback? No, standard md is relative to file.
                    $this->error("  [Broken Link] in $relativePath: $link");
                    $errors++;
                    return $matches[0];
                }

                // Get relative path to look up in map
                $targetRelPath = $this->getRelativePath($docsPath, $absoluteTarget);

                if (isset($fileMap[$targetRelPath])) {
                    $slug = $fileMap[$targetRelPath];
                    return "[$text](#$slug)"; // Rewrite to internal anchor
                } else {
                    // Internal file exists but wasn't in mdFiles? (e.g. image)
                    // If image, we should probably check if it's ![]()... but this regex captures []() so it catches images too if they match syntax.
                    // But usually images are ![alt](url).
                    return $matches[0];
                }

            }, $content);

            if (!$checkOnly) {
                if ($llmMode) {
                    $compiledContent .= "File: $relativePath\n";
                    $compiledContent .= str_repeat("=", 40) . "\n";
                    $compiledContent .= trim($content) . "\n\n";
                    $compiledContent .= str_repeat("-", 40) . "\n\n";
                } else {
                    $html = Str::markdown($content);
                    $id = $fileMap[$relativePath];
                    $title = $this->extractTitle($content) ?? $relativePath;
                    $toc[$id] = $title;

                    $compiledContent .= "<section id='$id' class='doc-section'>\n";
                    $compiledContent .= "<div class='file-header'>File: $relativePath</div>\n";
                    $compiledContent .= $html;
                    $compiledContent .= "</section>\n<hr>\n";
                }
            }
        }

        if ($errors > 0) {
            $this->error("Found $errors broken links.");
            if ($checkOnly)
                return 1;
        } else {
            $this->info("No broken links found.");
        }

        if (!$checkOnly) {
            $finalHtml = $llmMode ? $compiledContent : $this->wrapHtml($toc, $compiledContent);
            File::put(base_path($outputPath), $finalHtml);
            $this->info("Documentation compiled to " . base_path($outputPath));
            if (!$llmMode) {
                $this->info("You can view it at: " . url(basename($outputPath)));
            }
        }

        return 0;
    }

    private function getRelativePath($root, $path)
    {
        return ltrim(substr($path, strlen($root)), '/');
    }

    private function extractTitle($content)
    {
        if (preg_match('/^#\s+(.+)$/m', $content, $matches)) {
            return trim($matches[1]);
        }
        return null;
    }

    private function wrapHtml($toc, $content)
    {
        $tocHtml = "<ul>";
        foreach ($toc as $id => $title) {
            $tocHtml .= "<li><a href='#$id'>$title</a></li>";
        }
        $tocHtml .= "</ul>";

        // Simple CSS
        $css = "
        <style>
            body { font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Oxygen, Ubuntu, Cantarell, sans-serif; line-height: 1.6; max-width: 1400px; margin: 0 auto; display: flex; color: #333; }
            nav { width: 300px; padding: 20px; border-right: 1px solid #eee; position: sticky; top: 0; height: 100vh; overflow-y: auto; background: #f9f9f9; flex-shrink: 0; }
            main { flex: 1; padding: 40px; max-width: 900px; }
            a { color: #007bff; text-decoration: none; }
            a:hover { text-decoration: underline; }
            pre { background: #f4f4f4; padding: 15px; border-radius: 5px; overflow-x: auto; }
            code { background: #f4f4f4; padding: 2px 5px; border-radius: 3px; font-family: monospace; }
            h1, h2, h3 { color: #111; margin-top: 1.5em; }
            h1 { margin-top: 0; border-bottom: 2px solid #eee; padding-bottom: 10px; }
            hr { border: 0; border-top: 1px solid #eee; margin: 60px 0; }
            .file-header { font-size: 0.7em; color: #999; margin-bottom: 10px; text-transform: uppercase; letter-spacing: 1px; font-weight: bold; }
            table { width: 100%; border-collapse: collapse; margin: 20px 0; }
            th, td { border: 1px solid #ddd; padding: 8px; text-align: left; }
            th { background-color: #f2f2f2; }
            blockquote { border-left: 4px solid #ddd; padding-left: 15px; color: #666; margin: 20px 0; }
            img { max-width: 100%; height: auto; border-radius: 5px; box-shadow: 0 2px 5px rgba(0,0,0,0.1); }
        </style>
        ";

        return "<!DOCTYPE html>
        <html>
        <head>
            <title>Project Documentation</title>
            <meta charset='utf-8'>
            <meta name='viewport' content='width=device-width, initial-scale=1'>
            $css
        </head>
        <body>
            <nav>
                <h3>Contents</h3>
                $tocHtml
            </nav>
            <main>
                $content
            </main>
        </body>
        </html>";
    }
}
