<?php

namespace App\Http\Controllers\Admin;

use App\Domains\Intelligence\Models\Workflow;
use App\Http\Controllers\Controller;
use App\Services\ImportProgressTracker;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Storage;

class AdminWorkflowUtilityController extends Controller
{
    /**
     * Run a utility workflow.
     */
    public function run(Request $request, Workflow $workflow)
    {
        if ($workflow->type !== 'utility') {
            return response()->json(['success' => false, 'message' => 'Invalid workflow type.'], 400);
        }

        $config = $workflow->trigger_config ?? [];
        $command = $config['command'] ?? null;

        if (!$command) {
            return response()->json(['success' => false, 'message' => 'No command configured for this utility.'], 500);
        }

        $params = $config['params'] ?? [];
        $tempFile = null;

        try {
            // Handle File Upload if expected
            if (!empty($config['has_file_upload'])) {
                $source = $request->input('source', 'server');

                if ($source === 'upload' && $request->hasFile('file')) {
                    $file = $request->file('file');
                    $ext = $config['file_extension'] ?? '.json';

                    if (!$file->isValid()) {
                        throw new \Exception('Uploaded file is not valid.');
                    }

                    // Store temporarily
                    $path = $file->storeAs('temp', 'upload_' . uniqid() . $ext);
                    $fullPath = storage_path('app/' . $path);
                    $tempFile = $fullPath;

                    // Add to params
                    if (!empty($config['file_param'])) {
                        $params[$config['file_param']] = $fullPath;
                    }
                }
            }

            // Check for progress tracking preference
            $trackProgress = $config['track_progress'] ?? false;
            $jobId = null;

            if ($trackProgress) {
                $jobId = ImportProgressTracker::generateJobId();
                $sessionKey = $config['job_id_session_key'] ?? 'import_job_id';
                session([$sessionKey => $jobId]);
            }

            // Execute Command
            $exitCode = Artisan::call($command, $params);

            // Cleanup
            if ($tempFile && file_exists($tempFile)) {
                @unlink($tempFile);
            }

            if ($trackProgress) {
                // Fetch final status to return immediately (since command is synchronous here)
                $finalProgress = ImportProgressTracker::get($jobId);

                \Log::info('Admin Utility Run:', ['jobId' => $jobId, 'progress' => $finalProgress]);

                // If somehow missed or cleared, fall back to basic response, else include it
                session()->forget($config['job_id_session_key'] ?? 'import_job_id');
                return response()->json([
                    'success' => true,
                    'message' => 'Workflow started successfully.',
                    'jobId' => $jobId,
                    'progress' => $finalProgress // Pass final state
                ]);
            }

            if ($exitCode === 0) {
                return response()->json([
                    'success' => true,
                    'message' => 'Workflow executed successfully.'
                ]);
            } else {
                return response()->json([
                    'success' => false,
                    'message' => 'Workflow execution failed with exit code: ' . $exitCode
                ], 500);
            }

        } catch (\Exception $e) {
            // Cleanup on error
            if ($tempFile && file_exists($tempFile)) {
                @unlink($tempFile);
            }

            if (!empty($config['track_progress'])) {
                session()->forget($config['job_id_session_key'] ?? 'import_job_id');
            }

            return response()->json([
                'success' => false,
                'message' => 'Error: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Update workflow configuration (Finetuning).
     */
    public function update(Request $request, Workflow $workflow)
    {
        if ($workflow->type !== 'utility') {
            return response()->json(['success' => false, 'message' => 'Invalid workflow type.'], 400);
        }

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'icon' => 'nullable|string|max:50',
            'trigger_config' => 'required|array',
        ]);

        $workflow->update($validated);

        return response()->json([
            'success' => true,
            'message' => 'Workflow settings updated.'
        ]);
    }
}
