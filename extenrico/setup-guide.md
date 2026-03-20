# Setup Guide

## Prerequisites
- Google Chrome (or Chromium-based browser)
- [Ollama](https://ollama.com/) installed and running locally.

## Ollama Configuration
1. Start Ollama: `ollama serve`
2. Pull required models:
   ```bash
   ollama pull llama3
   ollama pull nomic-embed-text
   ```
   ```
3. **Important**: You **MUST** run Ollama with `OLLAMA_ORIGINS="*"` to allow the Chrome Extension to communicate with it.
   ```bash
   OLLAMA_ORIGINS="*" ollama serve
   ```
   If you are on Windows, verify how to set environment variables in PowerShell or CMD.

## Installation
1. Clone this repository.
2. Open Chrome and navigate to `chrome://extensions`.
3. Enable **Developer mode** (top right toggle).
4. Click **Load unpacked**.
5. Select the folder containing `manifest.json` (the root of this project).

## Development
- **Popup Debugging**: Right-click the extension icon -> Inspect Popup.
- **Background Debugging**: In `chrome://extensions`, click "service worker" link.
- **Content Script Debugging**: Open DevTools on the target web page.
