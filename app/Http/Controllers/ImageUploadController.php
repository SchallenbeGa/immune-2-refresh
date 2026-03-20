<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class ImageUploadController extends Controller
{
    public function upload(Request $request)
    {
        $file = $request->file('upload') ?? $request->file('file') ?? $request->file('image');

        if (! $file || ! $file->isValid()) {
            return response()->json([
                'uploaded' => false,
                'error' => [
                    'message' => 'No valid file uploaded. Please retry or pick a smaller image.',
                ],
            ], 400);
        }

        $request->validate([
            $file->getClientOriginalName() => 'nullable',
            'upload' => 'nullable|image|mimes:jpeg,png,jpg,gif,webp|max:10240',
        ], [
            'upload.image' => 'The file must be an image.',
            'upload.mimes' => 'Only jpeg, png, jpg, gif, or webp formats are allowed.',
            'upload.max' => 'Image too large (max 10MB).',
        ]);

        $path = $file->store('public/uploads');
        $url = Storage::url($path);

        return response()->json([
            'uploaded' => true,
            'url' => $url,
        ]);
    }
}
