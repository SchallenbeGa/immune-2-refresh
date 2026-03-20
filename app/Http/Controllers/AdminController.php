<?php

namespace App\Http\Controllers;

use App\Domains\Arcade\Models\Level;
use App\Domains\Arcade\Models\Word;
use App\Domains\Commerce\Models\Order;
use App\Domains\Identity\Models\SSOProvider;
use App\Domains\Identity\Models\User;
use App\Domains\Arcade\Models\UserProgress;
use App\Domains\Intelligence\Models\ChatMessage;
use App\Domains\Intelligence\Models\Conversation;
use App\Domains\Platform\Models\PerformanceMetric;
use App\Domains\Platform\Models\Visit;
use App\Domains\Publishing\Models\Article;
use App\Domains\Publishing\Models\AudioFile;
use App\Domains\Publishing\Models\Comment;
use App\Domains\Publishing\Models\Language;
use App\Domains\Publishing\Models\Tag;
use App\Domains\Publishing\Models\Theme;

use App\Services\StaticExportService;
use Illuminate\Http\Request as HttpRequest;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class AdminController extends Controller
{
    protected $models = [
        'languages' => Language::class,
        'users' => User::class,
        'visits' => Visit::class,
        'sso_providers' => SSOProvider::class,
        'performance_metrics' => PerformanceMetric::class,
        'articles' => Article::class,
        'chat_messages' => ChatMessage::class,
        'theme' => Theme::class,
        'orders' => Order::class,
        'conversations' => Conversation::class,

        'audiofiles' => AudioFile::class,
        'comments' => Comment::class,
        'tags' => Tag::class,
        'words' => Word::class,
        'levels' => Level::class,
        'user_progress' => UserProgress::class,
    ];

    public function index()
    {
        $cacheKey = 'admin_dashboard_index';
        $cacheTtl = 5; // minutes

        $data = Cache::remember($cacheKey, $cacheTtl, function () {

            // ----------------------
            // Routes performance metrics
            // ----------------------
            $routes = DB::table('performance_metrics')
                ->selectRaw('
                    route,
                    COUNT(*) as hits,
                    ROUND(AVG(duration_ms),2) as avg_duration,
                    ROUND(MAX(duration_ms),2) as max_duration,
                    ROUND(AVG(memory_mb),2) as avg_memory,
                    ROUND(AVG(total_query_time_ms),2) as avg_db_time
                ')
                ->groupBy('route')
                ->orderByDesc('avg_duration')
                ->limit(10)
                ->get();

            // ----------------------
            // Git Information
            // ----------------------
            $repoPath = base_path();
            $gitInfo = $this->getGitInfo($repoPath);

            // ----------------------
            // Error Log Analysis
            // ----------------------
            $logPath = storage_path('logs/laravel.log');
            $errors = [];
            if (file_exists($logPath)) {
                foreach ($this->tailFile($logPath, 100) as $line) {
                    if (stripos($line, 'error') !== false) {
                        $errors[] = trim($line);
                    }
                }
            }

            // ----------------------
            // Environment / Status
            // ----------------------
            $status = [
                'php_version' => phpversion(),
                'laravel_version' => app()->version(),
                'app_env' => config('app.env'),
                'debug_mode' => config('app.debug') ? 'ON' : 'OFF',
                'memory_usage' => round(memory_get_usage(true) / 1024 / 1024, 2) . ' MB',
                'disk_free' => round(disk_free_space(base_path()) / 1024 / 1024, 2) . ' MB',
            ];

            // ----------------------
            // Optional: Test Page Status
            // ----------------------
            $tests = [
                'routes' => route('home') ? 'OK' : 'FAIL',
            ];

            return compact('routes', 'gitInfo', 'errors', 'status', 'tests');
        });

        // Recent Sessions (Dynamic & Sorted)
        $sort = request('sort', 'created_at');
        $direction = request('direction', 'desc');

        // Whitelist sortable columns
        $allowedSorts = ['session_id', 'country', 'duration', 'last_activity_at', 'created_at', 'device_type'];
        if (!in_array($sort, $allowedSorts)) {
            $sort = 'created_at';
        }
        $direction = $direction === 'asc' ? 'asc' : 'desc';

        // Filter by country
        $countryObj = \App\Domains\Platform\Models\SessionRecording::query();
        if (request()->has('country') && request('country') != '') {
            $countryObj->where('country', request('country'));
        }
        $recentRecordings = $countryObj->orderBy($sort, $direction)->paginate(20);

        // Get list of unique countries for dropdown
        $countries = \App\Domains\Platform\Models\SessionRecording::select('country')
            ->whereNotNull('country')
            ->distinct()
            ->orderBy('country')
            ->pluck('country');

        $data['recentRecordings'] = $recentRecordings;
        $data['countries'] = $countries; // Pass to view

        // ----------------------
        // Storage Files (Videos)
        // ----------------------
        $videoFiles = [];
        $files = \Illuminate\Support\Facades\Storage::disk('public')->files('videos');
        foreach ($files as $file) {
            $videoFiles[] = [
                'name' => basename($file),
                'path' => $file,
                'size' => \Illuminate\Support\Facades\Storage::disk('public')->size($file),
                'last_modified' => \Illuminate\Support\Facades\Storage::disk('public')->lastModified($file),
            ];
        }
        // Sort by last modified desc
        usort($videoFiles, function ($a, $b) {
            return $b['last_modified'] <=> $a['last_modified'];
        });
        $data['storageFiles'] = $videoFiles;

        // ----------------------
        // Utility Workflows
        // ----------------------
        $utilityWorkflows = \App\Domains\Intelligence\Models\Workflow::where('type', 'utility')
            ->where('is_active', true)
            ->get()
            ->groupBy('group'); // Group by optional group field

        return view('administration.activity', array_merge($data, [
            'nav_active' => 'dashboard',
            'navbar_active' => 'administration',
            'page_title' => text('admin_page_title', 'admin —'),
            // Pass sort params to view
            'currentSort' => $sort,
            'currentDirection' => $direction,
            'utilityWorkflows' => $utilityWorkflows,
        ]));


    }

    protected function getGitInfo(string $repoPath)
    {
        $cacheKey = 'admin_dashboard_git_info';
        $cacheTtl = 60; // minutes

        return Cache::remember($cacheKey, $cacheTtl, function () use ($repoPath) {

            $gitInfo = [
                'latestCommit' => null,
                'commits' => [],
                'branches' => [],
                'contributors' => [],
                'commitsPerDay' => [],
                'githubRepo' => null,
            ];

            if (!is_dir($repoPath . '/.git')) {
                return $gitInfo;
            }

            // Latest commit
            $gitInfo['latestCommit'] = trim(shell_exec("cd {$repoPath} && git log -1 --pretty=format:'%h - %s (%ci)'"));

            // Last 10 commits
            $gitInfo['commits'] = explode("\n", trim(shell_exec("cd {$repoPath} && git log -10 --pretty=format:'%h - %s (%ci)'")));

            // Branches
            $gitInfo['branches'] = explode("\n", trim(shell_exec("cd {$repoPath} && git branch -a")));

            // Contributors
            $contributorsRaw = shell_exec("cd {$repoPath} && git shortlog -sn --all");
            foreach (explode("\n", trim($contributorsRaw)) as $line) {
                if ($line) {
                    preg_match('/\s*(\d+)\s+(.*)/', $line, $matches);
                    $gitInfo['contributors'][] = [
                        'commits' => $matches[1] ?? 0,
                        'name' => $matches[2] ?? 'Unknown',
                    ];
                }
            }

            // Commits per day (last 30 days)
            $commitsPerDayRaw = shell_exec("cd {$repoPath} && git log --since='30 days ago' --date=short --pretty=format:'%ad'");
            $commitsPerDay = [];
            foreach (explode("\n", trim($commitsPerDayRaw)) as $date) {
                $commitsPerDay[$date] = ($commitsPerDay[$date] ?? 0) + 1;
            }
            $gitInfo['commitsPerDay'] = $commitsPerDay;

            // GitHub repo URL
            $githubRepo = trim(shell_exec("cd {$repoPath} && git config --get remote.origin.url"));
            if (strpos($githubRepo, 'git@') === 0) {
                $githubRepo = str_replace(['git@', ':'], ['https://', '/'], $githubRepo);
            }
            $gitInfo['githubRepo'] = $githubRepo;

            return $gitInfo;
        });
    }

    public function index_c()
    {
        $models = array_keys($this->models);
        $recentRecordings = \App\Domains\Platform\Models\SessionRecording::latest()->take(5)->get();

        return view('administration.index', [
            'nav_active' => 'dashboard',
            'navbar_active' => 'administration',
            'models' => $models,
            'page_title' => text('admin_page_title', 'admin —'),
            'recentRecordings' => $recentRecordings,
        ]);
    }

    /**
     * Get last N lines from a file without loading the whole file
     */
    private function tailFile($filepath, $lines = 100)
    {
        $f = fopen($filepath, 'rb');
        if (!$f) {
            return [];
        }

        $buffer = '';
        $chunksize = 4096;
        fseek($f, 0, SEEK_END);
        $pos = ftell($f);
        $linecount = 0;
        $output = [];

        while ($pos > 0 && $linecount < $lines) {
            $read = ($pos - $chunksize > 0) ? $chunksize : $pos;
            $pos -= $read;
            fseek($f, $pos);
            $buffer = fread($f, $read) . $buffer;
            $linecount = substr_count($buffer, "\n");
        }

        $allLines = explode("\n", $buffer);

        return array_slice($allLines, -$lines);
    }

    public function index_text()
    {
        $models = array_keys($this->models);

        return view('administration.dashboard', [
            'models' => $models,
            'navbar_active' => 'administration',
            'page_title' => text('admin_page_title', 'admin —'),
        ]);
    }

    public function index_stat()
    {
        $models = array_keys($this->models);

        return view('administration.stat', [
            'models' => $models,
            'nav_active' => 'stat',
            'navbar_active' => 'administration',
            'page_title' => text('admin_page_title', 'admin stat —'),
        ]);
    }

    public function modelStats($model)
    {
        $class = $this->getModelClass($model);
        $total = $class::count();
        $today = $class::whereDate('created_at', now()->toDateString())->count();
        $week = $class::whereBetween('created_at', [now()->startOfWeek(), now()])->count();
        $month = $class::whereMonth('created_at', now()->month)->count();

        $percent_today = $total > 0 ? round(($today / $total) * 100, 1) : 0;

        $data = [
            'total' => $total,
            'today' => $today,
            'week' => $week,
            'month' => $month,
            'percent_today' => $percent_today,
        ];

        return view('administration.partials.model-stats', compact('model', 'data'));
    }

    protected function getModelClass($model)
    {
        if (!isset($this->models[$model])) {
            abort(404, 'Model not found.');
        }

        return $this->models[$model];
    }

    public function list(HttpRequest $request, $model)
    {
        $class = $this->getModelClass($model);
        $query = $class::query();

        // Specific Logic for Articles: Hide 'Page' types (like Home)
        if ($model === 'articles') {
            $query->where('type', 'post');
        }

        $columns = Schema::getColumnListing((new $class)->getTable());

        $this->applyFilters($query, $request, $class);

        // Default sort by latest if no sort provided
        if (!$request->filled('sort')) {
            $query->latest();
        }

        $items = $query->paginate(10);
        $nav_active = 'dashboard';

        return view('administration.list', compact('items', 'nav_active', 'model', 'columns'));
    }

    public function create($model)
    {
        $class = $this->getModelClass($model);
        $columns = Schema::getColumnListing((new $class)->getTable());

        return view('administration.create', compact('model', 'columns'));
    }

    public function store(HttpRequest $request, $model)
    {
        $class = $this->getModelClass($model);
        $class::create($request->except('_token'));

        return redirect()->route('admin.list', $model)->with('success', "$model created successfully.");
    }

    public function edit($model, $id)
    {
        $class = $this->getModelClass($model);
        $item = $class::findOrFail($id);
        $columns = Schema::getColumnListing((new $class)->getTable());

        return view('administration.edit', compact('model', 'item', 'columns'));
    }

    public function update(HttpRequest $request, $model, $id)
    {
        $class = $this->getModelClass($model);
        $item = $class::findOrFail($id);
        $item->update($request->except(['_token', '_method']));

        return redirect()->route('admin.list', $model)->with('success', "$model updated successfully.");
    }

    public function destroy($model, $id)
    {
        $class = $this->getModelClass($model);
        $item = $class::findOrFail($id);
        $item->delete();

        return redirect()->route('admin.list', $model)->with('success', "$model updated successfully.");
    }

    public function bulkDestroy(HttpRequest $request, $model)
    {
        $class = $this->getModelClass($model);
        $ids = explode(',', $request->input('ids'));

        $class::whereIn('id', $ids)->delete();

        return redirect()->route('admin.list', $model)->with('success', "$model(s) deleted successfully.");
    }

    public function export(HttpRequest $request, $model)
    {
        $class = $this->getModelClass($model);
        $query = $class::query();

        // Apply filters
        $this->applyFilters($query, $request, $class);

        // If exporting only current page
        if ($request->has('page_only') && $request->page_only == 'true') {
            $items = $query->paginate(10); // Match the pagination of the list view
            $items = $items->items();
        } else {
            $items = $query->get();
        }

        $columns = Schema::getColumnListing((new $class)->getTable());

        $callback = function () use ($items, $columns) {
            $file = fopen('php://output', 'w');
            fputcsv($file, $columns);

            foreach ($items as $item) {
                $row = [];
                foreach ($columns as $col) {
                    $row[] = $item->$col;
                }
                fputcsv($file, $row);
            }

            fclose($file);
        };

        return response()->stream($callback, 200, [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => "attachment; filename=$model-" . date('Y-m-d') . '.csv',
            'Pragma' => 'no-cache',
            'Cache-Control' => 'must-revalidate, post-check=0, pre-check=0',
            'Expires' => '0',
        ]);
    }

    protected function applyFilters($query, $request, $class)
    {
        $columns = Schema::getColumnListing((new $class)->getTable());

        if ($request->filled('search')) {
            $search = $request->search;

            $query->where(function ($q) use ($columns, $search, $class) {
                foreach ($columns as $col) {
                    if (
                        in_array($col, (new $class)->getCasts()) &&
                        in_array((new $class)->getCasts()[$col], ['array', 'json', 'object'])
                    ) {
                        $q->orWhereRaw("JSON_EXTRACT($col, '$') LIKE ?", ["%{$search}%"]);
                    } else {
                        $q->orWhere($col, 'LIKE', "%{$search}%");
                    }
                }
            });
        }

        if ($request->filled('filter_col') && $request->filled('filter_val')) {
            $query->where($request->filter_col, $request->filter_val);
        }

        if ($request->filled('sort') && in_array($request->sort, $columns)) {
            $direction = $request->direction === 'desc' ? 'desc' : 'asc';
            $query->orderBy($request->sort, $direction);
        }
    }

    public function writeArticle()
    {
        // Minimal data needed
        // Minimal data needed
        $sections = \App\Domains\Publishing\Models\Section::with('notebook')->get();
        // Content Types
        $types = [
            'post' => 'Article (Blog Post)',
            'page' => 'Page (Static Content)',
            'product' => 'Product (Commerce)',
            'docs' => 'Documentation',
        ];

        return view('administration.articles.write', compact('sections', 'types'));
    }

    public function storeArticle(HttpRequest $request)
    {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'slug' => 'required|string|max:255', // Removed unique check for draft simplicity or needs robust check? Let's keep unique
            'section_id' => 'nullable|exists:sections,id',
            'description' => 'nullable|string',
            'type' => 'required|string|in:post,page,product,docs',
            'price' => 'nullable|numeric|min:0',
            'sku' => 'nullable|string|max:100',
        ]);

        return DB::transaction(function () use ($validated) {
            // 1. Create Article Wrapper
            $article = Article::create([
                'user_id' => auth()->id(),
                'section_id' => $validated['section_id'] ?? null,
                'is_public' => false, // Draft by default
                'position' => 0,
                'type' => $validated['type'],
                'price' => $validated['price'] ?? null,
                'sku' => $validated['sku'] ?? null,
            ]);

            // 2. Create Translation (Content)
            $translation = $article->translations()->create([
                'lang' => 'en', // Default language
                'slug' => $validated['slug'],
                'title' => $validated['title'],
                'description' => $validated['description'] ?? '',
                'body' => '<p>Start writing...</p>', // Placeholder
                'content' => json_encode([['type' => 'paragraph', 'content' => 'Start writing...']]), // Init block
            ]);

            return redirect()->route('admin.article.edit', $article->id);
        });
    }

    public function pages()
    {
        $items = Article::where('type', 'page')->with('translations')->paginate(10);
        $nav_active = 'pages'; // For sidebar highlight

        return view('administration.pages.index', compact('items', 'nav_active'));
    }

    public function products()
    {
        $items = Article::where('type', 'product')->with('translations')->paginate(10);
        $nav_active = 'products';

        return view('administration.products.index', compact('items', 'nav_active'));
    }

    public function createPage()
    {
        // Simple page creation - maybe redirect to a specific wizard or just create draft?
        // For now, let's just create a draft named "New Page" and redirect to editor
        $article = Article::create([
            'user_id' => auth()->id(),
            'is_public' => false,
            'type' => 'page',
            'position' => 0,
        ]);

        $article->translations()->create([
            'lang' => 'en',
            'slug' => 'p-' . uniqid(),
            'title' => 'New Page',
            'content' => json_encode([
                [
                    'type' => 'section',
                    'props' => ['padding' => 'py-16', 'width' => 'container', 'background' => 'bg-white'],
                    'content' => [
                        ['type' => 'header', 'props' => ['level' => 'h1', 'content' => 'New Page']],
                    ],
                ],
            ]),
        ]);

        return redirect()->route('admin.article.edit', $article->id);
    }

    public function editArticle($id)
    {
        $article = Article::with('translations')->findOrFail($id);
        $sections = \App\Domains\Publishing\Models\Section::with('notebook')->get();
        // Assuming 'en' for now, or fallback
        $translation = $article->translations->firstWhere('lang', 'en')
            ?? $article->translations->first();

        // Content Types
        $types = [
            'post' => 'Article (Blog Post)',
            'page' => 'Page (Static Content)',
            'product' => 'Product (Commerce)',
            'docs' => 'Documentation',
        ];

        return view('administration.articles.edit', compact('article', 'sections', 'translation', 'types'));
    }

    public function updateArticle(HttpRequest $request, $id)
    {
        $article = Article::findOrFail($id);

        $validated = $request->validate([
            'title' => 'required|string|max:255',
            // Unique slug ignoring current translation id if possible, but complex with translations.
            // For now, simple unique check might fail if not changed. Let's allow same slug if it belongs to this article.
            'slug' => 'required|string|max:255',
            'section_id' => 'nullable|exists:sections,id',
            'description' => 'nullable|string',
            'type' => 'required|string|in:post,page,product,docs',
            'price' => 'nullable|numeric|min:0',
            'sku' => 'nullable|string|max:100',
        ]);

        return DB::transaction(function () use ($article, $validated) {
            // 1. Update Article
            $article->update([
                'section_id' => $validated['section_id'] ?? null,
                'type' => $validated['type'],
                'price' => $validated['price'] ?? null,
                'sku' => $validated['sku'] ?? null,
            ]);

            // 2. Update Translation (en)
            // Use updateOrCreate to ensure we have a translation row
            $article->translations()->updateOrCreate(
                ['lang' => 'en'], // Search condition
                [
                    'title' => $validated['title'],
                    'slug' => $validated['slug'],
                    'description' => $validated['description'] ?? '',
                    // maintain existing body/content if updating
                ]
            );

            return redirect()->route('admin.list', 'articles')
                ->with('success', 'Article meta updated successfully.');
        });
    }

    public function exportSite(StaticExportService $exporter)
    {
        try {
            $zipPath = $exporter->export();

            return response()->download($zipPath, 'website-' . date('Y-m-d') . '.zip')->deleteFileAfterSend(true);
        } catch (\Exception $e) {
            return redirect()->back()->with('error', 'Export failed: ' . $e->getMessage());
        }
    }

    public function agents()
    {
        // Fetch websites to build agents for
        $websites = \App\Domains\Publishing\Models\Website::all();

        // Fetch standalone workflows for the current user
        $workflows = \App\Domains\Intelligence\Models\Workflow::where('user_id', auth()->id())
            ->whereNull('website_id')
            ->latest()
            ->get();

        return view('administration.agents', [
            'websites' => $websites,
            'workflows' => $workflows,
            'nav_active' => 'agents',
            'navbar_active' => 'administration',
            'page_title' => text('admin_page_title', 'AI Agents —'),
        ]);
    }

    public function downloadFile(HttpRequest $request)
    {
        $filename = $request->query('file');
        if (!$filename)
            abort(404);

        $path = 'videos/' . $filename;
        if (!\Illuminate\Support\Facades\Storage::disk('public')->exists($path)) {
            abort(404);
        }

        return \Illuminate\Support\Facades\Storage::disk('public')->download($path);
    }

    public function deleteFile(HttpRequest $request)
    {
        // Check if bulk delete (multiple files)
        if ($request->has('files')) {
            $filenames = array_filter(explode(',', $request->input('files')));

            if (empty($filenames)) {
                return back()->with('error', 'No files selected.');
            }

            $deletedCount = 0;
            foreach ($filenames as $filename) {
                $path = 'videos/' . $filename;
                if (\Illuminate\Support\Facades\Storage::disk('public')->exists($path)) {
                    \Illuminate\Support\Facades\Storage::disk('public')->delete($path);
                    $deletedCount++;
                }
            }

            if ($deletedCount > 0) {
                return back()->with('success', $deletedCount . ' file(s) deleted successfully.');
            }

            return back()->with('error', 'No files were found to delete.');
        }

        // Single file delete
        $filename = $request->input('file');
        if (!$filename)
            abort(404);

        $path = 'videos/' . $filename;
        if (\Illuminate\Support\Facades\Storage::disk('public')->exists($path)) {
            \Illuminate\Support\Facades\Storage::disk('public')->delete($path);
            return back()->with('success', 'File deleted successfully.');
        }

        return back()->with('error', 'File not found.');
    }

    public function seedArticles(HttpRequest $request)
    {
        try {
            //Generate unique job ID for progress tracking
            $jobId = \App\Services\ImportProgressTracker::generateJobId();
            session(['import_job_id' => $jobId]);

            $filePath = null;

            // Check if user uploaded a custom articles.json file
            if ($request->input('source') === 'upload' && $request->hasFile('file')) {
                $request->validate([
                    'file' => 'required|file|mimes:json|max:10240', // Max 10MB
                ]);

                // Store and validate uploaded file
                $file = $request->file('file');
                $content = file_get_contents($file->getRealPath());
                $json = json_decode($content, true);

                if (json_last_error() !== JSON_ERROR_NONE) {
                    session()->forget('import_job_id');
                    return back()->with('error', 'Invalid JSON file: ' . json_last_error_msg());
                }

                // Copy to expected location temporarily
                $filePath = base_path('articles.json.temp');
                file_put_contents($filePath, $content);

                \Artisan::call('import:article', ['--file' => $filePath]);
            } else {
                // For now, if no file is uploaded, fallback to the hardcoded seeder
                \Artisan::call('db:seed', ['--class' => 'Database\\Seeders\\ArticleSeeder']);
            }

            // Clean up temporary file
            if ($filePath && file_exists($filePath)) {
                unlink($filePath);
            }

            session()->forget('import_job_id');

            if ($request->expectsJson() || $request->ajax()) {
                return response()->json([
                    'success' => true,
                    'jobId' => $jobId,
                    'message' => 'Articles imported successfully!'
                ]);
            }

            return back()->with('success', 'Articles imported successfully!');
        } catch (\Exception $e) {
            // Clean up on error
            if (isset($filePath) && $filePath && file_exists($filePath)) {
                unlink($filePath);
            }

            session()->forget('import_job_id');

            if ($request->expectsJson() || $request->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Import failed: ' . $e->getMessage()
                ], 500);
            }

            return back()->with('error', 'Import failed: ' . $e->getMessage());
        }
    }

    public function seedWords(HttpRequest $request)
    {
        try {
            // Generate unique job ID for progress tracking
            $jobId = \App\Services\ImportProgressTracker::generateJobId();
            session(['import_job_id' => $jobId]);

            $filePath = null;

            // Check if user uploaded a custom words.json file
            if ($request->input('source') === 'upload' && $request->hasFile('file')) {
                $request->validate([
                    'file' => 'required|file|mimes:json|max:10240', // Max 10MB
                ]);

                // Store and validate uploaded file
                $file = $request->file('file');
                $content = file_get_contents($file->getRealPath());
                $json = json_decode($content, true);

                if (json_last_error() !== JSON_ERROR_NONE) {
                    session()->forget('import_job_id');
                    return back()->with('error', 'Invalid JSON file: ' . json_last_error_msg());
                }

                // Copy to expected location temporarily
                $filePath = base_path('words.json.temp');
                file_put_contents($filePath, $content);
            }

            \Artisan::call('db:seed', ['--class' => 'Database\\Seeders\\WordSeeder']);

            // Clean up temporary file
            if ($filePath && file_exists($filePath)) {
                unlink($filePath);
            }

            session()->forget('import_job_id');

            if ($request->expectsJson() || $request->ajax()) {
                return response()->json([
                    'success' => true,
                    'jobId' => $jobId,
                    'message' => 'Words and levels imported successfully!'
                ]);
            }

            return back()->with('success', 'Words and levels imported successfully!');
        } catch (\Exception $e) {
            // Clean up on error
            if (isset($filePath) && $filePath && file_exists($filePath)) {
                unlink($filePath);
            }

            session()->forget('import_job_id');

            if ($request->expectsJson() || $request->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Import failed: ' . $e->getMessage()
                ], 500);
            }

            return back()->with('error', 'Import failed: ' . $e->getMessage());
        }
    }

    public function bulkDestroyPages(HttpRequest $request)
    {
        $validated = $request->validate([
            'ids' => 'required|string',
        ]);

        $ids = array_filter(explode(',', $validated['ids']));

        if (empty($ids)) {
            return back()->with('error', 'No pages selected.');
        }

        Article::whereIn('id', $ids)->where('type', 'page')->delete();

        return back()->with('success', count($ids) . ' page(s) deleted successfully.');
    }

    public function bulkDestroyProducts(HttpRequest $request)
    {
        $validated = $request->validate([
            'ids' => 'required|string',
        ]);

        $ids = array_filter(explode(',', $validated['ids']));

        if (empty($ids)) {
            return back()->with('error', 'No products selected.');
        }

        Article::whereIn('id', $ids)->where('type', 'product')->delete();

        return back()->with('success', count($ids) . ' product(s) deleted successfully.');
    }

    public function importProgress(HttpRequest $request, string $jobId)
    {
        $progress = \App\Services\ImportProgressTracker::get($jobId);

        if (!$progress) {
            return response()->json([
                'percent' => 0,
                'message' => 'Initializing...',
                'completed' => false,
            ]);
        }

        return response()->json($progress);
    }

    public function getActiveImports(HttpRequest $request)
    {
        $activeImports = \App\Services\ImportProgressTracker::getActiveImports();

        return response()->json([
            'active' => $activeImports,
        ]);
    }
}
