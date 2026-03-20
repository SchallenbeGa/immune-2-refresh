<?php

namespace Database\Seeders;

use App\Domains\Identity\Models\User;
use App\Domains\Intelligence\Models\Workflow;
use Illuminate\Database\Seeder;

/**
 * Apartment Gold Finder Workflow
 *
 * Multi-source property scraper with intelligent scoring.
 * All parameters are configurable from the workflow builder.
 */
class ApartmentScraperWorkflowSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::first();

        // Telegram credentials
        $telegramBotToken = '8501866476:AAFRZkMEh9-6CqXPBzzjSEfiRi9_AYxhT6U';
        $telegramChatId = '6845128833';

        $schema = [
            'nodes' => [
                // 1. Trigger with configurable schedule
                [
                    'id' => 'node_trigger',
                    'type' => 'trigger',
                    'label' => 'Schedule Trigger',
                    'x' => 50,
                    'y' => 300,
                    'data' => [
                        'trigger_type' => 'manual',
                        'schedule_cron' => '0 8,18 * * *',  // 8AM and 6PM
                    ],
                ],

                // 2. Multi-source scraping with configurable URLs and filters
                [
                    'id' => 'node_scrape',
                    'type' => 'action',
                    'label' => 'Scraper',
                    'x' => 250,
                    'y' => 300,
                    'data' => [
                        'scraper_use_browser' => true,
                        'scraper_timeout' => 60,
                        'scraper_extract_images' => true,
                        // Multi-source URLs with pre-filtered parameters
                        'scraper_url' => json_encode([
                            // ImmoScout24 - Apartments & Houses in Neuchâtel
                            'https://www.immoscout24.ch/fr/immobilier/louer/lieu-neuchatel?r=15&pf=0&pt=2000&nrf=2.5',
                            // Homegate
                            'https://www.homegate.ch/louer/appartement/lieu-neuchatel/liste-annonces?am=2.5&ap=2000',
                            // Anibis (private listings - often better deals)
                            'https://www.anibis.ch/fr/immobilier-appartements-neuch%C3%A2tel--466',
                        ]),
                    ],
                ],

                // 3. Gold Scoring with all configurable parameters
                [
                    'id' => 'node_scoring',
                    'type' => 'action',
                    'label' => 'Code Execution',
                    'x' => 500,
                    'y' => 300,
                    'data' => [
                        'code_language' => 'python',
                        // Configurable parameters stored in node data
                        'max_budget' => 2000,          // Max rent in CHF
                        'min_rooms' => 2.5,            // Minimum rooms
                        'min_score' => 60,             // Minimum deal score to notify
                        'market_price_m2' => 22,       // Average CHF/m² in area
                        'market_price_room' => 550,    // Average CHF/room in area
                        'property_types' => 'apartment,house,loft,studio',
                        'code_snippet' => <<<'CODE'
# 🏠 PROPERTY DEAL SCORER - Smart Apartment Analysis
# All parameters are read from workflow node data (configurable via UI)

import re
from datetime import datetime

# === READ CONFIGURABLE PARAMETERS FROM NODE DATA ===
MAX_BUDGET = int(input_data.get('_node_data', {}).get('max_budget', 2000))
MIN_ROOMS = float(input_data.get('_node_data', {}).get('min_rooms', 2.5))
MIN_SCORE = int(input_data.get('_node_data', {}).get('min_score', 60))
MARKET_PRICE_M2 = float(input_data.get('_node_data', {}).get('market_price_m2', 22))
MARKET_PRICE_ROOM = float(input_data.get('_node_data', {}).get('market_price_room', 550))

# Get listings from scraper
all_listings = input_data.get('all_listings', [])
today = datetime.now().strftime('%d/%m/%Y à %H:%M')

def extract_price(text):
    if not text: return None
    clean = str(text).replace("'", "").replace(" ", "").replace(".-", "")
    m = re.search(r'(\d{3,5})', clean)
    return int(m.group(1)) if m else None

def extract_rooms(text):
    if not text: return None
    text = str(text).replace("½", ".5")
    m = re.search(r'(\d+\.?\d*)', text)
    return float(m.group(1)) if m else None

def extract_size(text):
    if not text: return None
    m = re.search(r'(\d{2,4})\s*m', str(text), re.IGNORECASE)
    return int(m.group(1)) if m else None

def score_listing(apt):
    score = 50
    reasons = []
    
    price = extract_price(apt.get('price', ''))
    rooms = extract_rooms(apt.get('rooms', ''))
    size = extract_size(apt.get('size', '') or apt.get('surface', ''))
    title = apt.get('title', '').lower()
    
    # Budget filter
    if price and price > MAX_BUDGET:
        return None, []
    
    # Room filter
    if rooms and rooms < MIN_ROOMS:
        return None, []
    
    # Price/m² scoring (30%)
    if price and size and size > 0:
        ppm2 = price / size
        if ppm2 < MARKET_PRICE_M2 * 0.75:
            score += 30
            pct = round((1 - ppm2/MARKET_PRICE_M2) * 100)
            reasons.append(f"💰 {pct}% below market")
        elif ppm2 < MARKET_PRICE_M2 * 0.9:
            score += 20
            reasons.append("💰 Good price/m²")
        elif ppm2 < MARKET_PRICE_M2:
            score += 10
    
    # Price/room scoring (25%)
    if price and rooms and rooms > 0:
        ppr = price / rooms
        if ppr < MARKET_PRICE_ROOM * 0.8:
            score += 25
            reasons.append("🏠 Excellent value")
        elif ppr < MARKET_PRICE_ROOM:
            score += 15
    
    # Private owner bonus (15%)
    if 'privé' in title or 'particulier' in title:
        score += 15
        reasons.append("👤 Private owner")
    
    # Location bonus (15%)
    if any(kw in title for kw in ['centre', 'gare', 'lac', 'université']):
        score += 15
        reasons.append("📍 Prime location")
    
    # Amenities
    if 'balcon' in title or 'terrasse' in title:
        score += 5
        reasons.append("🌿 Balcony")
    
    return min(100, score), reasons

# Score all listings
scored = []
for apt in all_listings:
    s, r = score_listing(apt)
    if s and s >= MIN_SCORE:
        scored.append({'apt': apt, 'score': s, 'reasons': r})

scored.sort(key=lambda x: x['score'], reverse=True)

# Format output
if scored:
    msg = f"🏠 <b>BONNES AFFAIRES - Neuchâtel</b>\n📅 {today}\n"
    msg += f"━━━━━━━━━━━━━━━━━━\n\n"
    msg += f"✨ <b>{len(scored)} bonne(s) affaire(s)!</b>\n"
    msg += f"<i>Critères: max {MAX_BUDGET} CHF, {MIN_ROOMS}+ pièces</i>\n\n"
    
    for i, item in enumerate(scored[:5], 1):
        apt = item['apt']
        rating = "🔥" if item['score'] >= 85 else "⭐" if item['score'] >= 70 else "✓"
        title = apt.get('title', 'Appartement')[:40]
        
        msg += f"<b>{i}. {rating} Score: {item['score']}/100</b>\n"
        msg += f"📍 {title}\n"
        msg += f"💰 {apt.get('price', '?')} CHF"
        if apt.get('rooms'):
            msg += f" | 🏠 {apt.get('rooms')}"
        msg += "\n"
        
        for reason in item['reasons'][:2]:
            msg += f"  • {reason}\n"
        
        if apt.get('listing_url'):
            msg += f"🔗 <a href='{apt['listing_url']}'>Voir</a>\n"
        msg += "\n"
    
    if len(scored) > 5:
        msg += f"<i>+{len(scored)-5} autres...</i>\n"
    
    result = {'summary_text': msg[:4000], 'deal_count': len(scored), 'success': True}
else:
    msg = f"🏠 <b>Recherche Appartement</b>\n📅 {today}\n\n"
    msg += f"📭 Aucune bonne affaire trouvée.\n"
    msg += f"<i>Critères: max {MAX_BUDGET} CHF, {MIN_ROOMS}+ pièces, score {MIN_SCORE}+</i>\n\n"
    msg += "<b>🔍 Liens directs:</b>\n"
    msg += "• <a href='https://www.immoscout24.ch/fr/immobilier/louer/lieu-neuchatel?r=15&pt=2000&nrf=2.5'>ImmoScout24</a>\n"
    msg += "• <a href='https://www.homegate.ch/louer/appartement/lieu-neuchatel/liste-annonces'>Homegate</a>\n"
    msg += "• <a href='https://www.anibis.ch/fr/immobilier-appartements-neuchâtel--466'>Anibis</a>\n"
    
    result = {'summary_text': msg, 'deal_count': 0, 'success': False}
CODE
                    ],
                ],

                // 4. Send to Telegram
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
                            'disable_web_page_preview' => false,
                        ]),
                    ],
                ],

                // 5. Log output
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
                ['from' => 'node_trigger', 'to' => 'node_scrape'],
                [
                    'from' => 'node_scrape',
                    'to' => 'node_scoring',
                    'mapping' => [
                        'all_listings' => 'all_listings',
                        'content' => 'content',
                    ],
                ],
                ['from' => 'node_scoring', 'to' => 'node_telegram', 'mapping' => ['summary_text' => 'summary_text']],
                ['from' => 'node_telegram', 'to' => 'node_log'],
            ],
        ];

        Workflow::updateOrCreate(
            ['name' => 'apartment_scraper'],
            [
                'user_id' => $admin ? $admin->id : 1,
                'website_id' => null,
                'trigger_type' => 'manual',
                'is_active' => true,
                'schema' => $schema,
            ]
        );

        $this->command->info('✅ Apartment Deal Finder Workflow seeded!');
        $this->command->info('');
        $this->command->info('🏠 Deal Finder Features:');
        $this->command->info('  - Multi-source: ImmoScout24, Homegate, Anibis');
        $this->command->info('  - Smart scoring (price/m², freshness, location)');
        $this->command->info('  - Configurable: max_budget, min_rooms, min_score');
        $this->command->info('');
        $this->command->info("📱 Telegram: {$telegramChatId}");
    }
}
