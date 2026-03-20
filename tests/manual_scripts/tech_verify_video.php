<?php

use App\Domains\Platform\Models\SessionRecording;
use App\Domains\Intelligence\Models\AiRequest;

$sessionId = 'manual_test_' . uniqid();
$events = [
    [
        "type" => 3,
        "data" => ["source" => 1, "positions" => [["x" => 10, "y" => 10, "id" => 1, "timeOffset" => 0]]],
        "timestamp" => 1700000000000
    ],
    [
        "type" => 3,
        "data" => ["source" => 1, "positions" => [["x" => 500, "y" => 500, "id" => 1, "timeOffset" => 3000]]],
        "timestamp" => 1700000003000
    ]
];

// 1. Create Data
$recording = SessionRecording::create([
    'session_id' => $sessionId,
    'shop_domain' => 'test_tech.com',
    'events' => $events,
    'duration' => 3,
    'device_type' => 'desktop',
    'video_status' => null
]);

echo "Created Recording: {$recording->id} ({$sessionId})\n";

// 2. Create Request (Simulate Controller)
$recording->update(['video_status' => 'pending']);
$req = AiRequest::create([
    'type' => 'session_video_generation',
    'status' => 'pending',
    'prompt' => [
        'session_id' => $sessionId,
        'user_id' => 1,
        'events' => $events
    ],
    'result' => ['progress' => 0]
]);

echo "Created AiRequest: {$req->id}\n";
echo "Waiting for completion (timeout 60s)...\n";

$start = time();
while (time() - $start < 60) {
    sleep(2);
    $freshReq = AiRequest::find($req->id);
    $freshRec = SessionRecording::find($recording->id);

    echo "Time " . (time() - $start) . "s - Task Status: {$freshReq->status} | Video Status: " . ($freshRec->video_status ?? 'null') . "\n";

    if ($freshRec->video_status == 'completed') {
        echo "SUCCESS! Video Path: {$freshRec->video_path}\n";
        exit(0);
    }
}

echo "TIMEOUT awaiting completion.\n";
