// src/lib/session-manager.js
import { Storage } from './storage.js';

export class SessionManager {
    constructor() {
        this.storage = new Storage();
        this.initialized = false;
        this.activeSessionId = null;
    }

    async init() {
        if (!this.initialized) {
            await this.storage.init();
            this.initialized = true;
        }
    }

    async savePageContext(url, content) {
        await this.init();
        const article = {
            url: url,
            ...content,
            timestamp: Date.now()
        };
        await this.storage.set('articles', article);
    }

    async getPageContext(url) {
        await this.init();
        return await this.storage.get('articles', url);
    }

    async startSession(tabId) {
        // Manage session per tab
        // logic to retrieve or create session history
    }
}
