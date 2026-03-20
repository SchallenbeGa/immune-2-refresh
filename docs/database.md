# Database Schema Documentation

The database is structured to support the modular / Domain-Driven architecture of the application.

## Core Domains

### Identity Domain

**`users`**
- **Core**: `id`, `email`, `password`, `username`, `role`.
- **Profile**: `name`, `bio`, `image`, `avatar`.
- **Social**: `provider` (google, etc), `provider_id`.
- **Settings**: `preferences` (JSON), `chat_workflow_id` (FK -> workflows).
- **Relationships**:
  - `articles`: HasMany Article
  - `followers/followings`: BelongsToMany User

### Publishing Domain

**`articles`**
- **Core**: `id`, `user_id` (FK), `section_id` (FK), `position`.
- **Flags**:
  - `is_public` (bool): Visibility toggle.
  - `type` (enum): `post`, `page`, `product`, `docs`.
  - `content_equity_score` (int): Calculated value (0-100) combining SEO + Potential.
- **Commerce**: `price`, `sku`, `inventory`.
- **Relationships**:
  - `translations`: HasMany ArticleTranslation (Content stored here).
  - `tags`: BelongsToMany Tag.
  - `favoritedUsers`: BelongsToMany User.

**`article_translations`**
- **Core**: `id`, `article_id` (FK), `lang` (en, fr, etc).
- **Content**: `title`, `slug`, `content` (JSON/HTML), `description`, `seo_score`.

**`sections`**
- **Core**: `id`, `name`, `notebook_id` (FK).
- **Purpose**: Grouping articles (e.g., "Blog", "Tutorials").

### Platform & Builder
- `websites`: Sites created by the builder.
- `website_pages`: Individual pages within sites.
- `website_versions`: History/snapshots of site configuration.
- `themes`: Visual themes for sites.
- `site_settings`: Global configuration.
- `shake_logs`: Client-side error reporting and context logs.

### Intelligence & Workflows
- `workflows`: Definitions of workflow graphs.
- `workflow_runs`: Execution history.
- `ai_requests`: Log of LLM interactions.
- `notebooks`, `sections`: Knowledge organization.
- `chat_messages`, `conversations`: AI chat history.
- `saved_contents`: User-saved page content from the browser extension (URL, title, text, HTML).

### Commerce
- `products`: E-commerce items.
- `orders`: Transaction records.
- `payments`: Payment processing logs.
- `attributes`, `attribute_values`: Dynamic product properties.

### Arcade / Games
- `words`, `levels`: Game data for word games.
- `user_progress`: Tracking player advancement.
- `rooms`, `room_players`: Multiplayer game state.

### Specialized Modules
- `session_recordings`: Session replay data (Shopify integration).
- `video_projects`: Video editor project files.
- `custom_models`, `data_fields`, `data_records`: User-defined database schemas (Headless CMS features).

### Dev & Maintenance
- `code_reviews`: Historical code analyses and AI code reviews.
