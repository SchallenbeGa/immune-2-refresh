// src/lib/auth.js

export class AuthService {
    constructor() {
        this.baseUrl = 'http://localhost:8000'; // Dev: localhost:8000, Prod: https://gabriel0.com
        this.user = null;
        this.isAuthenticated = false;
    }

    async getBaseUrl() {
        // Could be retrieved from sync storage if we make it configurable
        return this.baseUrl;
    }

    async checkAuth() {
        try {
            const url = `${this.baseUrl}/api/extension/auth`;
            const response = await fetch(url, {
                method: 'GET',
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                },
                credentials: 'include'
            });

            if (response.ok) {
                const data = await response.json();
                this.isAuthenticated = data.authenticated;
                this.user = data.user;
                await this.saveState();
                return true;
            } else {
                this.isAuthenticated = false;
                this.user = null;
                await this.saveState();
                return false;
            }
        } catch (error) {
            console.error('Auth check failed:', error);
            this.isAuthenticated = false;
            return false;
        }
    }

    async login() {
        // Open the login page in a new tab
        chrome.tabs.create({ url: `${this.baseUrl}/sign-in` });
    }

    async logout() {
        // Open logout or just clear local state?
        // Ideally we hit the logout endpoint, but simple is robust here
        this.isAuthenticated = false;
        this.user = null;
        await this.saveState();
    }

    async saveState() {
        await chrome.storage.local.set({
            auth: {
                isAuthenticated: this.isAuthenticated,
                user: this.user
            }
        });
    }

    async loadState() {
        const result = await chrome.storage.local.get('auth');
        if (result.auth) {
            this.isAuthenticated = result.auth.isAuthenticated;
            this.user = result.auth.user;
        }
    }

    async getConfig() {
        try {
            const url = `${this.baseUrl}/api/extension/config`;
            const response = await fetch(url, {
                method: 'GET',
                headers: {
                    'Accept': 'application/json'
                },
                credentials: 'include'
            });

            if (response.ok) {
                return await response.json();
            }
            return null;
        } catch (e) {
            console.error('Config check failed', e);
            return null;
        }
    }
}
