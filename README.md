# Immune 2.0

**The Vision**: A self-hosted AI platform where anyone can build websites, automate content, and deploy intelligent workflows—without writing code. Think Webflow meets Zapier meets local LLMs.

---

## 🎯 Core Philosophy

| Principle | Implementation |
|-----------|----------------|
| **No-Code First** | Visual editors for everything: sites, workflows, data |
| **AI-Native** | LLMs are first-class citizens, not bolt-ons |
| **Self-Hosted** | Full control, no external dependencies, privacy-first |
| **Distributed** | Workers can run anywhere (local, cloud, edge) |

---

## 🏗 Architecture Overview

```
┌───────────────────────────────────────────────────────────────────┐
│                         USER LAYER                                 │
│  Browser → Blade/HTMX → Vanilla JS → Real-time updates             │
└─────────────────────────────┬─────────────────────────────────────┘
                              │
┌─────────────────────────────▼─────────────────────────────────────┐
│                      LARAVEL CORE (PHP)                           │
│  ┌─────────────┐  ┌──────────────┐  ┌────────────────┐            │
│  │   Domains   │  │  Controllers │  │    Services    │            │
│  │ Publishing  │  │  60+ HTTP    │  │  Queue Jobs    │            │
│  │ Intelligence│  │  handlers    │  │  API clients   │            │
│  │ Commerce    │  │              │  │                │            │
│  │ Platform    │  │              │  │                │            │
│  └─────────────┘  └──────────────┘  └────────────────┘            │
└─────────────────────────────┬─────────────────────────────────────┘
                              │ WebSocket + REST API
┌─────────────────────────────▼─────────────────────────────────────┐
│                    PYTHON WORKER LAYER                            │
│                                                                   │
│   ┌──────────────┐         ┌──────────────────────────────────┐   │
│   │   main.py    │◄───────►│  slv/ (Slave Workers)            │   │
│   │  WS Master   │  tasks  │  ├── services/                   │   │
│   │  (central)   │◄───────►│  │   ├── video/    # MP4 gen     │   │
│   │              │  results│  │   ├── audio.py  # TTS         │   │
│   └──────────────┘         │  │   ├── scraping.py             │   │
│         ▲                  │  │   └── browser_animation.py    │   │
│         │                  │  └── workflow/   # Node handlers │   │
│    Can run on              └──────────────────────────────────┘   │
│   different machines!           Can scale horizontally!           │
└───────────────────────────────────────────────────────────────────┘
```

### Distributed Design

The `slv/` (slave) workers are **location-independent**:
- Run locally for development
- Deploy to cloud VMs for production
- Scale horizontally by spawning more workers
- Workers auto-connect to the master via WebSocket

---

## 🌐 System Synergy: The Recursive Engine

Immune 2.0 is not just a collection of tools; it is a **recursive engine for digital creation**. The roadmap converges towards a unified **"Spatial Operating System"** where abstract code becomes perceptible space.

### 🌌 The Grand Abstraction
We are moving towards a level of abstraction where the platform manages itself. The synergy between components creates a synthetic lifecycle:

1.  **The Senses (Distributed Workers)**
    *   *Role*: The platform's nervous system.
    *   *Action*: Sprawling out via **Telegram & Scrapers**, workers gather raw signal—user voice notes, market data, web content—and feed it into the core.
    *   *Synergy*: These run on edge devices, collecting distinct local context to feed the global brain.

2.  **The Brain (Workflow Engine + LLM)**
    *   *Role*: The cognitive processor.
    *   *Action*: Raw signal is processed by **Workflows**. LLMs analyze, summarize, and structure data.
    *   *Synergy*: It decides *what* to create based on input, triggering the appropriate generative pipelines without human intervention.

3.  **The Voice & Visage (TTS & Video)**
    *   *Role*: The expression layer.
    *   *Action*: Structured thought is transmuted into media. **TTS** gives it a voice; **Video Gen** gives it a face using dynamic, cinematic templates.
    *   *Synergy*: Content becomes engaging and "alive" before it even reaches the UI.

