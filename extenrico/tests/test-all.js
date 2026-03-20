// tests/test-all.js
import { JSDOM } from 'jsdom';
import 'fake-indexeddb/auto';
import { Readability } from '../src/lib/parser.js';
import { VectorStore } from '../src/lib/vector_store.js';
import assert from 'assert';

// Mock Chrome API
global.chrome = {
    runtime: {
        getURL: (path) => path,
        onMessage: { addListener: () => { } },
        onConnect: { addListener: () => { } }
    },
    storage: {
        local: {
            get: (keys, cb) => cb({}),
            set: (items, cb) => cb && cb()
        }
    }
};

// Mock fetch for Ollama
global.fetch = async (url, options) => {
    if (url.includes('/api/embeddings')) {
        return {
            ok: true,
            json: async () => ({ embedding: new Array(768).fill(0.1) })
        };
    }
    return { ok: true, json: async () => ({}) };
};

console.log('Running Tests...\n');

async function testReadability() {
    console.log('[TEST] Readability Parser');

    const html = `
    <html>
        <head><title>Test Page</title></head>
        <body>
            <nav>Menu</nav>
            <div class="ad">Buy stuff</div>
            <article>
                <h1>Main Title</h1>
                <p>This is the main content.</p>
                <div class="comments">User comments</div>
            </article>
            <footer>Footer info</footer>
        </body>
    </html>
    `;

    const dom = new JSDOM(html);
    const doc = dom.window.document;

    // Polyfill simple properties that might be missing in JSDOM or just ensure standard
    // JSDOM usually handles this well

    const reader = new Readability(doc);
    const article = reader.parse();

    assert(article !== null, 'Article should be found');
    assert.strictEqual(article.title, 'Test Page');
    assert(article.textContent.includes('Main Content') || article.textContent.includes('This is the main content'), 'Content should be extracted');
    assert(!article.textContent.includes('Buy stuff'), 'Ads should be removed');

    console.log('✅ Readability Parser passed\n');
}

async function testVectorStore() {
    console.log('[TEST] Vector Store');

    const store = new VectorStore();
    await store.init();

    const url = 'http://example.com/test';
    const text = 'This is a test document for vector search.';
    const metadata = { title: 'Test Doc' };

    await store.addDocument(url, text, metadata);

    const results = await store.search('test document');

    assert(results.length > 0, 'Should return results');
    assert.strictEqual(results[0].url, url, 'URL should match');
    assert(results[0].score > 0, 'Score should be positive');

    console.log('✅ Vector Store passed\n');
}

async function run() {
    try {
        await testReadability();
        await testVectorStore();
        console.log('🎉 All tests passed!');
    } catch (e) {
        console.error('❌ Test failed:', e);
        process.exit(1);
    }
}

run();
