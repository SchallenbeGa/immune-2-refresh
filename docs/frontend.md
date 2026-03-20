# Frontend Documentation

## Technology Stack

The Immune 2.0 frontend uses a hybrid approach to deliver a fast, dynamic user experience without the complexity of a full SPA (Single Page Application) framework everywhere.

- **Blade Templates**: Server-side rendering for the initial page structure.
- **HTMX**: Handles dynamic interactions by swapping HTML partials from the server. This allows for SPA-like feel (page transitions, soft refreshes) while keeping logic on the backend.
- **Vanilla JavaScript**: Used for client-side interactivity where HTMX is not sufficient.
- **Bootstrap 5**: The primary CSS framework for styling.

## 3D Scene Architecture (`resources/js/scene/`)

The 3D environment is built on **Three.js** and manages a persistent world state synchronized via WebSockets.

### Core Loop (`SceneManager.js`)
- **Initialization**: Sets up the Renderer, Camera, Composer (Bloom/Post-processing), and Lighting (Day/Night cycle).
- **Update Loop**:
    - Updates `PlayerController` (physics/movement).
    - Updates `EntityManager` (agents, NPCs).
    - Updates `TerrainChunkManager` (infinite terrain generation).
    - Renders the scene + post-processing.
    - Checks for interaction triggers.

### Key Components
- **InputManager**: Maps keyboard/mouse events to actions (e.g., 'F' for flashlight, 'Enter' for chat).
- **NetworkManager**: Syncs world state (agent positions, chat messages) with the Laravel/Python backend.
- **EntityManager**: Handles spawning/despawning of `gltf` assets and simple mesh entities.

## Canvas Builder (`resources/js/builder/`)

A visual node graph editor for designing Agent Workflows.

### Architecture (`GraphManager.js`)
- **Hybrid Rendering**:
    - **Nodes**: HTML elements (divs) for accessibility and CSS styling.
    - **Connections**: SVG paths (Bezier curves) for smooth lines between ports.
- **State Management**: Tracks `nodes`, `connections`, `panX`, `panY`, and `scale`.
- **Interaction**:
    - **Drag & Drop**: Uses HTML5 Drag API for adding nodes from the sidebar.
    - **Pan & Zoom**: Custom implementation handling CSS transforms on the workspace layers.
    - **AI Workflow Generation**: Integrated chat interface (`workflow_generated` event) allows users to prompt an AI agent to dynamically generate workflow nodes and connections on the canvas.


## Session Recording

The frontend includes a custom recording script (based on `rrweb`) for capturing user sessions, particularly for the Shopify integration.
- **Recorder**: Captures DOM mutations and inputs.
- **Replayer**: Reconstructs the session for viewing.

## Video Editor

A specialized frontend interface for the video generation workflow.
- Located in `resources/views/video-editor` (inferred).
- Uses drag-and-drop interfaces for arranging video segments.

## Comprehensive File Inventory

### JavaScript (`resources/js`)

**Core & Immune**
- `resources/js/app.js`
- `resources/js/bootstrap.js`
- `resources/js/chat-app.js`

- `resources/js/fraud-detector.js`
- `resources/js/guest.js`
- `resources/js/inline-toolbar.js`

- `resources/js/scene.js`
- `resources/js/word-game.js`
- `resources/js/word-match-game.js`
- `resources/js/immune/Core.js`
- `resources/js/immune/config.js`
- `resources/js/immune/runtime.js`
- `resources/js/immune/debug/Logger.js`
- `resources/js/immune/events/Bus.js`
- `resources/js/immune/network/SocketClient.js`
- `resources/js/immune/ui/ChatManager.js`
- `resources/js/immune/utils/ColorUtils.js`

**Canvas Engine**
- `resources/js/immune/canvas/Engine.js`
- `resources/js/immune/canvas/Input.js`
- `resources/js/immune/canvas/Transformer.js`
- `resources/js/immune/canvas/history/Stack.js`
- `resources/js/immune/canvas/math/Matrix3.js`
- `resources/js/immune/canvas/math/Vector2.js`
- `resources/js/immune/canvas/nodes/BaseNode.js`
- `resources/js/immune/canvas/nodes/ImageNode.js`
- `resources/js/immune/canvas/nodes/LineNode.js`
- `resources/js/immune/canvas/nodes/ShapeNode.js`
- `resources/js/immune/canvas/nodes/TextNode.js`

**Builder**
- `resources/js/builder/GraphManager.js`
- `resources/js/builder/NodeRenderer.js`
- `resources/js/builder/SocketHandler.js`
- `resources/js/builder/Templates.js`
- `resources/js/agent-builder.js`

