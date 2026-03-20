// src/lib/ollama.js

export class Ollama {
    constructor(baseUrl = 'http://localhost:11434') {
        this.baseUrl = baseUrl;
    }

    async getTags() {
        const response = await fetch(`${this.baseUrl}/api/tags`);
        if (!response.ok) {
            throw new Error('Failed to fetch tags');
        }
        return await response.json();
    }

    async chat(model, messages, onChunk) {
        const response = await fetch(`${this.baseUrl}/api/chat`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                model: model,
                messages: messages,
                stream: true
            })
        });

        if (!response.ok) {
            const errorText = await response.text();
            throw new Error(`Chat request failed: ${response.status} ${response.statusText} - ${errorText}`);
        }

        const reader = response.body.getReader();
        const decoder = new TextDecoder();

        let buffer = '';

        while (true) {
            const { done, value } = await reader.read();
            if (done) break;

            buffer += decoder.decode(value, { stream: true });
            const lines = buffer.split('\n');

            // Keep the last line in the buffer as it might be incomplete
            buffer = lines.pop();

            for (const line of lines) {
                if (!line.trim()) continue;
                try {
                    const json = JSON.parse(line);
                    if (onChunk) {
                        onChunk(json);
                    }
                } catch (e) {
                    console.error('Error parsing JSON chunk', e);
                }
            }
        }

        // Process any remaining buffer content
        if (buffer.trim()) {
            try {
                const json = JSON.parse(buffer);
                if (onChunk) onChunk(json);
            } catch (e) {
                console.error('Error parsing final JSON chunk', e);
            }
        }
    }

    async generateEmbeddings(model, prompt) {
        const response = await fetch(`${this.baseUrl}/api/embeddings`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                model: model,
                prompt: prompt
            })
        });

        if (!response.ok) {
            throw new Error('Embedding request failed');
        }

        return await response.json();
    }
}
