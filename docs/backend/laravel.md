# Laravel Core Documentation

## Architecture Overview

The backend is built on **Laravel 10**, utilizing a **Domain-Driven Design (DDD)** approach to organize code logically by business context rather than just technical layers.

### Directory Structure

```
app/
├── Domains/           # Business logic grouped by domain
├── Http/              # Request handling (Controllers, Middleware)
├── Services/          # Cross-cutting application services
├── Models/            # (Mostly moved to Domains, but some may exist here)
├── Jobs/              # Queueable jobs
└── Console/           # Artisan commands
```

## Domains

The application is split into the following primary domains:

### 1. Publishing
Handles content creation and management.
- Articles, Translations, SEO metadata.
- Media handling.

### 2. Intelligence
The "Brain" of the system.
- Workflows and Agents.
- Node execution logic.
- Chat interfaces.

### 3. Commerce
E-commerce functionality.
- Products, Orders, Payments (Stripe).
- Cart management.

### 4. Platform
Core site building features.
- Sites, Pages, Components.
- Themes and templates.

### 5. Identity
User management and authentication.
- Users, Roles, Permissions.
- Session handling.

### 6. Arcade
Gamification and interactive elements.
- Games, Flashcards.

### 7. Dev
Developer tools and system utilities.
- Code Reviews, Error Logging.

## Key Services

Services in `app/Services` handle logic that crosses multiple domains or interacts with external systems.

## Key Services

Services in `app/Services` handle logic that crosses multiple domains or interacts with external systems.

## Services Deep Dive

### 1. AIService (`App\Services\AIService`)
Central interface for LLM operations. Supports fallback strategies (Gemini -> Ollama).

**Key Methods:**
- `enhanceArticle(string $title, string $content): array` - Improves clarity and SEO.
- `generateArticle(string $topic, string $intent): array` - Creates full HTML articles from scratch.
- `auditArticle(string $title, string $content, ?string $keyword): array` - Performs SEO audit (E-E-A-T score, missing topics).
- `generateContentStrategy(string $topic): array` - Generates a cluster plan with kommercial/transactional intent.
- `translateContent(string $content, string $targetLang): array` - Translates HTML while preserving structure and IDs.

### 2. BuilderService (`App\Services\BuilderService`)
Manages the structure of `WebsitePage` content JSON. Implements a block-based editor logic.

**Block Operations:**
- `addBlock(WebsitePage $page, array $data)`: Adds a new block (Text, Image, Container).
- `updateBlock(WebsitePage $page, string $blockId, array $data)`: Updates settings or HTML content.
- `moveBlock(WebsitePage $page, string $blockId, ?string $newParentId, int $newIndex)`: Handles drag-and-drop reordering.
- `ensureBlockIds(WebsitePage $page)`: Self-healing method to assign UUIDs to legacy blocks.

### 3. EvolutionService (`App\Services\EvolutionService`)
Runs the simulation for autonomous agents in the 3D Scene.

**Core Loop:**
- `tick()`: Main simulation step. Updates stats (Hunger, Energy) for all agents.
- `evolve(SceneAgent $agent)`: Calculates stat changes based on DNA and current state.
- `triggerAgentConversation($initiator, $responder)`: Dispatches a workflow to start an AI dialogue.
- `mutateDNA($agent, $trait, $amount)`: Adjusts genetic parameters based on experiences (e.g., positive interactions increase sociability).

## Comprehensive File Inventory

### Controllers (`app/Http/Controllers`)
**Admin**
- `app/Http/Controllers/AdminController.php`
- `app/Http/Controllers/DashboardController.php`
- `app/Http/Controllers/SeoManagerController.php`
- `app/Http/Controllers/DatabaseController.php`
- `app/Http/Controllers/CommandHistoryController.php`
- `app/Http/Controllers/ImageUploadController.php`
- `app/Http/Controllers/MediaController.php`
- `app/Http/Controllers/SiteSettingController.php`

**API**
- `app/Http/Controllers/Api/Auth/AuthController.php`
- `app/Http/Controllers/Api/CanvasAIController.php`
- `app/Http/Controllers/Api/CanvasTemplateController.php`
- `app/Http/Controllers/Api/CustomModelAPIController.php`
- `app/Http/Controllers/Api/DatabaseActionController.php`
- `app/Http/Controllers/Api/FlashcardController.php`
- `app/Http/Controllers/Api/GameController.php`
- `app/Http/Controllers/Api/InternalAgentController.php`
- `app/Http/Controllers/Api/MultiplayerController.php`
- `app/Http/Controllers/Api/SceneController.php`
- `app/Http/Controllers/Api/SessionRecordingController.php`
- `app/Http/Controllers/Api/TelegramWebhookController.php`

