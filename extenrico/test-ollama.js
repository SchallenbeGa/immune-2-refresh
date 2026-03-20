// test-ollama.js

async function test() {
    console.log('Testing Ollama...');
    try {
        const response = await fetch('http://localhost:11434/api/tags');
        if (!response.ok) throw new Error('Failed to fetch tags');
        const data = await response.json();
        console.log('Available models:', data.models.map(m => m.name).join(', '));

        const model = data.models[0]?.name;
        if (!model) {
            console.log('No models found! Please pull a model first.');
            return;
        }

        console.log(`Testing chat with model: ${model}`);
        const chatResponse = await fetch('http://localhost:11434/api/chat', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                model: model,
                messages: [{ role: 'user', content: 'Say hello!' }],
                stream: false
            })
        });

        if (!chatResponse.ok) throw new Error('Chat failed');
        const chatData = await chatResponse.json();
        console.log('Response:', chatData.message.content);
        console.log('Ollama is working correctly!');

    } catch (e) {
        console.error('Error:', e.message);
    }
}

test();
