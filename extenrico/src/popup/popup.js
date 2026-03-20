// src/popup/popup.js

document.addEventListener('DOMContentLoaded', () => {
    // Elements
    const statusDiv = document.getElementById('status');
    const modelSelect = document.getElementById('model-select');
    const analyzeBtn = document.getElementById('analyze-btn');
    const contentPreview = document.getElementById('content-preview');
    const articleMeta = document.getElementById('article-meta');
    const previewText = document.querySelector('.preview-text');

    // Settings Elements
    const embeddingModelSelect = document.getElementById('embedding-model-select');
    const saveSettingsBtn = document.getElementById('save-settings-btn');
    const settingsStatus = document.getElementById('settings-status');

    // Tabs
    const tabs = {
        analyze: document.getElementById('tab-analyze'),
        chat: document.getElementById('tab-chat'),
        settings: document.getElementById('tab-settings')
    };
    const views = {
        analyze: document.getElementById('analysis-view'),
        chat: document.getElementById('chat-view'),
        settings: document.getElementById('settings-view')
    };

    // Chat elements
    const chatHistory = document.getElementById('chat-history');
    const chatInput = document.getElementById('chat-input');
    const sendBtn = document.getElementById('send-btn');

    // State
    let currentArticle = null;
    let currentModel = '';
    let currentEmbeddingModel = 'nomic-embed-text';
    let chatMessages = []; // For conversation history
    let port = null;

    // Init
    init();

    function init() {
        checkOllamaStatus();
        setupTabs();
        setupEventListeners();
        loadSettings();
    }

    async function checkOllamaStatus() {
        statusDiv.textContent = 'Connecting...';
        statusDiv.style.color = 'orange';

        try {
            const response = await chrome.runtime.sendMessage({ action: 'checkOllama' });
            if (response.status === 'ok') {
                statusDiv.textContent = 'Ollama Connected';
                statusDiv.style.color = 'var(--success-color)';
                populateModels(response.data.models);
            } else {
                throw new Error(response.error);
            }
        } catch (error) {
            statusDiv.textContent = 'Ollama Disconnected';
            statusDiv.style.color = 'var(--error-color)';
            console.error(error);
        }
    }

    function populateModels(models) {
        // Chat models
        modelSelect.innerHTML = '<option value="" disabled selected>Select Model</option>';
        models.forEach(m => {
            const option = document.createElement('option');
            option.value = m.name;
            option.textContent = m.name;
            modelSelect.appendChild(option);
        });

        // Embedding models (Populate with same list for now, ideally filter for embedding capability if possible)
        embeddingModelSelect.innerHTML = '<option value="" disabled>Select Embedding Model</option>';
        models.forEach(m => {
            const option = document.createElement('option');
            option.value = m.name;
            option.textContent = m.name;
            if (m.name.includes('embed')) {
                option.textContent += ' (Recommended)';
            }
            embeddingModelSelect.appendChild(option);
        });

        // Restore selection if saved
        chrome.storage.local.get(['selectedModel', 'embeddingModel'], (result) => {
            if (result.selectedModel) {
                modelSelect.value = result.selectedModel;
                currentModel = result.selectedModel;
            } else if (models.length > 0) {
                modelSelect.value = models[0].name;
                currentModel = models[0].name;
            }

            if (result.embeddingModel) {
                embeddingModelSelect.value = result.embeddingModel;
                currentEmbeddingModel = result.embeddingModel;
            } else {
                // Try to find default or fallback
                const defaultEmbed = models.find(m => m.name.includes('nomic-embed-text'));
                if (defaultEmbed) {
                    embeddingModelSelect.value = defaultEmbed.name;
                    currentEmbeddingModel = defaultEmbed.name;
                }
            }
        });
    }

    function loadSettings() {
        chrome.storage.local.get(['embeddingModel'], (result) => {
            if (result.embeddingModel) {
                currentEmbeddingModel = result.embeddingModel;
            }
        });
    }

    function setupTabs() {
        Object.keys(tabs).forEach(key => {
            tabs[key].addEventListener('click', () => {
                // Deactivate all
                Object.values(tabs).forEach(t => t.classList.remove('active'));
                Object.values(views).forEach(v => v.classList.add('hidden'));

                // Activate clicked
                tabs[key].classList.add('active');
                views[key].classList.remove('hidden');
            });
        });
    }

    function setupEventListeners() {
        modelSelect.addEventListener('change', (e) => {
            currentModel = e.target.value;
            chrome.storage.local.set({ selectedModel: currentModel });
        });

        saveSettingsBtn.addEventListener('click', () => {
            const selectedEmbed = embeddingModelSelect.value;
            if (selectedEmbed) {
                chrome.storage.local.set({ embeddingModel: selectedEmbed }, () => {
                    currentEmbeddingModel = selectedEmbed;
                    settingsStatus.textContent = 'Saved!';
                    setTimeout(() => settingsStatus.textContent = '', 2000);
                });
            }
        });

        analyzeBtn.addEventListener('click', analyzePage);
        sendBtn.addEventListener('click', sendMessage);

        chatInput.addEventListener('keydown', (e) => {
            if (e.key === 'Enter' && !e.shiftKey) {
                e.preventDefault();
                sendMessage();
            }
        });
    }

    async function analyzePage() {
        analyzeBtn.textContent = 'Analyzing...';
        analyzeBtn.disabled = true;

        try {
            const [tab] = await chrome.tabs.query({ active: true, currentWindow: true });
            if (!tab) throw new Error('No active tab');

            // Skip restricted URLs
            if (tab.url.startsWith('chrome://') || tab.url.startsWith('edge://') || tab.url.startsWith('about:')) {
                throw new Error('Cannot analyze this page type.');
            }

            let response;
            try {
                response = await chrome.tabs.sendMessage(tab.id, { action: 'extractContent' });
            } catch (e) {
                // If content script is missing (e.g. after reload), inject it
                if (e.message.includes('Receiving end does not exist')) {
                    console.log('Injecting content script...');
                    await chrome.scripting.executeScript({
                        target: { tabId: tab.id },
                        files: ['src/content.js']
                    });
                    // Retry message
                    await new Promise(r => setTimeout(r, 100)); // Brief wait for script init
                    response = await chrome.tabs.sendMessage(tab.id, { action: 'extractContent' });
                } else {
                    throw e;
                }
            }

            if (response && !response.error) {
                currentArticle = response;
                renderArticlePreview(response);

                // Automatically index the page
                chrome.runtime.sendMessage({
                    action: 'addDocument',
                    url: tab.url,
                    text: response.textContent,
                    metadata: { title: response.title }
                });

                // Switch to chat if model is selected
                if (currentModel) {
                    // Stay on analyze view
                }
            } else {
                throw new Error(response ? response.error : 'Extraction failed');
            }
        } catch (error) {
            console.error(error);
            alert('Failed to analyze page: ' + error.message + '\n\nTry refreshing the page.');
        } finally {
            analyzeBtn.textContent = 'Analyze Page';
            analyzeBtn.disabled = false;
        }
    }

    function renderArticlePreview(article) {
        contentPreview.classList.remove('hidden');
        articleMeta.innerHTML = `<strong>${article.title}</strong><br><small>${article.byline || 'Unknown Author'} | ${article.length} chars</small>`;
        previewText.textContent = article.excerpt;
    }

    async function sendMessage() {
        const text = chatInput.value.trim();
        if (!text || !currentModel) return;

        addMessageToChat('user', text);
        chatInput.value = '';

        // Prepare context
        let context = '';
        if (currentArticle) {

            const searchRes = await chrome.runtime.sendMessage({
                action: 'search',
                query: text
            });

            if (searchRes.results && searchRes.results.length > 0) {
                context = "Context from current page:\n" + searchRes.results.map(r => r.text).join('\n\n');
            } else if (currentArticle.textContent.length < 4000) {
                context = "Context:\n" + currentArticle.textContent;
            }

        }

        const messages = [
            { role: 'system', content: `You are a helpful reading assistant. Answer the user's question based on the following context if available.\n\n${context}\n\nIMPORTANT: You can navigate the browser to a new URL by outputting the command [[NAVIGATE: <url>]] as the ONLY thing in your response. For example: [[NAVIGATE: https://www.google.com]]. Do not include any other text if you want to navigate.` },
            ...chatMessages,
            { role: 'user', content: text }
        ];

        // Ensure we save this new user message to history
        chatMessages.push({ role: 'user', content: text });

        const assistantMessageDiv = addMessageToChat('assistant', 'Thinking...');
        let fullResponse = '';

        // Start streaming
        port = chrome.runtime.connect({ name: 'chat_stream' });
        port.postMessage({
            action: 'start_chat',
            model: currentModel,
            messages: messages
        });

        port.onMessage.addListener((msg) => {
            if (msg.done) {
                // Check for navigation command
                const navMatch = fullResponse.match(/\[\[NAVIGATE:\s*(.+?)\]\]/);
                if (navMatch && navMatch[1]) {
                    const url = navMatch[1].trim();
                    chrome.tabs.query({ active: true, currentWindow: true }, (tabs) => {
                        if (tabs[0]) {
                            chrome.tabs.update(tabs[0].id, { url: url });
                            assistantMessageDiv.textContent = `Navigating to ${url}...`;
                        }
                    });
                }

                chatMessages.push({ role: 'assistant', content: fullResponse });
                port.disconnect();
                return;
            }
            if (msg.error) {
                assistantMessageDiv.textContent = 'Error: ' + msg.error;
                return;
            }

            // Handle chunk
            if (msg.message && msg.message.content) {
                if (fullResponse === '') assistantMessageDiv.textContent = ''; // Clear "Thinking..."
                const chunk = msg.message.content;
                fullResponse += chunk;
                assistantMessageDiv.textContent = fullResponse;

                // Auto scroll
                chatHistory.scrollTop = chatHistory.scrollHeight;
            }
        });
    }

    function addMessageToChat(role, text) {
        const div = document.createElement('div');
        div.className = `message ${role}`;
        div.textContent = text;
        chatHistory.appendChild(div);
        chatHistory.scrollTop = chatHistory.scrollHeight;
        return div;
    }
});