**Auth & HTMX**
- `app/Http/Controllers/Htmx/HTMXArticleController.php`
- `app/Http/Controllers/Htmx/HTMXEditorController.php`
- `app/Http/Controllers/Htmx/HTMXHomeController.php`
- `app/Http/Controllers/Htmx/HTMXSettingsController.php`
- `app/Http/Controllers/Htmx/HTMXSignInController.php`
- `app/Http/Controllers/Htmx/HTMXSignUpController.php`
- `app/Http/Controllers/Htmx/HTMXUserController.php`
- `app/Http/Controllers/SignInController.php`
- `app/Http/Controllers/SignUpController.php`

**Features**
- `app/Http/Controllers/ArticleController.php`
- `app/Http/Controllers/ArticleAudioController.php`
- `app/Http/Controllers/ArticleGenerationController.php`
- `app/Http/Controllers/ArticleVideoController.php`
- `app/Http/Controllers/AudioController.php`
- `app/Http/Controllers/Builder/BlockController.php`
- `app/Http/Controllers/Builder/PageController.php`

- `app/Http/Controllers/CartController.php`
- `app/Http/Controllers/ChatController.php`
- `app/Http/Controllers/ChatMessageController.php`
- `app/Http/Controllers/ChatWorkflowController.php`
- `app/Http/Controllers/CheckController.php`

- `app/Http/Controllers/CheckoutController.php`
- `app/Http/Controllers/ConversationController.php`
- `app/Http/Controllers/DropshippingController.php`
- `app/Http/Controllers/DynamicRecordController.php`
- `app/Http/Controllers/EditorController.php`
- `app/Http/Controllers/FlashcardController.php`
- `app/Http/Controllers/GameController.php`
- `app/Http/Controllers/HomeController.php`
- `app/Http/Controllers/NavigationController.php`
- `app/Http/Controllers/OrderController.php`
- `app/Http/Controllers/OrdersController.php`
- `app/Http/Controllers/PaymentController.php`
- `app/Http/Controllers/PaymentSettingsController.php`
- `app/Http/Controllers/ProjectFeaturesController.php`
- `app/Http/Controllers/PublicWebsiteController.php`
- `app/Http/Controllers/SceneController.php`
- `app/Http/Controllers/ScriptController.php`
- `app/Http/Controllers/SeoController.php`
- `app/Http/Controllers/SequenceController.php`
- `app/Http/Controllers/SettingsController.php`
- `app/Http/Controllers/SitesController.php`
- `app/Http/Controllers/SnapshotController.php`
- `app/Http/Controllers/StandaloneWorkflowController.php`
- `app/Http/Controllers/UserController.php`
- `app/Http/Controllers/VideoEditorController.php`
- `app/Http/Controllers/VisitController.php`
- `app/Http/Controllers/WebsiteBuilderController.php`
- `app/Http/Controllers/WebsiteVersionController.php`
- `app/Http/Controllers/WorkflowController.php`

### Services (`app/Services`)
- `app/Services/AIService.php`
- `app/Services/BlockParser.php`
- `app/Services/BuilderService.php`
- `app/Services/Canvas/CanvasBuilder.php`
- `app/Services/Checks/BrowserCheckHandler.php`
- `app/Services/Checks/ContentCheckHandler.php`
- `app/Services/Checks/Contracts/CheckHandler.php`
- `app/Services/Checks/DatabaseCheckHandler.php`
- `app/Services/Checks/HttpCheckHandler.php`
- `app/Services/Dropshipping/AliExpressService.php`
- `app/Services/EvolutionService.php`
- `app/Services/FormBuilderService.php`
- `app/Services/LaravelExportService.php`
- `app/Services/PerformanceCollector.php`
- `app/Services/SiteGeneratorService.php`
- `app/Services/StaticExportService.php`
- `app/Services/StripeService.php`