4.  **The Structure (Website Builder)**
    *   *Role*: The crystallization of information.
    *   *Action*: The **Builder** doesn't just edit pages; it is the destination where all generated media automatically settles into coherent, styled structures.
    *   *Synergy*: Documentation sites, portfolios, or news aggregators build themselves as new content flows in.

5.  **The Scene (3D World / `/scene`)**
    *   *Role*: The ultimate visualization.
    *   *Future*: A 3D environment that represents your digital empire spatially.
        *   **Sites** appear as structures.
        *   **Workflows** appear as logistics/traffic between structures.
        *   **Workers** appear as active inhabitants.
    *   *Goal*: To "walk" through your backend, visually debugging flows and observing the health of your digital ecosystem.

---

## 📁 Project Structure

```
immune-2/
├── app/
│   ├── Domains/                    # Domain-Driven Design modules
│   │   ├── Publishing/             #   Articles, translations, SEO, media
│   │   ├── Intelligence/           #   Workflows, agents, nodes, chat
│   │   ├── Commerce/               #   Products, orders, payments, cart
│   │   ├── Platform/               #   Sites, pages, components, themes
│   │   ├── Identity/               #   Users, auth, sessions
│   │   ├── Trading/                #   Market data, Binance (optional)
│   │   └── Arcade/                 #   Games, flashcards, gamification
│   ├── Http/Controllers/           # Request handlers (60+ controllers)
│   └── Services/                   # Cross-cutting business logic
│
├── python_backend/
│   ├── main.py                     # WebSocket master (task router)
│   ├── run.py                      # Worker process launcher
│   └── slv/                        # 🔥 AI Worker Package
│       ├── config.py               #   Environment & API config
│       ├── main.py                 #   Worker entry point
│       ├── services/
│       │   ├── video/              #   Video pipeline (segments, captions)
│       │   ├── audio.py            #   TTS (gTTS, voice cloning)
│       │   ├── scraping.py         #   Playwright + BeautifulSoup
│       │   ├── browser_animation.py#   GSAP/CSS → Puppeteer → frames
│       │   ├── visual_factory.py   #   Strategy router for visuals
│       │   └── motion_graphics.py  #   PIL-based diagrams
│       └── workflow/               #   Node execution handlers
│
├── resources/views/
│   ├── builder/                    # Website builder UI
│   ├── workflows/                  # Workflow editor canvas
│   └── articles/                   # Content display & editing
│
├── database/
│   ├── migrations/                 # 100+ schema migrations
│   └── seeders/                    # Workflow & content seeders
│
└── routes/
    ├── web.php                     # Main web routes
    ├── api.php                     # REST API endpoints
    └── htmx.php                    # HTMX partial responses
```

---

## ⚡ Tech Stack

| Component | Technology | Why |
|-----------|------------|-----|
| **Backend** | Laravel 10 / PHP 8.2 | Rapid development, Eloquent ORM, queues |
| **Database** | MySQL | Relational data, transactions |
| **AI Runtime** | Python 3 | ML ecosystem, LLM libraries |
| **LLM** | Ollama (Gemma 3, Qwen) | Local inference, no API costs |
| **Frontend** | Blade + HTMX + Vanilla JS | Server-rendered + partial updates |
| **Styling** | Bootstrap 5 | Responsive, themeable |
| **Real-time** | WebSocket + Reverb | Live updates, streaming |
| **Video** | MoviePy + Puppeteer | Programmatic video generation |
| **TTS** | gTTS / Coqui | Multi-voice audio synthesis |
| **Scraping** | Playwright + BS4 | JavaScript-rendered pages |
| **Payments** | Stripe | Checkout, subscriptions |

---

## 🧩 Feature Modules

### 🎨 Website Builder
| Capability | Status |
|------------|--------|
| Drag-drop visual editor | ✅ |
| Desktop/tablet/mobile preview | ✅ |
| Live style controls (padding, colors, fonts) | ✅ |
| Component library (headers, cards, forms) | ✅ |
| Version history & snapshots | ✅ |
| Static ZIP export | ✅ |
| Custom data collections | ✅ |

