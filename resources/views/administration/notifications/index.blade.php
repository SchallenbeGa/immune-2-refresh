@extends('layouts.app_admin')

@section('content')
    <div class="container py-4">
        <div class="row dashboard">
            <div class="col-md-3 sidebar-over" id="sidebar">
                @include('administration.partials.sidebar')
            </div>

            <div class="col-md-9" id="admin-content">
                <h2 class="mb-4 font-bold">Notification Settings</h2>
                <p class="text-muted mb-4">Configure push notifications via ntfy.sh for real-time session alerts.</p>

                @if(session('success'))
                    <div class="alert alert-success">{{ session('success') }}</div>
                @endif

                <div class="card shadow-sm border-0">
                    <div class="card-body p-4">
                        <form action="{{ route('notifications.update') }}" method="POST">
                            @csrf

                            {{-- Notifications Enabled --}}
                            <div class="form-check form-switch mb-4 p-3 bg-light rounded"
                                style="display:flex; justify-content: space-between; align-items: center;">
                                <div>
                                    <label class="form-check-label font-bold d-block" for="ntfy_enabled"
                                        style="font-size: 1.1rem">Enable Notifications</label>
                                    <small class="text-muted">Send push notifications to your phone via ntfy.sh when
                                        visitors are active on your site.</small>
                                </div>
                                <input class="form-check-input" type="checkbox" id="ntfy_enabled" name="ntfy_enabled"
                                    style="width: 3em; height: 1.5em;" {{ $settings['ntfy_enabled'] ? 'checked' : '' }}>
                            </div>

                            {{-- ntfy Channel --}}
                            <div class="mb-4 p-3 bg-light rounded">
                                <label class="form-label font-bold d-block" for="ntfy_channel"
                                    style="font-size: 1.1rem">ntfy Channel</label>
                                <small class="text-muted d-block mb-2">The channel name on ntfy.sh where notifications will
                                    be sent. Use the same channel in your ntfy mobile app.</small>
                                <input type="text" class="form-control" id="ntfy_channel" name="ntfy_channel"
                                    value="{{ $settings['ntfy_channel'] }}" placeholder="my-session-alerts">
                            </div>

                            <div class="mt-4 pt-3 border-top">
                                <button type="submit" class="btn btn-primary btn-lg">Save Settings</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection