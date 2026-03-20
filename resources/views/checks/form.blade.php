<div class="container">
    <h1>{{ $check->exists ? 'Edit Check' : 'Create Check' }}</h1>
    <a hx-get="{{ route('check.index') }}" hx-target="#admin-content" class="btn btn-link">Back</a>

    <form hx-post="{{ $check->exists ? route('check.update', $check->id) : route('check.store') }}"
        hx-target="#admin-content" hx-indicator="#spinner" class="mt-3">
        @csrf
        @if($check->exists) @method('POST') @endif

        <div class="mb-3">
            <label class="form-label">Name</label>
            <input name="name" value="{{ old('name', $check->name) }}" class="form-control" required>
        </div>

        <div class="mb-3">
            <label class="form-label">Type</label>
            <select name="type" id="type" class="form-select" required>
                @php $types = ['http', 'browser', 'database', 'content', 'api', 'queue', 'file']; @endphp
                @foreach($types as $t)
                    <option value="{{ $t }}" @if(old('type', $check->type) === $t) selected @endif>{{ ucfirst($t) }}</option>
                @endforeach
            </select>
        </div>

        <div class="mb-3">
            <label class="form-label">Frequency (minutes)</label>
            <input name="frequency" type="number" value="{{ old('frequency', $check->frequency ?? 5) }}"
                class="form-control" min="1" required>
        </div>

        <div class="mb-3 form-check">
            <input name="active" value="1" type="checkbox" class="form-check-input" id="active" @if(old('active', $check->active)) checked @endif>
            <label class="form-check-label" for="active">Active</label>
        </div>

        <div class="mb-3">
            <label class="form-label">Alert Threshold (consecutive failures)</label>
            <input name="alert_threshold" type="number"
                value="{{ old('alert_threshold', $check->alert_threshold ?? 1) }}" class="form-control" min="1">
        </div>

        <div class="mb-4 border rounded p-3 bg-light">
            <h5>💬 Generate Config with LLM</h5>
            <p class="small text-muted">Describe what you want the check to do, and the assistant will generate the JSON
                config for you.</p>

            <div class="input-group mb-2">
                <input type="text" id="user_query" class="form-control"
                    placeholder="Example: Check https://example.com returns 200 and contains 'Welcome'" />
                <button type="button" class="btn btn-outline-primary" onclick="transmit()">Generate</button>
            </div>

            <div id="ai-status" class="small text-muted"></div>
        </div>
        @if (isset($check->latestResult))
            <div class="mb-3">
                <span class="form-label alert-{{($check->latestResult->success) ? 'success' : 'warning'}}">Latest Results
                    {{ $check->latestResult->created_at->format('Y-m-d H:i:s') }}</span>
                <textarea id="lastResult_meta" class="form-control"
                    disabled>{{json_encode($check->latestResult->meta, JSON_PRETTY_PRINT)}}</textarea>
                <textarea id="lastResult_message" class="form-control"
                    disabled>{{ $check->latestResult->message }}</textarea>
            </div>
        @endif
        @if(isset($check))
            <div class="mb-3 form-check">
                <input value="1" type="checkbox" class="form-check-input" id="auto_improve">
                <label class="form-check-label" for="active">Automate improve</label>
            </div>
            <div class="mb-3">
                <button type="button" id="run-check" class="btn btn-success">Run Check</button>

                <small id="run-check-status" class="form-text text-muted"></small>
                <pre id="run-check-result" class="border rounded p-2 mt-2 bg-light"
                    style="display:none; max-height:300px; overflow:auto;"></pre>
            </div>
        @endif

        <div class="mb-3">
            <label class="form-label">Config (JSON)</label>
            <textarea name="config" id="config" rows="8"
                class="form-control">{{ old('config', is_array($check->config) ? json_encode($check->config, JSON_PRETTY_PRINT) : $check->config) }}</textarea>
        </div>

        <button class="btn btn-primary">{{ $check->exists ? 'Save changes' : 'Create check' }}</button>
    </form>
</div>

