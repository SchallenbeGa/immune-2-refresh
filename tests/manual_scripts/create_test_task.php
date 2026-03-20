<?php

use App\Domains\Intelligence\Models\AiRequest;

require __DIR__ . '/vendor/autoload.php';
$app = require_once __DIR__ . '/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

$prompt = [
    'clip' => [
        'type' => 'html',
        'data' => [
            'diagram_type' => 'code',
            'code_lines' => ["def test():", "    print('Hello World')"],
            'caption' => 'Test Caption'
        ],
        'id' => 'segment_TEST_1',
        'duration' => 5
    ],
    'session_id' => 'TEST_SESSION',
    'user_id' => 1
];

$task = AiRequest::create([
    'type' => 'video_clip_generation',
    'prompt' => $prompt,
    'status' => 'pending'
]);

echo "Created Task ID: {$task->id}\n";
echo "Waiting for processing...\n";

// Poll for completion (max 20 seconds)
for ($i = 0; $i < 20; $i++) {
    sleep(1);
    $task->refresh();
    echo "Status: {$task->status}\n";
    if ($task->status === 'completed' || $task->status === 'success') {
        echo "Task Completed!\n";
        print_r($task->result);
        break;
    }
    if ($task->status === 'failed' || $task->status === 'error') {
        echo "Task Failed!\n";
        print_r($task->result);
        break;
    }
}
