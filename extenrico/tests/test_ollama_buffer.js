
// Simulation of the Ollama class's chat method logic with the new buffering fix
async function testStreamingLogic() {
    console.log("Starting Streaming Logic Test...");

    // Mock Decoder
    const decoder = {
        decode: (value) => value // Assume string for simplicity in this pure logic test
    };

    // Mock Reader with split chunks
    // Sending: {"val": "1"}\n{"val": "2"}
    // Split as:
    // 1. {"val": "1"}\n{"val":
    // 2.  "2"}
    const chunks = [
        '{"val": "1"}\n{"val": ',
        '"2"}\n'
    ];

    let chunkIndex = 0;
    const reader = {
        read: async () => {
            if (chunkIndex >= chunks.length) return { done: true, value: null };
            return { done: false, value: chunks[chunkIndex++] };
        }
    };

    // The Logic to Test (copied from src/lib/ollama.js fix)
    let buffer = '';
    const received = [];

    const onChunk = (json) => received.push(json);

    while (true) {
        const { done, value } = await reader.read();
        if (done) break;

        // In real code: decoder.decode(value, {stream:true})
        // Here we just accept string
        buffer += value;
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

    // Process remaining
    if (buffer.trim()) {
        try {
            const json = JSON.parse(buffer);
            if (onChunk) onChunk(json);
        } catch (e) {
            console.error('Error parsing final JSON chunk', e);
        }
    }

    // Verification
    console.log("Received objects:", received);

    if (received.length === 2 && received[0].val === "1" && received[1].val === "2") {
        console.log("✅ TEST PASSED: Split JSON chunks correctly reassembled.");
    } else {
        console.error("❌ TEST FAILED: Incorrect reassembly.");
        process.exit(1);
    }
}

testStreamingLogic();
