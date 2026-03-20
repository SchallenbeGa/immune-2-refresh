<?php

namespace App\Http\Controllers;

use App\Domains\Publishing\Models\AudioFile;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class AudioController extends Controller
{
    /**
     * Store a single audio file (legacy method).
     */
    public function store(Request $request)
    {
        $request->validate([
            'audio' => 'required|file|max:10240',
            'id_req' => 'nullable|integer|exists:chat_messages,id',
        ]);

        $path = $request->file('audio')->store('audio_files', 'public');

        $audio = new AudioFile;
        $audio->file_path = $path;
        $audio->save();

        return response()->json(['path' => Storage::url($path)], 200);
    }

    /**
     * Upload a single audio chunk.
     */
    public function uploadChunk(Request $request)
    {
        $request->validate([
            'audio' => 'required|file|max:5120', // 5MB max per chunk
            'session_id' => 'required|string',
            'chunk_index' => 'required|integer|min:0',
            'total_chunks' => 'required|integer|min:1',
        ]);

        $sessionId = $request->input('session_id');
        $chunkIndex = $request->input('chunk_index');
        $totalChunks = $request->input('total_chunks');

        // Store chunk in a temp directory
        $chunkDir = "audio_chunks/{$sessionId}";
        $chunkPath = $request->file('audio')->storeAs($chunkDir, "chunk_{$chunkIndex}.mp3", 'local');

        return response()->json([
            'status' => 'chunk_received',
            'chunk_index' => $chunkIndex,
            'total_chunks' => $totalChunks,
            'session_id' => $sessionId,
        ], 200);
    }

    /**
     * Finalize chunked upload - combine all chunks into one file.
     */
    public function finalizeChunks(Request $request)
    {
        $request->validate([
            'session_id' => 'required|string',
            'total_chunks' => 'required|integer|min:1',
        ]);

        $sessionId = $request->input('session_id');
        $totalChunks = $request->input('total_chunks');
        $chunkDir = storage_path("app/audio_chunks/{$sessionId}");

        // Verify all chunks exist
        for ($i = 0; $i < $totalChunks; $i++) {
            $chunkPath = "{$chunkDir}/chunk_{$i}.mp3";
            if (! file_exists($chunkPath)) {
                return response()->json([
                    'error' => "Missing chunk {$i}",
                    'session_id' => $sessionId,
                ], 400);
            }
        }

        // Combine chunks using ffmpeg (concatenate MP3s)
        $outputFilename = "audio_{$sessionId}.mp3";
        $outputPath = storage_path("app/public/audio_files/{$outputFilename}");

        // Ensure output directory exists
        if (! is_dir(dirname($outputPath))) {
            mkdir(dirname($outputPath), 0755, true);
        }

        // Create concat list file for ffmpeg
        $listFile = "{$chunkDir}/concat_list.txt";
        $listContent = '';
        for ($i = 0; $i < $totalChunks; $i++) {
            $chunkPath = "{$chunkDir}/chunk_{$i}.mp3";
            $listContent .= "file '".addslashes($chunkPath)."'\n";
        }
        file_put_contents($listFile, $listContent);

        // Use ffmpeg to concatenate
        $command = 'ffmpeg -y -f concat -safe 0 -i '.escapeshellarg($listFile).' -c copy '.escapeshellarg($outputPath).' 2>&1';
        exec($command, $output, $returnCode);

        if ($returnCode !== 0 || ! file_exists($outputPath)) {
            // Fallback: simple binary concatenation (less reliable but works for MP3)
            $combinedHandle = fopen($outputPath, 'wb');
            for ($i = 0; $i < $totalChunks; $i++) {
                $chunkPath = "{$chunkDir}/chunk_{$i}.mp3";
                $chunkContent = file_get_contents($chunkPath);
                fwrite($combinedHandle, $chunkContent);
            }
            fclose($combinedHandle);
        }

        // Cleanup chunks
        for ($i = 0; $i < $totalChunks; $i++) {
            @unlink("{$chunkDir}/chunk_{$i}.mp3");
        }
        @unlink($listFile);
        @rmdir($chunkDir);

        // Save to database
        $audio = new AudioFile;
        $audio->file_path = "audio_files/{$outputFilename}";
        $audio->save();

        $publicUrl = Storage::url("audio_files/{$outputFilename}");

        return response()->json([
            'status' => 'success',
            'path' => $publicUrl,
            'session_id' => $sessionId,
        ], 200);
    }
}
