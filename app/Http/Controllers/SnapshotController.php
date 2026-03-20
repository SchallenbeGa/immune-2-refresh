<?php

namespace App\Http\Controllers;

use App\Services\StaticExportService;
use Illuminate\Support\Facades\File;

class SnapshotController extends Controller
{
    public function index()
    {
        $files = File::files(storage_path('app/snapshots'));

        $snapshots = collect($files)->map(function ($file) {
            return [
                'name' => $file->getFilename(),
                'size' => number_format($file->getSize() / 1024 / 1024, 2).' MB',
                'created_at' => date('Y-m-d H:i:s', $file->getMTime()),
                'path' => $file->getPathname(),
            ];
        })->sortByDesc('created_at');

        $nav_active = 'snapshots';

        return view('administration.snapshots.index', compact('snapshots', 'nav_active'));
    }

    public function store(StaticExportService $exporter)
    {
        try {
            // Generate Zip
            $zipPath = $exporter->export();

            // Move to Snapshots folder
            $filename = 'snapshot-'.date('Y-m-d-H-i-s').'.zip';
            $destPath = storage_path('app/snapshots/'.$filename);

            File::move($zipPath, $destPath);

            return redirect()->back()->with('success', 'Snapshot created successfully: '.$filename);
        } catch (\Exception $e) {
            return redirect()->back()->with('error', 'Failed to create snapshot: '.$e->getMessage());
        }
    }

    public function download($filename)
    {
        $path = storage_path('app/snapshots/'.$filename);

        if (! File::exists($path)) {
            return redirect()->back()->with('error', 'Snapshot not found.');
        }

        return response()->download($path);
    }

    public function destroy($filename)
    {
        $path = storage_path('app/snapshots/'.$filename);

        if (File::exists($path)) {
            File::delete($path);

            return redirect()->back()->with('success', 'Snapshot deleted.');
        }

        return redirect()->back()->with('error', 'Snapshot not found.');
    }
}
