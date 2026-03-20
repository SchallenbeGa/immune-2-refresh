<?php

namespace App\Http\Controllers\Admin;

use App\Domains\Dev\Models\CodeReview;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Symfony\Component\Finder\Finder;

class CodeReviewController extends Controller
{
    public function index()
    {
        return view('administration.code-review.index', [
            'page_title' => 'CodeTok',
        ]);
    }

    public function fetch(Request $request)
    {
        // 0. Load Specific Review if Requested
        if ($request->has('review_id')) {
            $review = CodeReview::findOrFail($request->review_id);
            // Read file content
            if (!File::exists(base_path($review->file_path))) {
                return response()->json(['error' => 'File not found'], 404);
            }
            $content = File::get(base_path($review->file_path));
            $lines = explode("\n", $content);
            $totalLines = count($lines);

            // Extract lines
            $chunkContent = array_slice($lines, $review->start_line - 1, $review->end_line - $review->start_line + 1);
            $code = implode("\n", $chunkContent);

            return response()->json([
                'file_path' => $review->file_path,
                'start_line' => $review->start_line,
                'end_line' => $review->end_line,
                'language' => $this->detectLanguage($review->file_path),
                'code' => $code,
                'total_lines' => $totalLines,
                'review' => $review
            ]);
        }

        // 1. Define target directories
        $targets = [
            app_path(),
            resource_path('js'),
            base_path('routes'),
        ];

        // 2. Find eligible files
        // Use Finder to filter by extension and ignore unnecessary folders
        $finder = new Finder();
        $finder->files()
            ->in($targets)
            ->name(['*.php', '*.js', '*.vue', '*.css']) // Add more extensions if needed
            ->notName('*.blade.php')
            ->exclude(['node_modules', 'vendor', 'storage', 'public']);

        // Convert iterator to array to pick random. 
        // Note: iterator_to_array with false preserves keys as paths, but we just want values for array_rand
        $files = iterator_to_array($finder, false);

        if (empty($files)) {
            return response()->json(['error' => 'No files found'], 404);
        }

        // Pick random file
        $randomFile = $files[array_rand($files)];

        $relativePath = str_replace(base_path() . '/', '', $randomFile->getRealPath());

        // 3. Read File and Chunk
        $content = File::get($randomFile->getRealPath());
        $lines = explode("\n", $content);
        $totalLines = count($lines);

        // Simple chunking: pick a random start line
        // Aim for 30-50 lines
        $chunkSize = 40;

        // Ensure we don't pick a start line that's too close to the end
        $maxStart = max(1, $totalLines - $chunkSize);
        $startLine = rand(1, $maxStart);
        $endLine = min($totalLines, $startLine + $chunkSize);

        $chunkContent = array_slice($lines, $startLine - 1, $chunkSize);
        $code = implode("\n", $chunkContent);

        // 4. Check for existing review
        $review = CodeReview::where('file_path', $relativePath)
            ->where(function ($q) use ($startLine, $endLine) {
                // Overlap logic: if review overlaps significantly
                $q->whereBetween('start_line', [$startLine, $endLine])
                    ->orWhereBetween('end_line', [$startLine, $endLine]);
            })
            ->first();

        // Detect language
        $lang = $this->detectLanguage($relativePath);

        return response()->json([
            'file_path' => $relativePath,
            'start_line' => $startLine,
            'end_line' => $endLine,
            'language' => $lang,
            'code' => $code,
            'total_lines' => $totalLines,
            'review' => $review
        ]);
    }

    public function list()
    {
        $pinned = CodeReview::where('user_id', auth()->id())
            ->where('is_pinned', true)
            ->latest()
            ->get(['id', 'file_path', 'start_line', 'end_line', 'comment', 'ai_response']);

        $commented = CodeReview::where('user_id', auth()->id())
            ->whereNotNull('comment')
            ->where('comment', '!=', '')
            ->latest()
            ->get(['id', 'file_path', 'start_line', 'end_line', 'comment', 'ai_response']);

        return response()->json([
            'pinned' => $pinned,
            'commented' => $commented
        ]);
    }

    private function detectLanguage($path)
    {
        $ext = pathinfo($path, PATHINFO_EXTENSION);
        return match ($ext) {
            'php' => 'php',
            'js', 'vue' => 'javascript',
            'css' => 'css',
            default => 'plaintext'
        };
    }

    public function store(Request $request)
    {
        // Relax validation for 'code' if we are just updating an existing review?
        // But we use 'file_path', 'start_line', 'end_line' to find it.
        // Let's require code for potential creation. Frontend must send it.
        $validated = $request->validate([
            'file_path' => 'required|string',
            'start_line' => 'required|integer',
            'end_line' => 'required|integer',
            'code' => 'required|string',
            'comment' => 'nullable|string',
            'is_pinned' => 'boolean'
        ]);

        $keys = [
            'user_id' => auth()->id(),
            'file_path' => $validated['file_path'],
            'start_line' => $validated['start_line'],
            'end_line' => $validated['end_line'],
        ];

        // Prepare values to update
        $values = ['content_hash' => md5($validated['code'])];

        // Only update comment if provided (allow unsetting if explicit null, but we usually omit it if no change)
        // If the request keys exist, update them.
        if (array_key_exists('comment', $validated)) {
            $values['comment'] = $validated['comment'];
        }

        if (array_key_exists('is_pinned', $validated)) {
            $values['is_pinned'] = $validated['is_pinned'];
        }

        $review = CodeReview::updateOrCreate($keys, $values);

        // Trigger AI if a comment was added and it's not empty
        if (!empty($validated['comment'])) {
            \App\Domains\Intelligence\Models\AiRequest::create([
                'type' => 'code_review_reply',
                'prompt' => [
                    'review_id' => $review->id,
                    'file_path' => $validated['file_path'],
                    'code' => $validated['code'],
                    'comment' => $validated['comment'],
                    'language' => $this->detectLanguage($validated['file_path']),
                ],
                'status' => 'pending',
                'user_id' => auth()->id(),
            ]);
        }

        return response()->json(['success' => true, 'review' => $review]);
    }
}
