<?php

namespace Database\Seeders;

use App\Domains\Publishing\Models\SiteSetting;
use Illuminate\Database\Seeder;

class NewsSourcesSeeder extends Seeder
{
    public function run(): void
    {
        $feeds = [
            'http://feeds.bbci.co.uk/news/world/rss.xml',
            'https://rss.nytimes.com/services/xml/rss/nyt/World.xml',
            'https://www.theguardian.com/world/rss',
            'https://www.aljazeera.com/xml/rss/all.xml',
        ];

        SiteSetting::put('news_rss_feeds', json_encode($feeds), 'json', null, 1);

        $this->command->info('News sources seeded successfully.');
    }
}
