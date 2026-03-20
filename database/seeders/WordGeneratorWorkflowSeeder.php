<?php

namespace Database\Seeders;

use App\Domains\Identity\Models\User;
use App\Domains\Intelligence\Models\Workflow;
use Illuminate\Database\Seeder;

/**
 * Daily Word Generator Workflow
 *
 * Uses AI to generate themed vocabulary words with translations
 * and saves them to the database for the language learning game.
 */
class WordGeneratorWorkflowSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::first();

        // Telegram credentials
        $telegramBotToken = '8501866476:AAFRZkMEh9-6CqXPBzzjSEfiRi9_AYxhT6U';
        $telegramChatId = '6845128833';

        $schema = [
            'nodes' => [
                // 1. Daily trigger
                [
                    'id' => 'node_trigger',
                    'type' => 'trigger',
                    'label' => 'Schedule Trigger',
                    'x' => 50,
                    'y' => 300,
                    'data' => [
                        'trigger_type' => 'schedule',
                        'schedule_cron' => '0 8 * * *',  // Daily at 8AM
                    ],
                ],

                // 2. AI generates words with translations
                [
                    'id' => 'node_generate',
                    'type' => 'action',
                    'label' => 'AI Content Writer',
                    'x' => 250,
                    'y' => 300,
                    'data' => [
                        'model' => 'gemma3:latest',
                        // Configurable parameters
                        'words_count' => 5,
                        'themes' => 'travel,food,technology,nature,work,health,sports,music,fashion,science',
                        'difficulty' => 'medium',
                        'system_prompt' => <<<'PROMPT'
You are a vocabulary generator for a language learning app.
Generate exactly {words_count} vocabulary words for the theme "{theme}".

For each word, provide translations in: English (en), French (fr), Spanish (es), German (de), Italian (it).

IMPORTANT: Respond ONLY with valid JSON in this exact format:
{
  "theme": "travel",
  "words": [
    {"en": "AIRPORT", "fr": "AEROPORT", "es": "AEROPUERTO", "de": "FLUGHAFEN", "it": "AEROPORTO"},
    {"en": "LUGGAGE", "fr": "BAGAGE", "es": "EQUIPAJE", "de": "GEPAECK", "it": "BAGAGLIO"}
  ]
}

Rules:
- Words should be UPPERCASE
- Use only letters A-Z (no accents, no spaces)
- Choose common, useful vocabulary
- Avoid words that are identical in multiple languages
PROMPT
                    ],
                ],

                // 3. Parse and save to database
                [
                    'id' => 'node_save',
                    'type' => 'action',
                    'label' => 'Code Execution',
                    'x' => 500,
                    'y' => 300,
                    'data' => [
                        'code_language' => 'python',
                        'code_snippet' => <<<'CODE'
import json
import random
import requests

# Get AI response
response = input_data.get('response', '')
node_data = input_data.get('_node_data', {})
difficulty = node_data.get('difficulty', 'medium')
themes_list = node_data.get('themes', 'travel,food,technology').split(',')

# Pick a random theme if not in response
selected_theme = random.choice(themes_list).strip()

# Parse JSON from AI response
try:
    # Find JSON in response
    start = response.find('{')
    end = response.rfind('}') + 1
    if start >= 0 and end > start:
        json_str = response[start:end]
        data = json.loads(json_str)
        theme = data.get('theme', selected_theme)
        words = data.get('words', [])
    else:
        raise ValueError("No JSON found")
except:
    # Fallback: generate simple words
    theme = selected_theme
    words = [
        {"en": "HELLO", "fr": "BONJOUR", "es": "HOLA", "de": "HALLO", "it": "CIAO"},
        {"en": "GOODBYE", "fr": "AUREVOIR", "es": "ADIOS", "de": "AUFWIEDERSEHEN", "it": "ARRIVEDERCI"},
    ]

# Save to database via API
api_url = "http://localhost:8000/api/words/generate"
payload = {
    "theme": theme,
    "difficulty": difficulty,
    "words": words
}

try:
    resp = requests.post(api_url, json=payload, timeout=10)
    api_result = resp.json()
    success = api_result.get('success', False)
    words_created = api_result.get('words_created', 0)
    message = api_result.get('message', 'Unknown error')
except Exception as e:
    success = False
    words_created = 0
    message = str(e)

# Format Telegram message
if success and words_created > 0:
    msg = f"📚 <b>Nouveaux mots ajoutés!</b>\n\n"
    msg += f"🎯 Thème: <b>{theme.title()}</b>\n"
    msg += f"📝 {words_created} mots créés\n"
    msg += f"⭐ Difficulté: {difficulty}\n\n"
    msg += "<b>Exemples:</b>\n"
    for w in words[:3]:
        msg += f"• {w.get('en', '?')} → {w.get('fr', '?')}\n"
    msg += f"\n🎮 <a href='http://localhost:8000/flashcards'>Jouer maintenant</a>"
else:
    msg = f"⚠️ <b>Erreur génération vocabulaire</b>\n\n{message}"

result = {
    'summary_text': msg,
    'theme': theme,
    'words_count': len(words),
    'success': success
}
CODE
                    ],
                ],

                // 4. Send Telegram notification
                [
                    'id' => 'node_telegram',
                    'type' => 'action',
                    'label' => 'HTTP Request Telegram',
                    'x' => 750,
                    'y' => 300,
                    'data' => [
                        'http_method' => 'POST',
                        'http_url' => "https://api.telegram.org/bot{$telegramBotToken}/sendMessage",
                        'http_headers' => json_encode(['Content-Type' => 'application/json']),
                        'http_body' => json_encode([
                            'chat_id' => $telegramChatId,
                            'text' => '{{summary_text}}',
                            'parse_mode' => 'HTML',
                            'disable_web_page_preview' => true,
                        ]),
                    ],
                ],

                // 5. Log
                [
                    'id' => 'node_log',
                    'type' => 'action',
                    'label' => 'Chat Output',
                    'x' => 1000,
                    'y' => 300,
                    'data' => [],
                ],
            ],
            'connections' => [
                ['from' => 'node_trigger', 'to' => 'node_generate'],
                [
                    'from' => 'node_generate',
                    'to' => 'node_save',
                    'mapping' => ['response' => 'response'],
                ],
                ['from' => 'node_save', 'to' => 'node_telegram', 'mapping' => ['summary_text' => 'summary_text']],
                ['from' => 'node_telegram', 'to' => 'node_log'],
            ],
        ];

        Workflow::updateOrCreate(
            ['name' => 'word_generator'],
            [
                'user_id' => $admin ? $admin->id : 1,
                'website_id' => null,
                'trigger_type' => 'schedule',
                'is_active' => true,
                'schema' => $schema,
            ]
        );

        $this->command->info('✅ Word Generator Workflow seeded!');
        $this->command->info('');
        $this->command->info('📚 Features:');
        $this->command->info('  - AI generates themed vocabulary daily');
        $this->command->info('  - Translations: EN, FR, ES, DE, IT');
        $this->command->info('  - Configurable: words_count, themes, difficulty');
        $this->command->info('');
        $this->command->info("📱 Telegram: {$telegramChatId}");
    }
}