**3D Engine (`scene`)**
- `resources/js/scene/Decorations.js`
- `resources/js/scene/PlayerBot.js`
- `resources/js/scene/PlayerController.js`
- `resources/js/scene/WorldBuilder.js`
- `resources/js/scene/index.js`
- `resources/js/scene/animals/Bear.js`
- `resources/js/scene/animals/Deer.js`
- `resources/js/scene/animals/Raccoon.js`
- `resources/js/scene/animals/index.js`
- `resources/js/scene/buildings/Structures.js`
- `resources/js/scene/buildings/index.js`
- `resources/js/scene/core/InputManager.js`
- `resources/js/scene/core/SceneManager.js`
- `resources/js/scene/environment/BiomeManager.js`
- `resources/js/scene/environment/Particles.js`
- `resources/js/scene/environment/Terrain.js`
- `resources/js/scene/environment/TerrainChunk.js`
- `resources/js/scene/environment/TerrainChunkManager.js`
- `resources/js/scene/environment/Vegetation.js`
- `resources/js/scene/environment/index.js`
- `resources/js/scene/lighting/Atmosphere.js`
- `resources/js/scene/lighting/index.js`
- `resources/js/scene/managers/EntityManager.js`
- `resources/js/scene/managers/SimulationManager.js`
- `resources/js/scene/network/NetworkManager.js`
- `resources/js/scene/ui/UIManager.js`
- `resources/js/scene/utils/FurShader.js`
- `resources/js/scene/utils/SeededRandom.js`

**Editors**
- `resources/js/editor/easy-form.js`
- `resources/js/video-editor/Canvas.js`
- `resources/js/video-editor/Storyboard.js`
- `resources/js/video-editor/Timeline.js`
- `resources/js/video-editor/index.js`
- `resources/js/visual-editor/blocks/DesignBlock.js`
- `resources/js/visual-editor/blocks/StyleBlock.js`
- `resources/js/visual-editor/index.js`

### Views (`resources/views`)

**Auth**
- `resources/views/auth/sign-in/index.blade.php`
- `resources/views/auth/sign-in/partials/form-fields.blade.php`
- `resources/views/auth/sign-in/partials/index.blade.php`
- `resources/views/auth/sign-up/index.blade.php`
- `resources/views/auth/sign-up/partials/form-fields.blade.php`
- `resources/views/auth/sign-up/partials/index.blade.php`
- `resources/views/auth/verify-email-notice.blade.php`

**Admin**
- `resources/views/administration/activity.blade.php`
- `resources/views/administration/agents.blade.php`
- `resources/views/administration/appearance/index.blade.php`
- `resources/views/administration/articles/edit.blade.php`
- `resources/views/administration/articles/write.blade.php`
- `resources/views/administration/create.blade.php`
- `resources/views/administration/edit.blade.php`
- `resources/views/administration/features/index.blade.php`
- `resources/views/administration/index.blade.php`
- `resources/views/administration/list.blade.php`
- `resources/views/administration/media/index.blade.php`
- `resources/views/administration/navigation/index.blade.php`
- `resources/views/administration/pages/index.blade.php`
- `resources/views/administration/partials/model-stats.blade.php`
- `resources/views/administration/partials/sidebar.blade.php`
- `resources/views/administration/products/index.blade.php`
- `resources/views/administration/seo-manager/ideas.blade.php`
- `resources/views/administration/seo-manager/index.blade.php`
- `resources/views/administration/seo-manager/keywords.blade.php`
- `resources/views/administration/seo/index.blade.php`
- `resources/views/administration/snapshots/index.blade.php`
- `resources/views/administration/stat.blade.php`

**Builder**
- `resources/views/builder/canvas.blade.php`
- `resources/views/builder/database/entries.blade.php`
- `resources/views/builder/database/entry-form.blade.php`
- `resources/views/builder/database/index.blade.php`
- `resources/views/builder/database/schema.blade.php`
- `resources/views/builder/edit.blade.php`
- `resources/views/builder/flow.blade.php`
- `resources/views/builder/partials/block-settings.blade.php`
- `resources/views/builder/partials/block.blade.php`
- `resources/views/builder/partials/component-renderer.blade.php`
- `resources/views/builder/partials/navbar.blade.php`
- `resources/views/builder/partials/page-list.blade.php`
- `resources/views/builder/partials/settings-form.blade.php`
- `resources/views/builder/partials/sidebar-left.blade.php`
- `resources/views/builder/preview.blade.php`
- `resources/views/builder/workflows/editor.blade.php`
- `resources/views/builder/workflows/index.blade.php`

