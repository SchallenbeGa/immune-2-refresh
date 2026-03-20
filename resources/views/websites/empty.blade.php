<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Site Under Construction</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600&display=swap" rel="stylesheet">
    <style>
        body {
            font-family: 'Inter', sans-serif;
            background: #f8f9fa;
            height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
        }
    </style>
</head>

<body>
    <div class="text-center p-5">
        <h1 class="display-4 font-weight-bold mb-4">Coming Soon</h1>
        <p class="lead text-muted">This website is currently under construction.</p>

        @if(auth()->check() && isset($website) && auth()->id() === $website->user_id)
            <a href="{{ route('builder.edit', $website->id) }}"
                class="btn btn-primary btn-lg mt-3 shadow-sm px-4 rounded-pill">
                🚀 Start Building
            </a>
            <p class="small text-muted mt-2">You are seeing this because you own this site.</p>
        @else
            <a href="/" class="btn btn-outline-primary mt-3">Back to Platform</a>
        @endif
    </div>
</body>

</html>