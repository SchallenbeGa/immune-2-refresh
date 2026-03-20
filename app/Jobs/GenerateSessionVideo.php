<?php

namespace App\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class GenerateSessionVideo implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    protected $recording;

    /**
     * Create a new job instance.
     */
    public function __construct(\App\Domains\Platform\Models\SessionRecording $recording)
    {
        $this->recording = $recording;
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        if (empty($this->recording->events)) {
            return;
        }

        // Create a distributed task for Python backend
        \App\Domains\Intelligence\Models\AiRequest::create([
            'type' => 'session_video_generation',
            'prompt' => [
                'session_id' => $this->recording->session_id,
                'events' => $this->recording->events,
                // Pass a callback URL or expected behavior?
                // The python backend will assume success callback updates the model if logic is added there.
                // Or we can rely on standard result handling.
            ],
            'status' => 'pending',
            'user_id' => 1, // System or admin
        ]);

        // Log info
        \Illuminate\Support\Facades\Log::info("Dispatched session video task for {$this->recording->session_id}");
    }
}
