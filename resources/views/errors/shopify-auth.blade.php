<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Shopify Authentication Required</title>
    <style>
        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Oxygen, Ubuntu, Cantarell, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0;
            padding: 20px;
        }

        .container {
            background: white;
            border-radius: 12px;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
            padding: 2rem;
            max-width: 600px;
            width: 100%;
        }

        h1 {
            color: #333;
            margin-top: 0;
        }

        .icon {
            font-size: 48px;
            margin-bottom: 1rem;
        }

        .message {
            color: #666;
            line-height: 1.6;
            margin: 1rem 0;
        }

        .debug {
            background: #f5f5f5;
            border: 1px solid #ddd;
            border-radius: 4px;
            padding: 1rem;
            margin-top: 1rem;
            font-family: 'Courier New', monospace;
            font-size: 12px;
            overflow-x: auto;
        }

        .btn {
            display: inline-block;
            background: #667eea;
            color: white;
            padding: 12px 24px;
            border-radius: 6px;
            text-decoration: none;
            margin-top: 1rem;
        }

        .btn:hover {
            background: #5568d3;
        }
    </style>
</head>

<body>
    <div class="container">
        <div class="icon">🔒</div>
        <h1>Access from Shopify Admin Required</h1>
        <p class="message">
            This app must be accessed from within your Shopify admin panel.
        </p>
        <p class="message">
            <strong>To access this app:</strong><br>
            1. Go to your Shopify admin dashboard<br>
            2. Navigate to <strong>Apps</strong><br>
            3. Click on <strong>Immune Session Recorder</strong>
        </p>

        @if(config('app.debug'))
            <div class="debug">
                <strong>Debug Information:</strong><br>
                <strong>URL:</strong> {{ $url ?? 'N/A' }}<br>
                <strong>Parameters:</strong> {{ json_encode($params ?? [], JSON_PRETTY_PRINT) }}
            </div>
        @endif
    </div>
</body>

</html>