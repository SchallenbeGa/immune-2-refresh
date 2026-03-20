@php
  $providers = \App\Domains\Identity\Models\SSOProvider::where('enabled', true)->get();
  $lastProvider = request()->cookie('last_sso_provider') ?? null;
  if ($lastProvider && isset($providers[$lastProvider])) {
    $providers = [$lastProvider => $providers[$lastProvider]] + $providers;
  }
@endphp
<div class="auth-page" style="{!! $site_settings['auth_custom_css'] ?? '' !!}">
  <div class="container page">
    <div class="row" style="justify-content: center;">

      <div class="col-md-6 col-xs-12">
        <h2 class="">
          {{ text('signin_title') }}
        </h2>

        <p class="text-xs-center">
          <a href="/sign-up" hx-push-url="/sign-up" hx-get="/htmx/sign-up"
            hx-target="#app-body">{{ text('need_account') }}</a>
        </p>

        <div id="sign-in-form-messages"></div>

        <form method="POST" hx-post="/htmx/sign-in" hx-indicator="#spinner" hx-target="#app-body">
          @include('auth.sign-in.partials.form-fields')
        </form>
        <span>
          <h3 class="text-xs-center">
            <!-- {{ text('signin_sso_title') }} -->
            @foreach($providers as $key => $data)
              <a href="{{ url('/auth/' . $data->key) }}" style="margin: 0.1em;"
                class="btn btn-action {{ $data['class'] }} {{ $lastProvider === $data->key ? 'active' : '' }}">
                {!! $data['svg'] ?? $data['label'] !!}
              </a>
            @endforeach
          </h3>
        </span>
        {!! $site_settings['auth_footer_html'] ?? '' !!}
      </div>
    </div>
  </div>
</div>