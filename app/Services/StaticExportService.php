<?php

namespace App\Services;

use App\Domains\Publishing\Models\Article;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\View;
use ZipArchive;

class StaticExportService
{
    protected $exportPath;

    protected $publicPath;

    public function __construct()
    {
        $this->exportPath = storage_path('app/public/export');
        $this->publicPath = public_path();
    }

    public function export()
    {
        // 1. Prepare Directory
        $this->prepareDirectory();

        // 2. Copy Assets
        $this->copyAssets();

        // 3. Generate Pages
        $this->generatePages();

        // 4. Zip
        return $this->createZip();
    }

    protected function prepareDirectory()
    {
        if (File::exists($this->exportPath)) {
            File::deleteDirectory($this->exportPath);
        }
        File::makeDirectory($this->exportPath, 0755, true);
    }

    protected function copyAssets()
    {
        // Copy Build (Vite)
        if (File::exists($this->publicPath.'/build')) {
            File::copyDirectory($this->publicPath.'/build', $this->exportPath.'/build');
        }
        // Copy Assets
        if (File::exists($this->publicPath.'/assets')) {
            File::copyDirectory($this->publicPath.'/assets', $this->exportPath.'/assets');
        }
        // Copy Storage (Uploaded Images)
        if (File::exists($this->publicPath.'/storage')) {
            File::copyDirectory($this->publicPath.'/storage', $this->exportPath.'/storage');
        }
    }

    protected function generatePages()
    {
        // 1. Home Page
        $this->saveHtml('/', 'index.html');

        // 2. Shop Index
        $this->saveHtml('/shop', 'shop/index.html');

        // 3. All Public Articles & Pages
        $articles = Article::where('is_public', true)->with('translations')->get();

        foreach ($articles as $article) {
            $trans = $article->translations->first(); // Default lang
            if ($trans && $trans->slug !== 'home') {
                $path = $trans->slug.'/index.html';
                // Pass route to internal renderer or simulate request?
                // Simulating request is hard. We'll use the View logic directly.
                // But View logic is in Controllers. Duplicating it here is messy.
                // Better approach: Internal Request Dispatch or Shared Logic.
                // For "0 Code" simplicity, I will instantiate the controller method logic here or
                // use a helper to fetch the view content.

                // Hack: We'll construct the view data manually for now as it's cleaner than internal HTTP calls.
                $view = $this->renderArticleView($article, $trans);
                $this->saveContent($path, $view);

                // Also save detailed product pages
                if ($article->type === 'product') {
                    // Products might be at root /slug, same as above.
                }
            }
        }
    }

    // Simulate Route rendering
    protected function saveHtml($route, $filename)
    {
        // This is tricky without executing the full HTTP stack.
        // We will try to execute an internal request.
        $request = \Illuminate\Http\Request::create($route, 'GET');
        $response = app()->handle($request);
        $content = $response->getContent();

        $this->saveContent($filename, $content);
    }

    protected function renderArticleView($article, $translation)
    {
        // Based on ArticleController logic
        $view = 'articles.detail';
        if ($article->type === 'page') {
            $view = 'pages.show';
        }
        if ($article->type === 'product') {
            $view = 'products.show';
        }
        if ($article->type === 'docs') {
            $view = 'docs.show';
        }

        return View::make($view, [
            'article' => $article,
            'translation' => $translation,
            'page_title' => $translation->title.' —',
            'navbar_active' => $translation->slug,
            'is_favorited' => false,
            'comments' => [],
            'favorite_count' => 0,
        ])->render();
    }

    protected function saveContent($path, $content)
    {
        $fullPath = $this->exportPath.'/'.$path;
        $dir = dirname($fullPath);
        if (! File::exists($dir)) {
            File::makeDirectory($dir, 0755, true);
        }

        // Basic rewrite to make assets relative?
        // Replace 'http://localhost/build' with '/build' (already is usually).
        // If we want file:// support, we need './' but that breaks deep links.
        // We assume web server root.

        File::put($fullPath, $content);
    }

    protected function createZip()
    {
        $zipFile = storage_path('app/public/website.zip');
        if (File::exists($zipFile)) {
            File::delete($zipFile);
        }

        $zip = new ZipArchive;
        if ($zip->open($zipFile, ZipArchive::CREATE) === true) {
            $files = File::allFiles($this->exportPath);
            foreach ($files as $file) {
                $relativePath = $file->getRelativePathname();
                $zip->addFile($file->getRealPath(), $relativePath);
            }
            $zip->close();
        }

        return $zipFile;
    }
}
