<?php

namespace Database\Seeders;

// use Illuminate\Database\Console\Seeds\WithoutModelEvents;

use App\Domains\Arcade\Models\Level;
use App\Domains\Arcade\Models\LevelWord;
use App\Domains\Arcade\Models\Word;
use App\Domains\Identity\Models\SSOProvider;
use App\Domains\Identity\Models\User;
use App\Domains\Platform\Models\Check;
use App\Domains\Publishing\Models\Comment;
use App\Domains\Publishing\Models\Language;
use Illuminate\Database\Eloquent\Factories\Sequence;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $users = User::firstOrCreate(
            ['email' => 'test@email.com'],
            [
                'name' => 'Test User',
                'username' => 'test-user',
                'role' => 3,
                'password' => 'toor',
                'email_verified_at' => now(), // Auto-verify for testing
            ]
        );

        SSOProvider::firstOrCreate(
            ['key' => 'google'],
            [
                'name' => 'Google',
                'client_id' => 'your-google-client-id',
                'client_secret' => 'your-google-secret',
                'class' => 'btn-google',
                'svg' => '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" width="24" height="24" role="img" aria-label="Google">
              <circle cx="12" cy="12" r="12" fill="#4285F4"/>
              <text x="12" y="16" text-anchor="middle" font-family="Arial, Helvetica, sans-serif" font-size="12" font-weight="700" fill="#ffffff">G</text>
            </svg>',
            ]
        );

        SSOProvider::firstOrCreate(
            ['key' => 'github'],
            [
                'name' => 'GitHub',
                'client_id' => 'your-github-client-id',
                'client_secret' => 'your-github-secret',
                'class' => 'btn-github',
                'svg' => '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" width="24" height="24" role="img" aria-label="GitHub">
              <circle cx="12" cy="12" r="12" fill="#111827"/>
              <text x="12" y="16" text-anchor="middle" font-family="Arial, Helvetica, sans-serif" font-size="10" font-weight="700" fill="#ffffff">GH</text>
            </svg>',
            ]
        );
        SSOProvider::firstOrCreate(
            ['key' => 'microsoft'],
            [
                'key' => 'microsoft',
                'name' => 'Microsoft',
                'client_id' => 'your-github-client-id',
                'client_secret' => 'your-github-secret',
                'class' => 'btn-github',
                'svg' => '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" width="24" height="24" role="img" aria-label="Microsoft">
              <rect x="1" y="1" width="10" height="10" fill="#F25022"/>
              <rect x="13" y="1" width="10" height="10" fill="#7FBA00"/>
              <rect x="1" y="13" width="10" height="10" fill="#00A4EF"/>
              <rect x="13" y="13" width="10" height="10" fill="#FFB900"/>
            </svg>',
            ]
        );
        SSOProvider::firstOrCreate(
            ['key' => 'apple'],
            [
                'key' => 'apple',
                'name' => 'Apple',
                'client_id' => 'your-github-client-id',
                'client_secret' => 'your-github-secret',
                'class' => 'btn-github',
                'svg' => '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" width="24" height="24" role="img" aria-label="Apple">
              <circle cx="12" cy="12" r="12" fill="#000000"/>
              <text x="12" y="15.5" text-anchor="middle" font-family="Arial, Helvetica, sans-serif" font-size="12" font-weight="700" fill="#ffffff"></text>
            </svg>',
            ]
        );
        SSOProvider::firstOrCreate(
            ['key' => 'facebook'],
            [
                'key' => 'facebook',
                'name' => 'Facebook',
                'client_id' => 'your-github-client-id',
                'client_secret' => 'your-github-secret',
                'class' => 'btn-github',
                'svg' => '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" width="24" height="24" role="img" aria-label="Facebook">
              <circle cx="12" cy="12" r="12" fill="#1877F2"/>
              <text x="12" y="16" text-anchor="middle" font-family="Arial, Helvetica, sans-serif" font-size="12" font-weight="700" fill="#ffffff">f</text>
            </svg>',
            ]
        );
        SSOProvider::firstOrCreate(
            ['key' => 'linkedin'],
            [
                'key' => 'linkedin',
                'name' => 'LinkedIn',
                'client_id' => 'your-github-client-id',
                'client_secret' => 'your-github-secret',
                'class' => 'btn-github',
                'svg' => '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" width="24" height="24" role="img" aria-label="LinkedIn">
              <rect x="0" y="0" width="24" height="24" fill="#0077B5" rx="3"/>
              <text x="12" y="16" text-anchor="middle" font-family="Arial, Helvetica, sans-serif" font-size="10" font-weight="700" fill="#ffffff">in</text>
            </svg>',
            ]
        );

        // Comment::factory()
        //     ->count(60)
        //     ->state(new Sequence(fn() => [
        //         'article_id' => $articles->random(),
        //         'user_id' => $users->random(),
        //     ]))
        //     ->create();

        $languages = [
            ['code' => 'en', 'label' => 'EN'],
            ['code' => 'fr', 'label' => 'FR'],
            ['code' => 'es', 'label' => 'ES'],
            ['code' => 'de', 'label' => 'DE'],
            ['code' => 'it', 'label' => 'IT'],
        ];

        foreach ($languages as $lang) {
            Language::firstOrCreate(['code' => $lang['code']], $lang);
        }

        Check::create([
            'name' => 'Homepage availability',
            'type' => 'http',
            'config' => [
                'url' => 'https://gabriel0.com',
                'expected_status' => 200,
                'timeout' => 5,
            ],
            'frequency' => 5,
            'alert_threshold' => 1,
        ]);

        Check::create([
            'name' => 'API ping',
            'type' => 'http',
            'config' => [
                'url' => 'https://gabriel0.com/ping',
                'headers' => ['Authorization' => 'Bearer xxxxx'],
                'contains' => 'pong',
                'timeout' => 3,
            ],
            'frequency' => 1,
            'alert_threshold' => 2,
        ]);

        Check::create([
            'name' => 'Users active count (analytics)',
            'type' => 'database',
            'config' => [
                'connection' => env('DB_ANALYTICS_CONNECTION', 'analytics'),
                'query' => 'SELECT COUNT(*) as total FROM users WHERE active = 1',
                'expected_result' => ['min_rows' => 1],
            ],
            'frequency' => 15,
            'alert_threshold' => 1,
        ]);

        $this->call([
                // ArticleSeeder::class, // Commented out: Massive hardcoded content causes memory issues
            TranslationSeeder::class,
                // WordSeeder::class, // Commented out: Takes too long, moved to on-demand import in admin panel
            WebsiteSeeder::class,
                // TemplateTestSeeder::class, // Commented out: Class doesn't exist
            SeoSeeder::class,
            AgentSeeder::class,
            ArticleGeneratorSeeder::class,
            DefaultChatWorkflowSeeder::class,
            SceneAgentSeeder::class,
            TourSceneWorkflowSeeder::class,
            NewsInjectorWorkflowSeeder::class,
            NewsSourcesSeeder::class,
            EvolutionWorkflowSeeder::class,
            GameWorldSeeder::class,
            ApartmentScraperWorkflowSeeder::class,
            TelegramTTSWorkflowSeeder::class,
            WordGeneratorWorkflowSeeder::class,
            ArticleVideoWorkflowSeeder::class,
            AudioWorkflowSeeder::class,
            AdminUtilityWorkflowSeeder::class,
            TranslateArticleWorkflowSeeder::class,
        ]);
    }
}

