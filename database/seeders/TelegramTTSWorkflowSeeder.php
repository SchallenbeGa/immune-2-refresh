<?php

namespace Database\Seeders;

use App\Domains\Identity\Models\User;
use App\Domains\Intelligence\Models\Workflow;
use Illuminate\Database\Seeder;

class TelegramTTSWorkflowSeeder extends Seeder
{
    /**
     * Seed the Telegram Text-to-Speech workflow.
     *
     * Flow:
     * 1. User clicks "TTS" button in Telegram menu
     * 2. Bot prompts for text input
     * 3. User sends text message
     * 4. Workflow generates audio from text
     * 5. Bot sends audio file back to user
     */
    public function run(): void
    {
        $admin = User::first();

        // Telegram credentials
        $telegramBotToken = '8501866476:AAFRZkMEh9-6CqXPBzzjSEfiRi9_AYxhT6U';

        $schema = [
            'nodes' => [
                // 1. Trigger node - receives user_text and chat_id from Telegram webhook
                [
                    'id' => 'trigger',
                    'type' => 'trigger',
                    'label' => 'Valid Trigger',
                    'x' => 50,
                    'y' => 200,
                    'data' => [
                        'description' => 'Receives: user_text, chat_id from Telegram',
                    ],
                ],

                // 2. Generate audio from user text
                [
                    'id' => 'generate_audio',
                    'type' => 'action',
                    'label' => 'Audio Generate',
                    'x' => 300,
                    'y' => 200,
                    'data' => [
                        'audio_lang' => '{{audio_lang}}', // Dynamic from user language selection
                    ],
                ],

                // 3. Send audio via Telegram
                [
                    'id' => 'send_telegram_audio',
                    'type' => 'action',
                    'label' => 'Send Telegram Audio',
                    'x' => 600,
                    'y' => 200,
                    'data' => [
                        'telegram_bot_token' => $telegramBotToken,
                        'telegram_chat_id' => '{{chat_id}}',
                        'telegram_audio_url' => '{{audio_path}}',
                        'telegram_caption' => '🎙️ Here is your audio!',
                    ],
                ],

                // 4. Log completion
                [
                    'id' => 'node_log',
                    'type' => 'action',
                    'label' => 'Log Output',
                    'x' => 900,
                    'y' => 200,
                    'data' => [
                        'log_message' => 'TTS completed for chat {{chat_id}}: {{audio_path}}',
                    ],
                ],
            ],
            'connections' => [
                [
                    'from' => 'trigger',
                    'to' => 'generate_audio',
                    'mapping' => ['user_text' => 'text', 'chat_id' => 'chat_id'],
                ],
                [
                    'from' => 'generate_audio',
                    'to' => 'send_telegram_audio',
                    'mapping' => ['audio_path' => 'audio_path'],
                ],
                [
                    'from' => 'send_telegram_audio',
                    'to' => 'node_log',
                    'mapping' => ['*' => 'prompt'],
                ],
            ],
        ];

        Workflow::updateOrCreate(
            ['name' => 'Telegram TTS'],
            [
                'user_id' => $admin ? $admin->id : 1,
                'website_id' => null, // Standalone workflow
                'trigger_type' => 'manual',
                'is_active' => true,
                'schema' => $schema,
            ]
        );

        $this->command->info('✅ Telegram TTS workflow seeded.');
        $this->command->info('   Usage: /menu in Telegram → Click "Telegram TTS" → Send text → Receive audio');
    }
}