### Domain Models (`app/Domains`)
- `app/Domains/Arcade/Models/Level.php`
- `app/Domains/Arcade/Models/LevelWord.php`
- `app/Domains/Arcade/Models/Room.php`
- `app/Domains/Arcade/Models/RoomPlayer.php`
- `app/Domains/Arcade/Models/UserProgress.php`
- `app/Domains/Arcade/Models/Word.php`
- `app/Domains/Commerce/Models/Attribute.php`
- `app/Domains/Commerce/Models/AttributeValue.php`
- `app/Domains/Commerce/Models/Order.php`
- `app/Domains/Commerce/Models/Payment.php`
- `app/Domains/Commerce/Models/Product.php`
- `app/Domains/Identity/Models/SSOProvider.php`
- `app/Domains/Identity/Models/SessionRecording.php`
- `app/Domains/Identity/Models/User.php`
- `app/Domains/Intelligence/Models/AiRequest.php`
- `app/Domains/Intelligence/Models/CanvasTemplate.php`
- `app/Domains/Intelligence/Models/ChatMessage.php`
- `app/Domains/Intelligence/Models/Conversation.php`
- `app/Domains/Intelligence/Models/SceneAgent.php`
- `app/Domains/Intelligence/Models/SceneObject.php`
- `app/Domains/Intelligence/Models/SceneTrigger.php`
- `app/Domains/Intelligence/Models/Schema.php`
- `app/Domains/Intelligence/Models/Script.php`
- `app/Domains/Intelligence/Models/Sequence.php`
- `app/Domains/Intelligence/Models/Workflow.php`
- `app/Domains/Intelligence/Models/WorkflowNode.php`
- `app/Domains/Intelligence/Models/WorkflowRun.php`
- `app/Domains/Intelligence/Models/WorkflowRunLog.php`
- `app/Domains/Platform/Models/Check.php`
- `app/Domains/Platform/Models/CheckResult.php`
- `app/Domains/Platform/Models/CommandHistory.php`
- `app/Domains/Platform/Models/CustomEntry.php`
- `app/Domains/Platform/Models/CustomModel.php`
- `app/Domains/Platform/Models/DataField.php`
- `app/Domains/Platform/Models/DataModel.php`
- `app/Domains/Platform/Models/DataRecord.php`
- `app/Domains/Platform/Models/ExperimentStats.php`
- `app/Domains/Platform/Models/Form.php`
- `app/Domains/Platform/Models/FormSubmission.php`
- `app/Domains/Platform/Models/PerformanceMetric.php`
- `app/Domains/Platform/Models/SessionRecording.php`
- `app/Domains/Platform/Models/SessionRecordingChunk.php`
- `app/Domains/Platform/Models/Visit.php`
- `app/Domains/Publishing/Models/Article.php`
- `app/Domains/Publishing/Models/ArticleTranslation.php`
- `app/Domains/Publishing/Models/AudioFile.php`
- `app/Domains/Publishing/Models/Comment.php`
- `app/Domains/Publishing/Models/Keyword.php`
- `app/Domains/Publishing/Models/Language.php`
- `app/Domains/Publishing/Models/NavigationItem.php`
- `app/Domains/Publishing/Models/Notebook.php`
- `app/Domains/Publishing/Models/Section.php`
- `app/Domains/Publishing/Models/SiteSetting.php`
- `app/Domains/Publishing/Models/SiteSettingVersion.php`
- `app/Domains/Publishing/Models/SiteText.php`
- `app/Domains/Publishing/Models/Tag.php`
- `app/Domains/Publishing/Models/Theme.php`
- `app/Domains/Publishing/Models/VideoProject.php`
- `app/Domains/Publishing/Models/Website.php`
- `app/Domains/Publishing/Models/WebsitePage.php`
- `app/Domains/Dev/Models/CodeReview.php`
- `app/Domains/Platform/Models/ShakeLog.php`
- `app/Domains/Platform/Models/WebsiteVersion.php`

### Commands (`app/Console/Commands`)
- `app/Console/Commands/EnhanceArticlesCommand.php`
- `app/Console/Commands/GenerateArticleFromOllama.php`
- `app/Console/Commands/GenerateNewsArticlesCommand.php`
- `app/Console/Commands/GitPullUpdate.php`
- `app/Console/Commands/ImportTranslations.php`
- `app/Console/Commands/PruneSessionRecordings.php`
- `app/Console/Commands/RunChecks.php`
- `app/Console/Commands/RunScheduledWorkflows.php`
- `app/Console/Commands/SEOAuditCommand.php`
- `app/Console/Commands/SEOStrategizeCommand.php`
### Configuration (`config/`)
- `config/app.php`: Core application settings.
- `config/auth.php`: Authentication guards and providers.
- `config/broadcasting.php`: WebSocket/Pusher settings.
- `config/cache.php`: Cache store configuration.
- `config/checks.php`: Custom health check settings.
- `config/cors.php`: Cross-Origin Resource Sharing.
- `config/csp.php`: Content Security Policy.
- `config/database.php`: Database connections (MySQL/Redis).
- `config/filesystems.php`: Disk storage (Local, S3).
- `config/gemini.php`: Gemini AI API settings.
- `config/hashing.php`: Password hashing usage.
- `config/location.php`: Geolocation settings.
- `config/logging.php`: Log channels (Stack, Daily).
- `config/mail.php`: Mailer settings (SMTP).
- `config/queue.php`: Queue connections (Redis/Sync).
- `config/reverb.php`: Laravel Reverb (WebSocket) settings.
- `config/sanctum.php`: API token authentication.
- `config/services.php`: Third-party services (Stripe, Socialite).
- `config/session.php`: Session driver settings.
- `config/view.php`: Blade view paths.

