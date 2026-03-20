<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Settings - {{ $client->shop_domain }}</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <style>
        body { font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif; }
        .navbar { display: none; }
        @media (min-width: 768px) { body.standalone .navbar { display: flex; } }
    </style>
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            if (window.self !== window.top) {
                document.body.classList.add('embedded');
            } else {
                document.body.classList.add('standalone');
            }
        });
    </script>
</head>
<body class="standalone">
    <nav class="navbar navbar-expand-lg navbar-dark bg-primary">
        <div class="container-fluid">
            <a class="navbar-brand" href="{{ route('client.dashboard') }}">🎥 Session Recordings</a>
            <div class="d-flex align-items-center text-white">
                <span>{{ $client->name }}</span>
            </div>
        </div>
    </nav>

    <div class="container my-5">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2>Configuration</h2>
            <a href="{{ route('client.dashboard') }}" class="btn btn-outline-secondary">
                <i class="bi bi-arrow-left"></i> Back to Dashboard
            </a>
        </div>

        @if(session('success'))
            <div class="alert alert-success">{{ session('success') }}</div>
        @endif

        @if($errors->any())
            <div class="alert alert-danger">
                <ul class="mb-0">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="card">
            <div class="card-body">
                <form action="{{ route('client.settings.update') }}" method="POST">
                    @csrf
                    
                    <div class="mb-4">
                        <h5>General</h5>
                        <div class="form-check form-switch mb-3">
                            <input class="form-check-input" type="checkbox" id="recording_enabled" name="recording_enabled" value="1"
                                {{ ($client->settings['recording_enabled'] ?? true) ? 'checked' : '' }}>
                            <label class="form-check-label" for="recording_enabled">Enable Session Recording</label>
                            <div class="form-text">Turn off to stop recording new sessions entirely.</div>
                        </div>

                        <div class="mb-3">
                            <label for="sample_rate" class="form-label">Sample Rate (%)</label>
                            <input type="range" class="form-range" id="sample_rate" name="sample_rate" min="0" max="100" 
                                value="{{ $client->settings['sample_rate'] ?? 100 }}" 
                                oninput="document.getElementById('rate_val').textContent = this.value + '%'">
                            <div class="d-flex justify-content-between">
                                <small>0% (Record Nothing)</small>
                                <span id="rate_val" class="fw-bold">{{ $client->settings['sample_rate'] ?? 100 }}%</span>
                                <small>100% (Record Everyone)</small>
                            </div>
                        </div>
                    </div>

                    <hr>

                    <div class="mb-4">
                        <h5>Targeting</h5>
                        
                        <div class="mb-3">
                            <label class="form-label fw-bold">Devices</label>
                            <div class="d-flex gap-3">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="recording_devices[]" value="desktop" id="dev_desktop"
                                        {{ in_array('desktop', $client->settings['recording_devices'] ?? ['desktop','mobile','tablet']) ? 'checked' : '' }}>
                                    <label class="form-check-label" for="dev_desktop">Desktop</label>
                                </div>
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="recording_devices[]" value="tablet" id="dev_tablet"
                                        {{ in_array('tablet', $client->settings['recording_devices'] ?? ['desktop','mobile','tablet']) ? 'checked' : '' }}>
                                    <label class="form-check-label" for="dev_tablet">Tablet</label>
                                </div>
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="recording_devices[]" value="mobile" id="dev_mobile"
                                        {{ in_array('mobile', $client->settings['recording_devices'] ?? ['desktop','mobile','tablet']) ? 'checked' : '' }}>
                                    <label class="form-check-label" for="dev_mobile">Mobile</label>
                                </div>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-bold">URL Rules</label>
                            <div class="form-text mb-2">Define which pages should be allowed or blocked. Use '*' as wildcard (e.g. <code>/products/*</code>). Block rules take precedence.</div>
                            
                            <div id="url-rules-container">
                                @php
                                    $rules = $client->settings['recording_url_rules'] ?? [];
                                    if (empty($rules)) $rules = [['type' => 'allow', 'pattern' => '']];
                                @endphp

                                @foreach($rules as $index => $rule)
                                    <div class="input-group mb-2 rule-row">
                                        <select class="form-select" name="recording_url_rules[{{$index}}][type]" style="max-width: 120px;">
                                            <option value="allow" {{ ($rule['type'] ?? '') == 'allow' ? 'selected' : '' }}>Only Allow</option>
                                            <option value="block" {{ ($rule['type'] ?? '') == 'block' ? 'selected' : '' }}>Block</option>
                                        </select>
                                        <input type="text" class="form-control" name="recording_url_rules[{{$index}}][pattern]" 
                                            placeholder="/path/to/page" value="{{ $rule['pattern'] ?? '' }}">
                                        <button class="btn btn-outline-danger" type="button" onclick="this.closest('.rule-row').remove()">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    </div>
                                @endforeach
                            </div>
                            <button type="button" class="btn btn-sm btn-outline-primary" onclick="addRule()">+ Add Rule</button>
                        </div>
                    </div>

                    <hr>

                    <div class="mb-4">
                        <h5>Privacy & Security</h5>
                        <div class="form-check form-switch mb-2">
                            <input class="form-check-input" type="checkbox" id="mask_text_inputs" name="mask_text_inputs" value="1"
                                {{ ($client->settings['mask_text_inputs'] ?? false) ? 'checked' : '' }}>
                            <label class="form-check-label" for="mask_text_inputs">Mask Text Inputs</label>
                            <div class="form-text">Replace all text typed into input fields with asterisks (*).</div>
                        </div>

                        <div class="form-check form-switch mb-2">
                            <input class="form-check-input" type="checkbox" id="mask_all_inputs" name="mask_all_inputs" value="1"
                                {{ ($client->settings['mask_all_inputs'] ?? false) ? 'checked' : '' }}>
                            <label class="form-check-label" for="mask_all_inputs">Mask All Inputs</label>
                            <div class="form-text">Masks checkboxes, radio buttons, and textareas in addition to text inputs.</div>
                        </div>

                        <div class="mb-3 mt-3">
                            <label class="form-label">Block IP Addresses</label>
                            <textarea class="form-control" name="block_ips" rows="2" placeholder="127.0.0.1, 192.168.1.1">{{ $client->settings['block_ips'] ?? '' }}</textarea>
                            <div class="form-text">Comma-separated list of IP addresses to exclude from recording (e.g., your office IP).</div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Ignore Elements (CSS Selector)</label>
                            <input type="text" class="form-control" name="ignore_classes" placeholder=".password-field, #credit-card" 
                                value="{{ $client->settings['ignore_classes'] ?? '' }}">
                            <div class="form-text">CSS selectors to block/ignore from recording (sensitive data).</div>
                        </div>
                    </div>

                    <div class="d-flex justify-content-end">
                        <button type="submit" class="btn btn-primary">Save Settings</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script>
        function addRule() {
            const container = document.getElementById('url-rules-container');
            const index = container.children.length;
            const div = document.createElement('div');
            div.className = 'input-group mb-2 rule-row';
            div.innerHTML = `
                <select class="form-select" name="recording_url_rules[${index}][type]" style="max-width: 120px;">
                    <option value="allow">Only Allow</option>
                    <option value="block">Block</option>
                </select>
                <input type="text" class="form-control" name="recording_url_rules[${index}][pattern]" placeholder="/path/to/page">
                <button class="btn btn-outline-danger" type="button" onclick="this.closest('.rule-row').remove()">
                    <i class="bi bi-trash"></i>
                </button>
            `;
            container.appendChild(div);
        }
    </script>
</body>
</html>