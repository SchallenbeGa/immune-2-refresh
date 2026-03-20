@extends('layouts.app')

@section('content')
    <div class="container py-4">
        <div class="row">
            <div class="col-md-3">
                <div class="card">
                    <div class="card-header">Settings</div>
                    <div class="list-group list-group-flush">
                        <a href="{{ route('sites.index') }}" class="list-group-item">← Back to Sites</a>
                        <a href="{{ route('sites.payment-settings', $website) }}"
                            class="list-group-item active">Payments</a>
                        <a href="{{ route('builder.edit', $website) }}" class="list-group-item">Visual Builder</a>
                    </div>
                </div>
            </div>

            <div class="col-md-9">
                @if(session('success'))
                    <div class="alert alert-success">{{ session('success') }}</div>
                @endif

                <!-- Stripe Settings -->
                <div class="card mb-4">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h5 class="mb-0">Stripe Payment Gateway</h5>
                        <span class="badge badge-{{ $website->stripe_enabled ? 'success' : 'secondary' }}">
                            {{ $website->stripe_enabled ? 'Enabled' : 'Disabled' }}
                        </span>
                    </div>
                    <div class="card-body">
                        <form method="POST" action="{{ route('sites.payment-settings.stripe', $website) }}">
                            @csrf
                            <div class="form-group">
                                <label>Publishable Key (pk_...)</label>
                                <input type="text" name="stripe_public_key" class="form-control"
                                    value="{{ old('stripe_public_key', $website->stripe_public_key) }}"
                                    placeholder="pk_test_...">
                                <small class="form-text text-muted">Your Stripe public key</small>
                            </div>

                            <div class="form-group">
                                <label>Secret Key (sk_...)</label>
                                <input type="password" name="stripe_secret_key" class="form-control"
                                    value="{{ old('stripe_secret_key', $website->stripe_secret_key ? '••••••••' : '') }}"
                                    placeholder="sk_test_...">
                                <small class="form-text text-muted">Your Stripe secret key (encrypted)</small>
                            </div>

                            <div class="form-group">
                                <label>Webhook Secret (whsec_...)</label>
                                <input type="password" name="stripe_webhook_secret" class="form-control"
                                    value="{{ old('stripe_webhook_secret', $website->stripe_webhook_secret ? '••••••••' : '') }}"
                                    placeholder="whsec_...">
                                <small class="form-text text-muted">
                                    Webhook endpoint: <code>{{ url('/stripe/webhook') }}</code>
                                </small>
                            </div>

                            <div class="form-check mb-3">
                                <input type="checkbox" name="stripe_enabled" class="form-check-input" id="stripeEnabled"
                                    value="1" {{ $website->stripe_enabled ? 'checked' : '' }}>
                                <label class="form-check-label" for="stripeEnabled">
                                    Enable Stripe Payments
                                </label>
                            </div>

                            <button type="submit" class="btn btn-primary">Save Stripe Settings</button>
                            <a href="https://dashboard.stripe.com/test/apikeys" target="_blank"
                                class="btn btn-outline-secondary">
                                Get API Keys →
                            </a>
                        </form>
                    </div>
                </div>

                <!-- AliExpress Settings -->
                <div class="card">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h5 class="mb-0">AliExpress Dropshipping</h5>
                        <span class="badge badge-{{ $website->aliexpress_enabled ? 'success' : 'secondary' }}">
                            {{ $website->aliexpress_enabled ? 'Enabled' : 'Disabled' }}
                        </span>
                    </div>
                    <div class="card-body">
                        <form method="POST" action="{{ route('sites.payment-settings.aliexpress', $website) }}">
                            @csrf
                            <div class="form-group">
                                <label>App Key</label>
                                <input type="text" name="aliexpress_app_key" class="form-control"
                                    value="{{ old('aliexpress_app_key', $website->aliexpress_app_key) }}"
                                    placeholder="Your AliExpress App Key">
                            </div>

                            <div class="form-group">
                                <label>App Secret</label>
                                <input type="password" name="aliexpress_app_secret" class="form-control"
                                    value="{{ old('aliexpress_app_secret', $website->aliexpress_app_secret ? '••••••••' : '') }}"
                                    placeholder="Your AliExpress App Secret">
                                <small class="form-text text-muted">Encrypted for security</small>
                            </div>

                            <div class="form-check mb-3">
                                <input type="checkbox" name="aliexpress_enabled" class="form-check-input"
                                    id="aliexpressEnabled" value="1" {{ $website->aliexpress_enabled ? 'checked' : '' }}>
                                <label class="form-check-label" for="aliexpressEnabled">
                                    Enable AliExpress Integration
                                </label>
                            </div>

                            <button type="submit" class="btn btn-primary">Save AliExpress Settings</button>
                            <a href="https://portals.aliexpress.com/" target="_blank" class="btn btn-outline-secondary">
                                Get Credentials →
                            </a>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection