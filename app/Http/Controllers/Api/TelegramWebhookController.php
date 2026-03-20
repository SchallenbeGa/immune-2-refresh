<?php

namespace App\Http\Controllers\Api;

use App\Domains\Intelligence\Models\AiRequest;
use App\Domains\Intelligence\Models\Workflow;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class TelegramWebhookController extends Controller
{
    private $telegramApiUrl;

    private $token;

    public function __construct()
    {
        $this->token = '8501866476:AAFRZkMEh9-6CqXPBzzjSEfiRi9_AYxhT6U';
        $this->telegramApiUrl = "https://api.telegram.org/bot{$this->token}/";
    }

    public function handle(Request $request)
    {
        $data = $request->all();
        Log::info('Telegram Webhook Received', $data);

        // Handle Command via Message
        if (isset($data['message'])) {
            $chatId = $data['message']['chat']['id'];
            $text = $data['message']['text'] ?? '';

            if (str_starts_with($text, '/start')) {
                $this->sendMessage($chatId, "👋 Welcome to the Workflow Bot!\n\nType /menu to see available workflows.");
            } elseif (str_starts_with($text, '/menu')) {
                $this->sendWorkflowMenu($chatId);
            } elseif (! str_starts_with($text, '/')) {
                // Regular text message - check if user is in an "awaiting input" state
                $this->handleTextInput($chatId, $text);
            }
        }

        // Handle Button Click via Callback Query
        if (isset($data['callback_query'])) {
            $chatId = $data['callback_query']['message']['chat']['id'];
            $callbackData = $data['callback_query']['data'];
            $callbackId = $data['callback_query']['id'];

            if (str_starts_with($callbackData, 'run_workflow_')) {
                $workflowId = str_replace('run_workflow_', '', $callbackData);
                $workflow = Workflow::find($workflowId);

                if ($workflow) {
                    // Check if this workflow expects input (e.g., TTS)
                    if ($this->workflowExpectsInput($workflow)) {
                        // Show language picker first
                        $this->sendLanguagePicker($chatId, $workflowId);
                        $this->answerCallbackQuery($callbackId, 'Select language 🌍');
                    } else {
                        $this->triggerWorkflow($chatId, $workflowId, []);
                        $this->answerCallbackQuery($callbackId, 'Workflow started! 🚀');
                    }
                } else {
                    $this->answerCallbackQuery($callbackId, 'Workflow not found!');
                }
            } elseif (str_starts_with($callbackData, 'tts_lang_')) {
                // User selected a language for TTS
                $parts = explode('_', $callbackData);
                $lang = $parts[2] ?? 'en';
                $workflowId = $parts[3] ?? null;

                if ($workflowId) {
                    $this->setAwaitingInput($chatId, $workflowId, $lang);
                    $langNames = ['en' => 'English', 'fr' => 'French', 'es' => 'Spanish', 'de' => 'German', 'it' => 'Italian', 'pt' => 'Portuguese', 'zh' => 'Chinese', 'ja' => 'Japanese', 'ko' => 'Korean'];
                    $langName = $langNames[$lang] ?? $lang;
                    $this->sendMessage($chatId, "🌍 Language: *{$langName}*\n\n📝 Now send me the text you want to convert to audio:", 'Markdown');
                    $this->answerCallbackQuery($callbackId, "{$langName} selected! ✓");
                }
            }
        }

        return response()->json(['status' => 'ok']);
    }

    private function sendLanguagePicker($chatId, $workflowId)
    {
        // Supported languages for TTS (XTTS v2 model)
        $languages = [
            ['en' => '🇬🇧 English', 'fr' => '🇫🇷 French', 'es' => '🇪🇸 Spanish'],
            ['de' => '🇩🇪 German', 'it' => '🇮🇹 Italian', 'pt' => '🇵🇹 Portuguese'],
            ['zh' => '🇨🇳 Chinese', 'ja' => '🇯🇵 Japanese', 'ko' => '🇰🇷 Korean'],
        ];

        $keyboard = [];
        foreach ($languages as $row) {
            $keyboardRow = [];
            foreach ($row as $code => $label) {
                $keyboardRow[] = [
                    'text' => $label,
                    'callback_data' => "tts_lang_{$code}_{$workflowId}",
                ];
            }
            $keyboard[] = $keyboardRow;
        }

        $this->sendRequest('sendMessage', [
            'chat_id' => $chatId,
            'text' => "🎙️ *Text-to-Speech*\n\nSelect the language for your audio:",
            'parse_mode' => 'Markdown',
            'reply_markup' => json_encode([
                'inline_keyboard' => $keyboard,
            ]),
        ]);
    }

    private function handleTextInput($chatId, $text)
    {
        // Check if user is waiting to provide input for a workflow
        $awaiting = $this->getAwaitingInput($chatId);

        if (! $awaiting) {
            // No workflow waiting for input - could optionally trigger a default chat workflow
            return;
        }

        $workflowId = $awaiting['workflow_id'];
        $lang = $awaiting['lang'] ?? 'en';
        $this->clearAwaitingInput($chatId);

        $this->sendMessage($chatId, '🔄 Generating audio... This may take a moment.');
        $this->triggerWorkflow($chatId, $workflowId, ['user_text' => $text, 'audio_lang' => $lang]);
    }

    private function workflowExpectsInput(Workflow $workflow): bool
    {
        $name = strtolower($workflow->name);

        // Workflows that expect user text input
        return str_contains($name, 'tts') ||
            str_contains($name, 'text to speech') ||
            str_contains($name, 'text-to-speech');
    }

    private function setAwaitingInput($chatId, $workflowId, $lang = 'en')
    {
        Cache::put("telegram_awaiting_{$chatId}", [
            'workflow_id' => $workflowId,
            'lang' => $lang,
            'timestamp' => now()->timestamp,
        ], 300); // 5 minute timeout
    }

    private function getAwaitingInput($chatId)
    {
        return Cache::get("telegram_awaiting_{$chatId}");
    }

    private function clearAwaitingInput($chatId)
    {
        Cache::forget("telegram_awaiting_{$chatId}");
    }

    private function sendWorkflowMenu($chatId)
    {
        $workflows = Workflow::where('is_active', true)->take(20)->get();

        $keyboard = [];
        foreach ($workflows as $workflow) {
            $keyboard[] = [
                [
                    'text' => '🚀 '.$workflow->name,
                    'callback_data' => 'run_workflow_'.$workflow->id,
                ],
            ];
        }

        $payload = [
            'chat_id' => $chatId,
            'text' => '📋 *Select a Workflow to Run:*',
            'parse_mode' => 'Markdown',
            'reply_markup' => json_encode([
                'inline_keyboard' => $keyboard,
            ]),
        ];

        $this->sendRequest('sendMessage', $payload);
    }

    private function triggerWorkflow($chatId, $workflowId, array $inputOverrides = [])
    {
        $workflow = Workflow::find($workflowId);

        if (! $workflow) {
            $this->sendMessage($chatId, '⚠️ Workflow not found.');

            return;
        }

        $promptData = [
            'workflow' => array_merge($workflow->schema ?? [], ['id' => $workflow->id]),
            'user_id' => 1,
            'conversation_id' => 0,
            'input_overrides' => array_merge(['chat_id' => $chatId], $inputOverrides),
        ];

        AiRequest::create([
            'type' => 'agent_workflow_execution',
            'status' => 'pending',
            'prompt' => json_encode($promptData),
            'user_id' => 1,
        ]);

        if (empty($inputOverrides)) {
            $this->sendMessage($chatId, "✅ Workflow '{$workflow->name}' has been queued for execution.");
        }
    }

    private function sendMessage($chatId, $text, $parseMode = null)
    {
        $payload = [
            'chat_id' => $chatId,
            'text' => $text,
        ];
        if ($parseMode) {
            $payload['parse_mode'] = $parseMode;
        }
        $this->sendRequest('sendMessage', $payload);
    }

    /**
     * Send an audio file to Telegram
     */
    public function sendAudio($chatId, $audioUrl, $title = 'Audio')
    {
        $this->sendRequest('sendAudio', [
            'chat_id' => $chatId,
            'audio' => $audioUrl,
            'title' => $title,
        ]);
    }

    /**
     * Send voice message to Telegram (for shorter audio)
     */
    public function sendVoice($chatId, $audioUrl)
    {
        $this->sendRequest('sendVoice', [
            'chat_id' => $chatId,
            'voice' => $audioUrl,
        ]);
    }

    private function answerCallbackQuery($callbackQueryId, $text)
    {
        $this->sendRequest('answerCallbackQuery', [
            'callback_query_id' => $callbackQueryId,
            'text' => $text,
        ]);
    }

    private function sendRequest($method, $data)
    {
        Http::post($this->telegramApiUrl.$method, $data);
    }
}
