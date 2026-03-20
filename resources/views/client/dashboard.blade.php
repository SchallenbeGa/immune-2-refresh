<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Dashboard - {{ $client->shop_domain }}</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <style>
        body {
            margin: 0;
            padding: 0;
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Oxygen, Ubuntu, Cantarell, sans-serif;
        }

        /* Shopify embedded app styles - remove extra spacing */
        .navbar {
            display: none;
            /* Hide navbar when embedded in Shopify */
        }

        @media (min-width: 768px) {
            body.standalone .navbar {
                display: flex;
                /* Show navbar when accessed standalone */
            }
        }
    </style>
    <script>
        // Detect if running in Shopify iframe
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
            <a class="navbar-brand" href="{{ route('client.dashboard') }}">
                🎥 Session Recordings
            </a>
            <div class="collapse navbar-collapse">
                <ul class="navbar-nav me-auto mb-2 mb-lg-0">
                    <li class="nav-item">
                        <a class="nav-link" href="{{ route('client.settings') }}">Settings</a>
                    </li>
                </ul>
            </div>
            <div class="d-flex align-items-center text-white">
                <span>{{ $client->name }} ({{ $client->shop_domain }})</span>
            </div>
        </div>
    </nav>

    <div class="container my-5">
        <div class="card">
            <div class="card-header bg-white">
                <h4 class="mb-0">Your Session Recordings</h4>
                <p class="text-muted mb-0">View visitor sessions from your Shopify store</p>
            </div>
            <div class="card-body">
                @if($recordings->count() > 0)
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>Session ID</th>
                                    <th>Duration</th>
                                    <th>Device</th>
                                    <th>Country</th>
                                    <th>Date</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($recordings as $recording)
                                    <tr>
                                        <td>
                                            <code>{{ \Illuminate\Support\Str::limit($recording->session_id, 12) }}</code>
                                        </td>
                                        <td>
                                            @if($recording->duration)
                                                {{ gmdate("H:i:s", $recording->duration) }}
                                            @else
                                                <span class="text-muted">-</span>
                                            @endif
                                        </td>
                                        <td>
                                            @if($recording->device_type == 'mobile')
                                                <span class="badge bg-info">📱 Mobile</span>
                                            @elseif($recording->device_type == 'tablet')
                                                <span class="badge bg-info">📱 Tablet</span>
                                            @else
                                                <span class="badge bg-secondary">💻 Desktop</span>
                                            @endif
                                        </td>
                                        <td>
                                            @if($recording->country)
                                                <span class="badge bg-secondary">{{ $recording->country }}</span>
                                            @else
                                                <span class="text-muted">-</span>
                                            @endif
                                        </td>
                                        <td>{{ $recording->created_at->format('M d, Y H:i') }}</td>
                                        <td>
                                            <a href="{{ route('client.replay', $recording->session_id) }}"
                                                class="btn btn-sm btn-primary">
                                                <i class="bi bi-play-circle"></i> View Replay
                                            </a>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    <div class="mt-3">
                        {{ $recordings->links() }}
                    </div>
                @else
                    <div class="text-center py-5">
                        <i class="bi bi-inbox" style="font-size: 3rem; color: #ccc;"></i>
                        <p class="text-muted mt-3">No session recordings yet.</p>
                        <p class="text-muted">Recordings will appear here once visitors browse your store.</p>
                        <p class="text-muted"><small>Make sure the extension is enabled in <strong>Theme Editor → App
                                    Embeds</strong></small></p>
                    </div>
                @endif
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>