### Routes (`routes/`)
- `routes/web.php`: Standard browser routes.
- `routes/api.php`: API endpoints (prefixed with `/api`).
- `routes/admin.php`: Admin routes (prefixed with `/admin`).
- `routes/channels.php`: WebSocket broadcast channels.
- `routes/console.php`: Artisan console commands.
- `routes/chat.php`: Chat system routes.
- `routes/check.php`: Health check routes.
- `routes/editor.php`: Editor specific routes.
- `routes/htmx.php`: HTMX-only endpoints.
- `routes/lang.php`: Translation routes.
- `routes/site_settings.php`: Settings management routes.
- `routes/sitemap.php`: Sitemap generation.
- `routes/user.php`: User dashboard routes.
- `routes/websites.php`: Public website routes.

### Database & Migrations
- `database/migrations/`: Contains 80+ migration files defining the schema history.
- `database/factories/`: Model factories for testing.

### Database Seeders (`database/seeders/`)
- `DatabaseSeeder.php`: Main entry point.
- `ArticleVideoWorkflowSeeder.php`
- `AudioWorkflowSeeder.php`
- `ChatWorkflowSeeder.php`
- `DefaultChatWorkflowSeeder.php`
- `EcommerceSeeder.php`
- `EvolutionWorkflowSeeder.php`
- `GameWorldSeeder.php`
- `HomeArticleSeeder.php`
- `HomePageSeeder.php`
- `MechanicSeeder.php`
- `NewsInjectorWorkflowSeeder.php`
- `NewsSourcesSeeder.php`
- `SceneAgentSeeder.php`
- `SeoSeeder.php`
- `StarterSeeder.php`
- `TelegramTTSWorkflowSeeder.php`

- `ThemeSeeder.php`
- `TourSceneWorkflowSeeder.php`
- `TranslationSeeder.php`
- `WebsiteChatWorkflowSeeder.php`
- `WebsiteSeeder.php`
- `WordGeneratorWorkflowSeeder.php`
- `WordSeeder.php`

### Tests (`tests/`)
**Feature Tests**
- `tests/Feature/AdminBulkActionsTest.php`
- `tests/Feature/AdminTest.php`
- `tests/Feature/ArticleTest.php`
- `tests/Feature/ChatMessageTest.php`
- `tests/Feature/ConversationTest.php`
- `tests/Feature/CustomModelValidationTest.php`
- `tests/Feature/ExampleTest.php`
- `tests/Feature/ExportVideoTest.php`
- `tests/Feature/FeatureToggleTest.php`
- `tests/Feature/FlashcardDownloadTest.php`
- `tests/Feature/HTMX/EditorTest.php`
- `tests/Feature/HTMX/HomeTest.php`
- `tests/Feature/HTMX/SocialAuthTest.php`
- `tests/Feature/MultiWordTagTest.php`
- `tests/Feature/NotebookTest.php`
- `tests/Feature/SessionRecordingTest.php`
- `tests/Feature/SiteSettingTest.php`
- `tests/Feature/TTSGameTest.php`
- `tests/Feature/TagFeedTest.php`
- `tests/Feature/TranslationTest.php`
- `tests/Feature/WebsiteBuilderTest.php`
- `tests/Feature/WritingGameTest.php`

**Unit Tests**
- `tests/Unit/Enums/BlockCategoryTest.php`
- `tests/Unit/Enums/BlockTypeTest.php`
- `tests/Unit/ExampleTest.php`
- `tests/Unit/Services/BuilderServiceTest.php`

**Core**
- `tests/TestCase.php`
- `tests/CreatesApplication.php`

