# Python Backend Documentation

## Architecture Overview

The Python backend operates as a **Distributed Worker System**, handling computationally intensive and AI-driven tasks that are decoupled from the main Laravel application. It communicates via WebSockets.

### Core Components

- **Master (`main.py`)**: The central WebSocket server that acts as a task router. It receives tasks from Laravel and dispatches them to available workers.
- **Worker (`run.py` / `slv/main.py`)**: The slave process that executes the actual tasks. It connects to the Master and listens for incoming jobs.

## Directory Structure

```
python_backend/
├── main.py                 # WebSocket Master Server
├── run.py                  # Worker Entry Point
├── slv/                    # Slave Worker Package
│   ├── services/           # Service Implementations
│   │   ├── video/          # Video generation pipeline
│   │   ├── audio.py        # TTS and Voice Cloning
│   │   ├── scraping.py     # Browser automation (Playwright)
│   │   ├── browser_animation.py # Visuals via browser rendering
│   │   └── session_recorder.py  # Session replay logic
│   └── workflow/           # Node execution handlers
```

## AI Services

### 1. Video Generation (`slv/services/video/`)
Composes videos from articles or text.
- Segments logic to split text into scenes.
- Integrates with `browser_animation.py` for visual assets.
- Uses `moviepy` for final assembly.

## WebSocket Protocol

The Python Master (`main.py`) acts as a WebSocket server handling communication between Clients (frontend/users) and Slaves (Python workers).

**Endpoints:**
- **Clients**: `ws://<BIND_ADDRESS>:8765`
- **Slaves**: `ws://<BIND_ADDRESS>:9001`

**Event Types (Client -> Master):**

| Event Type | Description | Payload Structure |
| :--- | :--- | :--- |
| `user_message` | Standard chat request. | `{ "data": { "user_query": "...", "conversation_id": "...", "request_id": 123, "user_id": 1 } }` |
| `task_request` | General AI task execution. | `{ "data": { "type": "...", "params": { ... } } }` |
| `tts_request` | Text-to-Speech generation. | `{ "data": { "text": "...", "voice_id": "..." } }` |
| `workflow_chat_request` | Agentic Workflow Step. | `{ "data": { "conversation_id": "...", "input": "..." } }` |

**Slave Routing:**
- The Master maintains a list of `slaves_idle` and `slaves_busy`.
- When a request arrives, an idle slave is popped, linked to the client, and the message is forwarded.
- If no slave is available, an error event is returned to the client.

## Video Generation Pipeline

The video service (`slv/services/video/`) transforms text articles into TikTok-style videos.

**Key Components:**
- **Generator (`generator.py`)**: Orchestrates the pipeline.
- **Analysis (`analysis.py`)**: Uses LLM (`gemma3`) to extract "viral" highlights.
- **Visuals**: Uses HTML templates rendered via Playwright.

**Pipeline Steps:**
1.  **Ingestion**: `generate_video_from_article_id(article_id)` fetches content from Laravel.
2.  **Analysis**: `analyze_for_highlights()` breaks text into segments (Quote, Stats, Timeline, etc.).
3.  **Project State**: `create_highlight_project()` builds a JSON state with tracks (Audio, Video, Overlay, Music).
4.  **Asset Generation**: 
    - **Audio**: TTS (Coqui/gTTS) for each segment narration.
    - **Visuals**: `generate_ai_html_only()` creates an HTML file from templates (`quote.html`, etc.) for each segment.
5.  **Rendering**: `render_project()`:
    - Renders HTML clips to MP4 using Playwright.
    - Concatenates Video, Audio, and Music clips using `moviepy`.
6.  **Export**: Saves the final MP4 to `storage/app/public/videos` and returns the path.

**Diagram Types:**
Supported visual templates: `quote`, `stats`, `flowchart`, `comparison`, `timeline`, `infographic`, `social`, `definition`, `quiz`, `news`.

### 2. Audio Service (`slv/services/audio.py`)
Handles Text-to-Speech operations.
- Supports multiple engines (e.g., gTTS, Coqui).
- Implements voice cloning capabilities.

### 3. Scraping Service (`slv/services/scraping.py`)
Advanced web scraping.
- Uses **Playwright** for rendering JavaScript.
- Implements anti-detection mechanisms.

### 4. Browser Animation (`slv/services/browser_animation.py`)
Generates high-quality visuals by rendering HTML/CSS/GSAP in a headless browser and capturing screenshots/screencasts. This allows for web-native design tools to create video assets.

### 5. Session Recorder (`slv/services/session_recorder.py`)
Processes session replay data (rrweb events) to generate video files of user sessions.

## Comprehensive File Inventory

### Core
- `python_backend/main.py`
- `python_backend/run.py`
- `python_backend/create_assets.py`
- `python_backend/reproduce_highlight_video.py`
- `python_backend/reproduce_render.py`
- `python_backend/tools_config.py`

### Package (`slv/`)
- `python_backend/slv/__init__.py`
- `python_backend/slv/auth.py`
- `python_backend/slv/config.py`
- `python_backend/slv/main.py`
- `python_backend/slv/agents/__init__.py`
- `python_backend/slv/agents/llm.py`
- `python_backend/slv/agents/memory.py`
- `python_backend/slv/core/__init__.py`
- `python_backend/slv/core/database.py`
- `python_backend/slv/core/utils.py`

### Services (`slv/services/`)
- `python_backend/slv/services/__init__.py`
- `python_backend/slv/services/animation.py`
- `python_backend/slv/services/audio.py`
- `python_backend/slv/services/browser_animation.py`
- `python_backend/slv/services/enhanced_diagrams.py`
- `python_backend/slv/services/gold_scorer.py`
- `python_backend/slv/services/motion_graphics.py`
- `python_backend/slv/services/scraping.py`
- `python_backend/slv/services/session_recorder.py`
- `python_backend/slv/services/telegram.py`
- `python_backend/slv/services/tools.py`
- `python_backend/slv/services/visual_factory.py`
- `python_backend/slv/services/animation_engine/__init__.py`
- `python_backend/slv/services/animation_engine/scene.py`

### Video Pipeline (`slv/services/video/`)
- `python_backend/slv/services/video/__init__.py`
- `python_backend/slv/services/video/ai_templates.py`
- `python_backend/slv/services/video/analysis.py`
- `python_backend/slv/services/video/compositor.py`
- `python_backend/slv/services/video/config.py`
- `python_backend/slv/services/video/diagrams.py`
- `python_backend/slv/services/video/generator.py`
- `python_backend/slv/services/video/test_fix.py`
- `python_backend/slv/services/video/visuals.py`
- `python_backend/slv/services/video/web_visuals.py`

### Workflow Engine (`slv/workflow/`)
- `python_backend/slv/workflow/__init__.py`
- `python_backend/slv/workflow/engine.py`
- `python_backend/slv/workflow/handlers.py`
- `python_backend/slv/workflow/nodes.py`
- `python_backend/slv/workflow/video_clip_handler.py`

### Test Scripts
- `python_backend/test_audio_debug.py`
- `python_backend/test_full_flow.py`
- `python_backend/test_template_gen.py`
- `python_backend/test_video_gen.py`
- `python_backend/verify_html_flow.py`
- `python_backend/verify_phase2.py`
- `python_backend/verify_phase3.py`
- `python_backend/verify_phase4.py`
- `python_backend/verify_phase5.py`
- `python_backend/verify_phase6.py`
- `python_backend/verify_story.py`
- `python_backend/verify_telegram.py`
- `python_backend/verify_upload.py`
- `python_backend/verify_video_gen.py`
