<?php

use App\Domains\Intelligence\Models\AiRequest;

require __DIR__ . '/vendor/autoload.php';
$app = require_once __DIR__ . '/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

$count = AiRequest::where('type', 'video_clip_generation')->count();
$pending = AiRequest::where('type', 'video_clip_generation')->where('status', 'pending')->count();
$processing = AiRequest::where('type', 'video_clip_generation')->where('status', 'processing')->count();
$completed = AiRequest::where('type', 'video_clip_generation')->where('status', 'completed')->count();

echo "Total video_clip_generation tasks: $count\n";
echo "Pending: $pending\n";
echo "Processing: $processing\n";
echo "Completed: $completed\n";

$latest = AiRequest::where('type', 'video_clip_generation')->latest()->first();
if ($latest) {
    echo "Latest Task ID: {$latest->id}\n";
    echo "Latest Task Status: {$latest->status}\n";
    echo "Latest Task Created: {$latest->created_at}\n";
}