### 🤖 Workflow Engine
| Capability | Status |
|------------|--------|
| Visual node-based editor | ✅ |
| 10+ node types (search, scrape, LLM, code, HTTP) | ✅ |
| Real-time execution tracking | ✅ |
| Conditional branching & loops | ✅ |
| Queue-based background processing | ✅ |
| Telegram bot triggers | ✅ |
| Scheduled execution | 🚧 |

### 📝 Content Generation
| Type | Pipeline | Output |
|------|----------|--------|
| **Articles** | LLM → Structured Markdown | Rich text with widgets, tables, timelines |
| **Audio** | Text → TTS Engine → MP3 | Voice narration in multiple languages |
| **Video** | Article → Segments → Animations → MP4 | Captioned videos with visuals |

### 🔌 Integrations
| Service | Purpose |
|---------|---------|
| **Telegram** | Bot commands, TTS, interactive menus |
| **Stripe** | E-commerce payments |
| **DuckDuckGo** | Web search in workflows |
| **Binance** | Market data (optional) |

---

## 🧠 Smart Code Patterns

The codebase uses several patterns for resilience, performance, and data safety:

### Caching

| Layer | Implementation | Example |
|-------|----------------|---------|
| **Laravel** | `Cache::remember()` | Admin dashboard stats cached 5min |
| **Feed/Nav** | Per-locale + auth-aware keys | `feed_navbar_items_{locale}_{auth}` |
| **Python** | File-based JSON cache | Trading data cached daily (`trading_cache.json`) |
| **Agent IDs** | In-memory dict | `AgentMemory._agent_id_cache` avoids repeated API calls |

```php
// Example: AdminController.php
$data = Cache::remember('admin_dashboard_index', 5, fn() => [...]);
```

### Fallback Chains

When primary methods fail, the system gracefully degrades:

| Service | Primary | Fallback |
|---------|---------|----------|
| **TTS Audio** | Coqui (voice cloning) | gTTS (basic) |
| **Video Segments** | LLM-analyzed content | Sentence splitting |
| **Video Highlights** | AI extraction | Simple sentence selection |
| **Visual Generation** | Browser animation | PIL diagrams → static image |
| **Workflow Inputs** | Typed params | `fallback_text` from any input |

```python
# Example: audio.py
if not use_fallback:
    try:
        audio = tts.synthesize(text, voice_sample)
    except:
        use_fallback = True  # Switch to gTTS
if use_fallback:
    audio = gTTS(text, lang=lang).save(path)
```

### Recovery & Restore

| Feature | How it works |
|---------|--------------|
| **Soft Deletes** | Articles, Products, DataRecords use `SoftDeletes` trait |
| **Site Restore** | `SitesController::restore()` recovers deleted sites |
| **Article Restore** | HTMX endpoint `article/{id}/restore` |
| **Version Restore** | `WebsiteVersionController::restore()` rolls back to snapshots |
| **Snapshots** | Full ZIP backups via `SnapshotController` |

```php
// Models with soft deletes (can be restored)
Article::class        // use SoftDeletes
Product::class        // use SoftDeletes  
DataRecord::class     // use SoftDeletes
```

### Smart Upserts

Seeders and controllers use `updateOrCreate` for idempotent operations:

```php
// Safe re-seeding: won't duplicate, just updates
Workflow::updateOrCreate(['slug' => 'article-gen'], [...]);
SiteText::updateOrCreate(['key' => $key], ['value' => $value]);
User::updateOrCreate(['email' => $email], [...]);
```

### Retry Logic

| Component | Retry Strategy |
|-----------|----------------|
| **Queue Jobs** | `retry_after: 90s` (database), `900s` (Redis) |
| **AI Chat** | Frontend retry button + `retryCount` tracking |
| **Scraping** | `asyncio.sleep(1)` between attempts |
| **LLM Calls** | Fallback to markdown if JSON parse fails |

---

## 🗂 Key Files Reference

### Controllers (Laravel)
| File | Purpose |
|------|---------|
| `WebsiteBuilderController` | Page editor, components, preview |
| `WorkflowController` | Workflow CRUD & execution |
| `StandaloneWorkflowController` | Site-independent workflows |
| `ArticleAudioController` | Generate article audio |
| `ArticleVideoController` | Generate article video |
| `TelegramWebhookController` | Handle Telegram bot events |
| `ChatController` | AI chat interface |

