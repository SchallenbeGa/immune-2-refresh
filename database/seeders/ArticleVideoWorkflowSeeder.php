<?php

namespace Database\Seeders;

use App\Domains\Identity\Models\User;
use App\Domains\Intelligence\Models\Workflow;
use Illuminate\Database\Seeder;

class ArticleVideoWorkflowSeeder extends Seeder
{
    /**
     * Seed the Article Video Generator workflow.
     *
     * Creates TikTok-style vertical videos from article content by:
     * 1. Taking article ID and language as input
     * 2. Fetching article content and audio from database
     * 3. AI analyzes content for visual segments
     * 4. Generates styled visual cards for each segment
     * 5. Combines visuals + audio + captions into video
     * 6. Optionally sends via Telegram
     *
     * Flow:
     * [Trigger] → [Generate Video] → [Telegram Send Video] → [Log]
     */
    public function run(): void
    {
        $admin = User::first();

        // Telegram credentials - update with your bot token
        $telegramBotToken = env('TELEGRAM_BOT_TOKEN', '8501866476:AAFRZkMEh9-6CqXPBzzjSEfiRi9_AYxhT6U');

        $schema = [
            'nodes' => [
                // 1. Manual trigger - receives article_id and lang
                [
                    'id' => 'trigger',
                    'type' => 'trigger',
                    'label' => 'Manual Trigger',
                    'x' => 50,
                    'y' => 200,
                    'data' => [
                        'description' => 'Receives: article_id (int), lang (string, e.g. "en", "fr"), chat_id (optional, for Telegram)',
                        'trigger_type' => 'manual',
                    ],
                ],

                // 2. Generate video from article
                [
                    'id' => 'generate_video',
                    'type' => 'action',
                    'label' => 'Generate Video',
                    'x' => 350,
                    'y' => 200,
                    'data' => [
                        'video_article_id' => '{{article_id}}',
                        'video_lang' => '{{lang}}',
                        'video_segments' => 5,
                        'description' => 'Creates TikTok-style video (9:16) with AI-generated visuals, Ken Burns effects, and animated captions',
                    ],
                ],

                // 3. Send video via Telegram (optional)
                [
                    'id' => 'send_telegram_video',
                    'type' => 'action',
                    'label' => 'Telegram Send Video',
                    'x' => 650,
                    'y' => 200,
                    'data' => [
                        'telegram_bot_token' => $telegramBotToken,
                        'telegram_chat_id' => '{{chat_id}}',
                        'telegram_video_path' => '{{video_path}}',
                        'telegram_caption' => '🎬 Your article video is ready! Enjoy this TikTok-style summary.',
                    ],
                ],

                // 4. Log completion
                [
                    'id' => 'log_output',
                    'type' => 'action',
                    'label' => 'Log Output',
                    'x' => 950,
                    'y' => 200,
                    'data' => [
                        'log_message' => 'Video generated for article {{article_id}} ({{lang}}): {{video_path}}',
                    ],
                ],
            ],
            'connections' => [
                [
                    'from' => 'trigger',
                    'to' => 'generate_video',
                    'mapping' => [
                        'article_id' => 'article_id',
                        'lang' => 'lang',
                        'chat_id' => 'chat_id',
                    ],
                ],
                [
                    'from' => 'generate_video',
                    'to' => 'send_telegram_video',
                    'mapping' => [
                        'video_path' => 'video_path',
                        'chat_id' => 'chat_id',
                    ],
                ],
                [
                    'from' => 'send_telegram_video',
                    'to' => 'log_output',
                    'mapping' => ['*' => 'prompt'],
                ],
            ],
        ];

        Workflow::updateOrCreate(
            ['name' => 'Article Video Generator'],
            [
                'user_id' => $admin ? $admin->id : 1,
                'website_id' => null, // Standalone workflow
                'trigger_type' => 'manual',
                'is_active' => true,
                'schema' => $schema,
            ]
        );

        $this->command->info('✅ Article Video Generator workflow seeded.');
        $this->command->info('');
        $this->command->info('   📹 Creates TikTok-style videos from articles:');
        $this->command->info('   • 9:16 vertical format (1080x1920)');
        $this->command->info('   • AI-generated visual segments');
        $this->command->info('   • Animated captions synced with audio');
        $this->command->info('   • Ken Burns zoom effects');
        $this->command->info('');
        $this->command->info('   Usage via API:');
        $this->command->info('   curl -X POST http://localhost:8000/api/agent/task \\');
        $this->command->info('     -H "Content-Type: application/json" \\');
        $this->command->info('     -d \'{"type": "agent_workflow_execution", "prompt": "{\"workflow\": {\"name\": \"Article Video Generator\"}, \"article_id\": 1, \"lang\": \"en\", \"chat_id\": \"YOUR_CHAT_ID\"}"}\'');
        $this->command->info('');
        $this->command->info('   ⚠️  Prerequisites:');
        $this->command->info('   • Article must have audio generated first');
        $this->command->info('   • FFmpeg must be installed: brew install ffmpeg');
    }
}
