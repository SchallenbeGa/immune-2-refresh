# Architecture

## Overview
The "Local AI Reader" is a Manifest V3 Chrome Extension designed for privacy-first, local analysis of web content using Ollama.

## Components

### 1. Popup (UI)
- **`popup.html` / `popup.css`**: Vanilla HTML/CSS interface.
- **`popup.js`**: Handles user interaction, message passing, and chat logic.
- **Responsibilities**:
    - Displaying extension status.
    - Initiating page analysis.
    - Chat interface.
    - Settings (Model selection).

### 2. content.js (Content Script)
- **Injection**: Runs on page load/action.
- **`parser.js`**:
    - **`Readability` class**: Clones DOM, removes noise (ads, nav), extracts semantic text.
    - **Markdown Converter**: Serializes DOM to Markdown.
- **`adapters.js`**: Site-specific logic for GitHub, Reddit, etc.
- **Communication**: Responds to `extractContent` messages from Popup.

### 3. background.js (Service Worker)
- **Central Coordinator**: Handles long-lived processes and state.
- **`ollama.js`**: Client for `http://localhost:11434`.
- **`vector_store.js`**:
    - Manages IndexedDB (`storage.js`).
    - Chunking and Embedding generation.
    - Vector Search (Cosine Similarity).
- **Streaming**: Uses `chrome.runtime.connect` ports to stream LLM responses to the Popup.

## Data Flow

1.  **Analyze Page**:
    `Popup` -> `Content Script` (Extract) -> `Popup` (Display) -> `Background` (Index/Embed).
2.  **Chat**:
    `Popup` -> `Background` (Search Context) -> `Background` (Chat with Ollama) -> `Popup` (Stream Response).

## Storage
- **IndexedDB**:
    - `articles`: Raw content cache.
    - `vectors`: Embeddings for RAG.
    - `sessions`: Chat history.
