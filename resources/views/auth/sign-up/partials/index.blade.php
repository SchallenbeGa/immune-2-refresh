@php
  $providers = \App\Domains\Identity\Models\SSOProvider::where('enabled', true)->get();
  $lastProvider = request()->cookie('last_sso_provider') ?? null;
  if ($lastProvider && isset($providers[$lastProvider])) {
    $providers = [$lastProvider => $providers[$lastProvider]] + $providers;
  }
@endphp
<div class="auth-page" style="{!! $site_settings['auth_signup_custom_css'] ?? '' !!}">
  <div class="container page">
    <div class="row" style="justify-content: center;">
      <div class="col-md-6 col-xs-12">
        <h2 class="text-xs-center">
          {{ text('signup_title') }}
        </h2>

        <p class="text-xs-center">
          <a href="/sign-in" hx-push-url="/sign-in" hx-get="/htmx/sign-in"
            hx-target="#app-body">{{ text('already_account') }}</a>
        </p>

        <div id="sign-up-form-messages"></div>

        {{-- Allow full form override via mechanic --}}
        {!! $site_settings['auth_signup_form_html'] ?? '
        <form method="POST" hx-post="/htmx/sign-up" hx-indicator="#spinner" hx-target="#app-body">
          ' . view('auth.sign-up.partials.form-fields')->render() . '
        </form>
        ' !!}
        <span>
          <h3 class="text-xs-center">
            <!-- {{ text('signup_sso_title') }} -->


            @foreach($providers as $key => $data)
              <a href="{{ url('/auth/' . $data->key) }}" style="margin: 0.1em;"
                class="btn btn-action {{ $data['class'] }} {{ $lastProvider === $data->key ? 'active' : '' }}">
                {!! $data['svg'] ?? $data['label'] !!}
              </a>
            @endforeach
          </h3>
        </span>
        {!! $site_settings['auth_signup_footer_html'] ?? '' !!}
      </div>
    </div>
  </div>
</div>