<?php

namespace Database\Seeders;

use App\Domains\Publishing\Models\Keyword;
use Illuminate\Database\Seeder;

class SeoSeeder extends Seeder
{
    public function run()
    {
        $keywords = [
            ['term' => 'best seo strategies 2026', 'volume' => 5000, 'difficulty' => 60, 'intent' => 'informational'],
            ['term' => 'automated content writing', 'volume' => 1200, 'difficulty' => 45, 'intent' => 'commercial'],
            ['term' => 'how to monetize blog', 'volume' => 3000, 'difficulty' => 80, 'intent' => 'informational'],
            ['term' => 'buy backlinks cheap', 'volume' => 800, 'difficulty' => 30, 'intent' => 'transactional'],
            ['term' => 'google ranking factors', 'volume' => 15000, 'difficulty' => 90, 'intent' => 'informational'],
        ];

        foreach ($keywords as $k) {
            Keyword::firstOrCreate(['term' => $k['term']], [
                'volume' => $k['volume'],
                'difficulty' => $k['difficulty'],
                'intent' => $k['intent'],
                'is_tracked' => true,
            ]);
        }
    }
}