### Python Services
| File | Purpose |
|------|---------|
| `slv/services/audio.py` | Multi-engine TTS with voice cloning |
| `slv/services/video/` | Segment-based video composition |
| `slv/services/scraping.py` | Web scraping with anti-detection |
| `slv/services/browser_animation.py` | CSS/GSAP animations via browser |
| `slv/services/visual_factory.py` | Routes visual generation strategy |
| `slv/workflow/handlers.py` | Workflow node execution logic |

### Seeders (Pre-built Workflows)
| Seeder | What it creates |
|--------|-----------------|
| `StarterSeeder` | Base site structure |
| `ArticleGeneratorSeeder` | AI article generation workflow |
| `AudioWorkflowSeeder` | Text-to-speech workflow |
| `ArticleVideoWorkflowSeeder` | Video generation workflow |
| `TelegramTTSWorkflowSeeder` | Telegram voice message bot |
| `ApartmentScraperWorkflowSeeder` | Real estate scraping pipeline |
| `NewsInjectorWorkflowSeeder` | News aggregation workflow |

---

## 🚀 Quick Start

```bash
# 1. Clone
git clone https://github.com/SchallenbeGa/immune-2.git && cd immune-2

# 2. Install dependencies
composer install
npm install && npm run build
pip3 install -r python_backend/requirements.txt

# 3. Configure
cp .env.example .env
php artisan key:generate
# Edit .env → set DB_DATABASE, DB_USERNAME, DB_PASSWORD

# 4. Database
php artisan migrate
php artisan db:seed --class=StarterSeeder

# 5. Start services (3 terminals)
php artisan serve                      # Laravel      → http://localhost:8000
cd python_backend && python3 main.py   # WS Master    → ws://localhost:8765
cd python_backend && python3 run.py    # AI Worker    → connects to master
```

### Optional: AI Workflows
```bash
php artisan db:seed --class=ArticleGeneratorSeeder
php artisan db:seed --class=AudioWorkflowSeeder
php artisan db:seed --class=ArticleVideoWorkflowSeeder
```

---

## ⚙️ Configuration

### Laravel `.env`
```env
APP_URL=http://localhost:8000
DB_CONNECTION=mysql
DB_DATABASE=immune
QUEUE_CONNECTION=database

# Real-time (Reverb)
REVERB_APP_ID=my-app
REVERB_APP_KEY=my-key
REVERB_APP_SECRET=my-secret

# Optional: Stripe
STRIPE_KEY=pk_...
STRIPE_SECRET=sk_...
```

### Python `slv/config.py`
```python
LARAVEL_API_BASE_URL = "http://localhost:8000"      # Laravel API
LLM_API_URL = "http://localhost:11434/api/chat"     # Ollama endpoint
LLM_MODEL = "gemma3:latest"                          # LLM model name
MASTER_WS_URL = "ws://localhost:8765"               # Master server
```

For **distributed deployment**, point `MASTER_WS_URL` to your central server and run `slv` workers on any machine.

---

## 🛠 Dev Commands

```bash
# Laravel
php artisan tinker              # Interactive REPL
php artisan queue:work          # Process background jobs
php artisan migrate:fresh --seed # Reset database
php artisan route:list          # Show all routes

# Frontend
npm run dev                     # Vite dev server with HMR

# Python
cd python_backend
python3 -m pytest               # Run tests
python3 test_video_gen.py       # Test video generation
```

---

## 🗺 Roadmap

| Phase | Focus | Status |
|-------|-------|--------|
| 1-2 | Core platform, auth, sites dashboard | ✅ |
| 3 | Enhanced builder (styles, snapshots, export) | ✅ |
| 4-5 | Workflow engine, node types, real-time | ✅ |
| 6 | Video/audio generation | ✅ |
| 7 | Advanced database relations | 🚧 |
| 8 | Form builder | 🚧 |
| 9 | Multi-LLM support (OpenAI, Claude) | 🚧 |
| 10 | Workflow marketplace | 📋 |

---

## 📄 License

MIT

---

## 🙏 Built With

Laravel • Ollama • MoviePy • Playwright • BeautifulSoup • Alpine.js • Bootstrap