<script>
    function runCheck(config) {
        const runStatus = document.getElementById('run-check-status');
        const runResult = document.getElementById('run-check-result');

        runStatus.innerText = "⏳ Running check...";
        runResult.style.display = "none";
        console.log("Running check with config:", config);
        fetch(`{{ url('/check/run-test/') }}`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': '{{ csrf_token() }}'
            },
            body: JSON.stringify({ config })
        })
            .then(res => res.json())
            .then(data => {
                runStatus.innerText = "✅ Check completed";
                runResult.style.display = "block";
                // runResult.innerHTML = syntaxHighlight(JSON.stringify(data, null, 4));

                // If check failed and retries remain
                if (!data.success && retryCount < maxRetries) {
                    retryCount++;
                    console.log(`Check failed, retrying AI transmit (attempt ${retryCount})...`);
                    const lastRunInfo = JSON.stringify(data, null, 4);
                    
                    if (document.getElementById('auto_improve').checked) {
                        transmit(`Previous run failed (attempt ${retryCount}): ${lastRunInfo}`);
                    }
                } else if (!data.success) {
                    runStatus.innerText = "❌ Check failed after maximum retries";
                }
            })
            .catch(err => {
                runStatus.innerText = "❌ Error running check";
                runResult.style.display = "block";
                runResult.textContent = err;
                console.error(err);
            });
    }
    var examples = {
        browser: `Example JSON for Browser (JS-rendered) check:
{
  "url": "https://example.com/login",
  "wait_for_selector": "#root", 
  "contains": "Welcome", 
  "screenshot": false,
  "timeout_seconds": 20,
  "headers": {
    "User-Agent": "Mozilla/5.0 (Windows NT 10.0; Win64; x64)"
  }
}`,
        http: `Example JSON for HTTP check:
         {
  "name": "Homepage GET (Chrome-like)",
  "url": "https://example.com/",
  "method": "GET",
  "follow_redirects": true,
  "timeout_seconds": 10,
  "validate_ssl": true,
  "expected_status": 200,
  "expected_headers": {
    "content-type": "text/html"
  },
  "contains": "Welcome to Example",
  "max_response_time_ms": 800,
  "headers": {
    "User-Agent": "Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/119.0.0.0 Safari/537.36",
    "Accept": "text/html,application/xhtml+xml,application/xml;q=0.9,image/avif,image/webp,image/apng,*/*;q=0.8",
    "Accept-Language": "en-US,en;q=0.9",
    "Accept-Encoding": "gzip, deflate, br",
    "Connection": "keep-alive",
    "Upgrade-Insecure-Requests": "1",
    "Sec-Fetch-Site": "none",
    "Sec-Fetch-Mode": "navigate",
    "Sec-Fetch-User": "?1",
    "Sec-Fetch-Dest": "document",
    "Referer": "https://www.google.com/"
  }
}`,
        database: `Example JSON for Database check (remote MySQL):
{
  "connection": {
    "type": "mysql",
    "host": "YOUR_DB_HOST",
    "port": 3306,
    "database": "YOUR_DB_NAME",
    "username": "YOUR_DB_USER",
    "password": "YOUR_DB_PASSWORD"
  },
  "query": "SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = 'YOUR_DB_NAME';",
  "expected_result_operator": ">",
  "expected_result": 0,
  "timeout_seconds": 10
}`,

        content: `Example JSON for Content check:
{
  "url": "https://example.com/page",
  "selector": "h1",
  "contains": "Dashboard"
}`,
        api: `Example JSON for API check:
{
  "url": "https://api.example.com/status",
  "method": "GET",
  "headers": {"Authorization": "Bearer token"},
  "expected_json_path": "$.status",
  "expected_value": "ok"
}`,
        queue: `Example JSON for Queue check:
{
  "connection": "redis",
  "queue": "emails",
  "max_size": 100
}`,
        file: `Example JSON for File check:
{
  "path": "/var/log/app.log",
  "must_exist": true,
  "max_age_minutes": 10
}`
    };
    var ws = new WebSocket('wss://wss.gabriel0.com/laravel');
    var configTextarea = document.getElementById("config");
    var statusDiv = document.getElementById("ai-status");
    var lastResult_meta = document.getElementById("lastResult_meta");
    var lastResult_message = document.getElementById("lastResult_message");
    var retryCount = 0;
    var maxRetries = 3;
    ws.onopen = () => {
        console.log("✅ WebSocket connected.");
        statusDiv.innerText = "Connected to AI agent.";
    };

    ws.onmessage = (event) => {
        var configTextarea = document.getElementById("config");
        var msg = JSON.parse(event.data);
        var { event: type, data } = msg;

        if (type === "responseReady") {
            configTextarea.value += data.response;
        } else if (type === "responseEnd") {
            statusDiv.innerHTML = "✅ Config generation complete.";

            try {
                let text = configTextarea.value;
                const start = text.indexOf("{");
                const end = text.lastIndexOf("}") + 1;

                if (start !== -1 && end !== -1) {
                    const jsonStr = text.substring(start, end);
                    const parsed = JSON.parse(jsonStr);
                    configTextarea.value = JSON.stringify(parsed, null, 4);

                    // reset retry counter on new AI generation
                    retryCount = 0;
                    
                    runCheck(parsed);

                } else {
                    statusDiv.innerHTML = `<span class="text-warning">⚠️ Could not find JSON in response</span>`;
                }
            } catch (e) {
                statusDiv.innerHTML = `<span class="text-danger">❌ Failed to parse JSON</span>`;
            }

        } else if (type === "error") {
            statusDiv.innerHTML = `<span class="text-danger">❌ ${data.error}</span>`;
        } else {
            statusDiv.innerText = "⚠️ Unknown message received.";
        }
        configTextarea.disabled = false;
    };

    ws.onerror = (e) => {
        console.error("❌ WebSocket error:", e);
        statusDiv.innerText = "Error connecting to AI agent.";
    };

    ws.onclose = () => {
        console.warn("❌ WebSocket closed.");
        statusDiv.innerText = "Connection closed.";
    };

    function transmit(query = null) {
        //disable configTextarea
        configTextarea.disabled = true;
        if (!ws || ws.readyState !== WebSocket.OPEN) {
            alert("WebSocket not connected.");
            return;
        }

        if (query === null) query = document.getElementById("user_query").value.trim();
        if (!query) {
            alert("Please enter a description.");
            return;
        }


        statusDiv.innerHTML = "⏳ Generating config...";
        var type = document.getElementById("type").value;

        var example = examples[type] || "";

        var finalPrompt = `User query : ${query}\n\nGenerate a JSON config for a '${type}' check. Follow this format:\n${example}`;

        if (configTextarea.value) {
            finalPrompt = 'Exising config :' + configTextarea.value + '\n\n' + finalPrompt;
        }
        if (lastResult_meta && lastResult_meta.value) {
            finalPrompt = 'Latest check meta :' + lastResult_meta.value + '\n\n' + finalPrompt;
        }
        if (lastResult_message && lastResult_message.value) {
            finalPrompt = 'Latest check message :' + lastResult_message.value + '\n\n' + finalPrompt;
        }
        configTextarea.value = "";
        ws.send(JSON.stringify({
            event: "user_message",
            data: {
                user_query: finalPrompt,
                conversation_id: "100",
                req_id: 1,
                user_id: "{{ auth()->user()->id ?? 0 }}",
                duration_minutes: 5,
                iteration: 1
            }
        }));
    }
    @if(isset($check))
        document.getElementById('run-check').addEventListener('click', function () {
            let runStatus = document.getElementById('run-check-status');
            let runResult = document.getElementById('run-check-result');
            let config = configTextarea.value;

            try {
                JSON.parse(config); // validate JSON
            } catch (e) {
                runStatus.innerText = "❌ Invalid JSON";
                runResult.style.display = "none";
                return;
            }

            runStatus.innerText = "⏳ Running check...";
            runResult.style.display = "none";

            fetch(`{{ url('/check/run-test/' . $check->id) }}`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
                },
                body: JSON.stringify({ config: config })
            })
                .then(res => res.json())
                .then(data => {
                    runStatus.innerText = "✅ Check completed";
                    runResult.style.display = "block";
                    runResult.innerHTML = syntaxHighlight(JSON.stringify(data, null, 4));
                })
                .catch(err => {
                    runStatus.innerText = "❌ Error running check";
                    runResult.style.display = "block";
                    runResult.textContent = err;
                    console.error(err);
                });
        });

        // Simple syntax highlighter for JSON
        function syntaxHighlight(json) {
            json = json.replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;');
            return json.replace(/("(\\u[a-zA-Z0-9]{4}|\\[^u]|[^\\"])*"(\s*:)?|\b(true|false|null)\b|\d+(\.\d+)?)/g, function (match) {
                let cls = 'number';
                if (/^"/.test(match)) {
                    if (/:$/.test(match)) cls = 'key';
                    else cls = 'string';
                } else if (/true|false/.test(match)) cls = 'boolean';
                else if (/null/.test(match)) cls = 'null';
                return `<span class="${cls}">${match}</span>`;
            });
        }
    @endif

</script>