**Components**
- `resources/views/components/ad-slot.blade.php`
- `resources/views/components/article/layout.blade.php`
- `resources/views/components/article/scripts.blade.php`
- `resources/views/components/article/styles.blade.php`
- `resources/views/components/article/tip.blade.php`
- `resources/views/components/block-renderer.blade.php`
- `resources/views/components/blocks/accordion.blade.php`
- `resources/views/components/blocks/audio.blade.php`
- `resources/views/components/blocks/blockquote.blade.php`
- `resources/views/components/blocks/blog-list.blade.php`
- `resources/views/components/blocks/button.blade.php`
- `resources/views/components/blocks/card.blade.php`
- `resources/views/components/blocks/cart-view.blade.php`
- `resources/views/components/blocks/chart.blade.php`
- `resources/views/components/blocks/chat-bubble.blade.php`
- `resources/views/components/blocks/code.blade.php`
- `resources/views/components/blocks/columns.blade.php`
- `resources/views/components/blocks/container.blade.php`
- `resources/views/components/blocks/data-list.blade.php`
- `resources/views/components/blocks/design.blade.php`
- `resources/views/components/blocks/faq.blade.php`
- `resources/views/components/blocks/feed.blade.php`
- `resources/views/components/blocks/footnote.blade.php`
- `resources/views/components/blocks/gauge.blade.php`
- `resources/views/components/blocks/grid.blade.php`
- `resources/views/components/blocks/h1.blade.php`
- `resources/views/components/blocks/h2.blade.php`
- `resources/views/components/blocks/h3.blade.php`
- `resources/views/components/blocks/header.blade.php`
- `resources/views/components/blocks/heading.blade.php`
- `resources/views/components/blocks/image.blade.php`
- `resources/views/components/blocks/list.blade.php`
- `resources/views/components/blocks/paragraph.blade.php`
- `resources/views/components/blocks/pricing-table.blade.php`
- `resources/views/components/blocks/progress-bar.blade.php`
- `resources/views/components/blocks/section.blade.php`
- `resources/views/components/blocks/shop-grid.blade.php`
- `resources/views/components/blocks/style.blade.php`
- `resources/views/components/blocks/subheading.blade.php`
- `resources/views/components/blocks/table.blade.php`
- `resources/views/components/blocks/tabs.blade.php`
- `resources/views/components/blocks/testimonials.blade.php`
- `resources/views/components/blocks/text.blade.php`
- `resources/views/components/blocks/timeline.blade.php`
- `resources/views/components/blocks/tip.blade.php`
- `resources/views/components/blocks/video.blade.php`
- `resources/views/components/blocks/widgets.blade.php`
- `resources/views/components/builder-navbar.blade.php`
- `resources/views/components/builder/block.blade.php`
- `resources/views/components/editor/loader.blade.php`
- `resources/views/components/editor/script.blade.php`
- `resources/views/components/flashcard-game.blade.php`
- `resources/views/components/form-error-message.blade.php`
- `resources/views/components/form-success-message.blade.php`
- `resources/views/components/htmx/head.blade.php`
- `resources/views/components/main-navbar-tailwind.blade.php`
- `resources/views/components/main-navbar.blade.php`
- `resources/views/components/navbar-items.blade.php`
- `resources/views/components/navbar.blade.php`
- `resources/views/components/redirect.blade.php`
- `resources/views/components/rrweb.blade.php`
- `resources/views/components/table.blade.php`
- `resources/views/components/word-game.blade.php`
- `resources/views/components/word-match-game.blade.php`
- `resources/views/components/writing-game.blade.php`

**Other Views**
- `resources/views/articles/builder.blade.php`
- `resources/views/articles/detail.blade.php`
- `resources/views/articles/partials/...` (see directories)
- `resources/views/chat/...`
- `resources/views/checks/...`
- `resources/views/command_history/index.blade.php`
- `resources/views/dashboard/index.blade.php`
- `resources/views/database/...`
- `resources/views/docs/show.blade.php`
- `resources/views/editor/...`
- `resources/views/errors/...`
- `resources/views/flashcards/index.blade.php`
- `resources/views/home/index.blade.php`
- `resources/views/home/partials/...`
- `resources/views/layouts/...`
- `resources/views/pages/show.blade.php`
- `resources/views/payment/...`

- `resources/views/products/show.blade.php`
- `resources/views/scene/...`
- `resources/views/settings/...`
- `resources/views/shop/index.blade.php`
- `resources/views/site_settings/...`
- `resources/views/site_texts/...`
- `resources/views/sitemap.blade.php`
- `resources/views/sites/...`

- `resources/views/users/...`
- `resources/views/vendor/pagination/...`
- `resources/views/visits/...`
- `resources/views/websites/...`
- `resources/views/workflows/...`
