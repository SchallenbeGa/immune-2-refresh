<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class MediaController extends Controller
{
    public function index()
    {
        // Get files from public/uploads
        $files = collect(Storage::disk('public')->files('uploads'))->map(function ($file) {
            return [
                'path' => Storage::url($file),
                'name' => basename($file),
                'size' => round(Storage::disk('public')->size($file) / 1024, 2).' KB',
                'mime' => Storage::disk('public')->mimeType($file),
            ];
        });

        $nav_active = 'media';

        return view('administration.media.index', compact('files', 'nav_active'));
    }

    public function upload(Request $request)
    {
        $request->validate([
            'file' => 'required|file|mimes:jpeg,png,jpg,gif,webp,mp4,mp3,wav|max:51200', // 50MB max
        ]);

        if ($request->file('file')->isValid()) {
            $path = $request->file('file')->store('uploads', 'public');
            $url = Storage::url($path);

            return response()->json([
                'url' => $url,
                'mime' => $request->file('file')->getMimeType(),
            ]);
        }

        return response()->json(['error' => 'File upload failed'], 400);
    }
}
