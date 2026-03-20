<?php

namespace App\Http\Controllers\Admin;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Storage;

class AdminUtilityController
{
    public function importTranslations(Request $request)
    {
        try {
            $filePath = null;

            // Check if user uploaded a custom file
            if ($request->input('source') === 'upload' && $request->hasFile('file')) {
                $request->validate([
                    'file' => 'required|file|mimes:json|max:10240', // Max 10MB
                ]);

                // Store uploaded file temporarily
                $file = $request->file('file');
                $filePath = $file->store('uploads', 'local');

                // Validate JSON structure
                $content = Storage::disk('local')->get($filePath);
                $json = json_decode($content, true);

                if (json_last_error() !== JSON_ERROR_NONE) {
                    Storage::disk('local')->delete($filePath);
                    return response()->json([
                        'success' => false,
                        'message' => 'Invalid JSON file: ' . json_last_error_msg(),
                    ], 400);
                }

                // Copy to expected location temporarily
                $targetPath = base_path('translations.json.temp');
                file_put_contents($targetPath, $content);
                Storage::disk('local')->delete($filePath);
                $filePath = $targetPath;
            }

            $exitCode = Artisan::call('import:translations', $filePath ? ['--file' => $filePath] : []);

            // Clean up temporary file
            if ($filePath && file_exists($filePath)) {
                unlink($filePath);
            }

            if ($exitCode === 0) {
                return response()->json([
                    'success' => true,
                    'message' => 'Translations imported successfully!',
                ]);
            }

            return response()->json([
                'success' => false,
                'message' => 'Import failed. Check logs for details.',
            ], 500);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error: ' . $e->getMessage(),
            ], 500);
        }
    }

    public function generateWordGrids(Request $request)
    {
        try {
            $filePath = null;

            // Check if user uploaded a custom file
            if ($request->input('source') === 'upload' && $request->hasFile('file')) {
                $request->validate([
                    'file' => 'required|file|mimes:json|max:10240', // Max 10MB
                ]);

                // Store uploaded file temporarily
                $file = $request->file('file');
                $filePath = $file->store('uploads', 'local');

                // Validate JSON structure
                $content = Storage::disk('local')->get($filePath);
                $json = json_decode($content, true);

                if (json_last_error() !== JSON_ERROR_NONE) {
                    Storage::disk('local')->delete($filePath);
                    return response()->json([
                        'success' => false,
                        'message' => 'Invalid JSON file: ' . json_last_error_msg(),
                    ], 400);
                }

                // Copy to expected location temporarily
                $targetPath = base_path('words.json.temp');
                file_put_contents($targetPath, $content);
                Storage::disk('local')->delete($filePath);
                $filePath = $targetPath;
            }

            $exitCode = Artisan::call('generate:word-grids', $filePath ? ['--file' => $filePath] : []);

            // Clean up temporary file
            if ($filePath && file_exists($filePath)) {
                unlink($filePath);
            }

            if ($exitCode === 0) {
                return response()->json([
                    'success' => true,
                    'message' => 'Word grids generated successfully!',
                ]);
            }

            return response()->json([
                'success' => false,
                'message' => 'Generation failed. Check logs for details.',
            ], 500);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error: ' . $e->getMessage(),
            ], 500);
        }
    }
}
