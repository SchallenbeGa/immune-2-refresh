# API Reference

The application exposes a mix of **RESTful API endpoints** (for data), **blade routes** (for UI), and **WebSocket channels** (for real-time updates).

## REST API (`routes/api.php`)

## Authentication

The application uses **Session definitions (Cookie-based)** authentication. There are no stateless JWT/API tokens for the main user session.

**Cookies Required:**
- `XSRF-TOKEN`: CSRF protection token (Standard Laravel).
- `immune_session`: Main session identifier.

### Login
`POST /sign-in`
- **Content-Type**: `application/x-www-form-urlencoded` or `application/json`
- **Parameters**:
  - `email`: (string) User email.
  - `password`: (string) User password.
- **Response**:
  - Success: 302 Redirect to `/` (or HTMX partial update).
  - Failure: 422 Unprocessable Entity (Validation errors) or 429 (Rate Limit).

### Register
`POST /sign-up`
- **Parameters**:
  - `username`: (string) Unique username.
  - `email`: (string) Valid email.
  - `password`: (string) Min 8 chars.
- **Response**:
  - Success: 302 Redirect (triggers Email Verification event).

---

## Endpoint Details

### Generate Article Video
`POST /articles/{id}/video/generate`

Triggers the AI Video Generation Workflow for a specific article.

**Request:**
- **URL Param**: `id` (integer) - Article ID.
- **Query Param**: `?force=true` (optional) - Force regeneration if video exists.
- **Headers**:
  - `HX-Request: true` (Optional, returns HTML progress bar instead of JSON)

**Response (JSON):**
```json
{
  "status": "processing",
  "progress": 0,
  "stage": "Initializing..."
}
```
**Process:**
1. Creates an `App\Domains\Intelligence\Models\AiRequest`.
2. Dispatches `Article Video Generator` workflow to Python slaves.
3. Polls status via `GET /articles/{id}/video/status/{requestId}`.

### Sessions & Recording
- `POST /api/shopify/record`: Ingests `rrweb` events from Shopify or other sources.
- `GET /admin/visits/video/{sessionId}`: Generates/retrieves the session video.
- `GET /admin/visits/replay/{sessionId}`: Session replay player interface.

### Video Editor
- `GET /video-editor/project/{sessionId}`: Load project.
- `POST /video-editor/project/{sessionId}`: Save project.
- `POST /video-editor/render/{sessionId}`: Trigger video rendering.
- `POST /video-editor/tts/generate`: Trigger Text-To-Speech generation.
- `POST /video-editor/clip/regenerate`: AI regeneration of a specific clip.

### Browser Extension (`/api/extension/*`)
- `GET /api/extension/config`: Get extension configuration.
- `GET /api/extension/auth`: Authenticate extension user (returns user data + CSRF token).
- `POST /api/extension/save`: Save content from the current page (URL, title, text, HTML).
- `POST /api/extension/chat`: Send a chat message with page context for AI analysis.
- `POST /api/extension/sync-chat`: Sync chat history for extension.
- `GET /api/extension/saved`: List all saved content for authenticated user.
- `DELETE /api/extension/saved/{id}`: Delete a specific saved content item.

### Sites & Builder
- `GET /site/{id}/api/{modelSlug}`: Headless CMS API for site data.
- `POST /sites/{id}/duplicate`: Clone a site.

## WebSocket Channels (Reverb)

The application uses **Laravel Reverb** for real-time broadcasting.

### Channels
- `user.{id}`: Private channel for user-specific notifications (job completion, alerts).
- `workflow.{id}`: Updates on workflow node execution status.
- `chat.{conversationId}`: Real-time AI chat stream.

## Key Route Groups

- **`admin.*`**: Protected routes for the dashboard.
- **`public.site.*`**: Public-facing routes for user-generated sites.
- **`video-editor.*`**: Routes for the video creation tool.
