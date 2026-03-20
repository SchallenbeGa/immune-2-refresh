// src/lib/vector_store.js
import { Storage } from './storage.js';
import { Ollama } from './ollama.js';

export class VectorStore {
    constructor() {
        this.storage = new Storage();
        this.ollama = new Ollama();
        this.initialized = false;
        this.embeddingModel = 'nomic-embed-text'; // Default or user configurable
    }

    async init() {
        if (!this.initialized) {
            await this.storage.init();

            // Load embedding model preference
            const result = await new Promise(resolve => {
                chrome.storage.local.get(['embeddingModel'], resolve);
            });
            if (result.embeddingModel) {
                this.embeddingModel = result.embeddingModel;
            }

            this.initialized = true;
        }
    }

    async addDocument(url, text, metadata = {}) {
        await this.init();

        // chunk the text
        const chunks = this._chunkText(text);

        for (const chunk of chunks) {
            try {
                // Generate embedding
                const response = await this.ollama.generateEmbeddings(this.embeddingModel, chunk);
                if (response && response.embedding) {
                    const doc = {
                        url: url,
                        text: chunk,
                        embedding: response.embedding,
                        metadata: metadata,
                        timestamp: Date.now()
                    };
                    await this.storage.set('vectors', doc);
                }
            } catch (e) {
                console.error('Failed to embed chunk:', e);
            }
        }
    }

    async search(query, topK = 5) {
        await this.init();

        // Generate query embedding
        let queryEmbedding;
        try {
            const response = await this.ollama.generateEmbeddings(this.embeddingModel, query);
            if (response && response.embedding) {
                queryEmbedding = response.embedding;
            } else {
                return [];
            }
        } catch (e) {
            console.error('Failed to embed query:', e);
            return [];
        }

        const vectors = await this.storage.getAll('vectors');

        // Calculate Cosine Similarity
        const scored = vectors.map(doc => {
            return {
                ...doc,
                score: this._cosineSimilarity(queryEmbedding, doc.embedding)
            };
        });

        // Sort descending
        scored.sort((a, b) => b.score - a.score);

        return scored.slice(0, topK);
    }

    _chunkText(text, chunkSize = 500, overlap = 50) {
        const chunks = [];
        let start = 0;
        while (start < text.length) {
            const end = Math.min(start + chunkSize, text.length);
            chunks.push(text.slice(start, end));
            start += chunkSize - overlap;
        }
        return chunks;
    }

    _cosineSimilarity(vecA, vecB) {
        let dotProduct = 0;
        let normA = 0;
        let normB = 0;
        for (let i = 0; i < vecA.length; i++) {
            dotProduct += vecA[i] * vecB[i];
            normA += vecA[i] * vecA[i];
            normB += vecB[i] * vecB[i];
        }
        if (normA === 0 || normB === 0) return 0;
        return dotProduct / (Math.sqrt(normA) * Math.sqrt(normB));
    }
}
