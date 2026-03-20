<!DOCTYPE html>
<html lang="en" style="--font-size: {{ $user->preferences['font_size'] ?? '16px' }};">

<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
  <meta name="csrf-token" content="{{ csrf_token() }}" />
  <meta name="description" content="gabriel0's simple recipe for maple donuts
           makes a sticky, sweet treat with just a hint
           of salt that you'll keep coming back for.">
  <title>{{ $page_title ?? '' }} gabriel0</title>
  <script src="{{ asset('external_js/htmx.js') }}"></script>
  <script src="{{ asset('external_js/htmx-head-support.js') }}"></script>
  <script src="{{ asset('external_js/ckeditor.js') }}"></script>
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
  @vite(['resources/js/app.js'])


  @php
    $theme = $user->preferences['theme'] ?? 'v0';
    $themePath = $theme === 'v0' ? 'resources/css/themes/v0/theme-v0.css' : 'resources/css/theme-' . $theme . '.css';
  @endphp
  <link id="theme-css" rel="stylesheet" href="{{ Vite::asset($themePath) }}">

  {{-- Context-based CSS loading --}}
  @guest
    <link rel="stylesheet" href="{{ Vite::asset('resources/css/context/guest.css') }}">
  @else
    <link rel="stylesheet" href="{{ Vite::asset('resources/css/context/authenticated.css') }}">
    @if(Auth::user()->role >= 1)
      <link rel="stylesheet" href="{{ Vite::asset('resources/css/context/admin.css') }}">
    @endif
  @endguest

  {{-- Inject Auth Data for JS --}}
  <script>
    window.AUTH_USER_ID = {{ Auth::id() ?? 'null' }};
    @auth
      window.AUTH_TOKEN = "{{ Auth::user()->createToken('admin_client')->plainTextToken }}";
    @else
      window.AUTH_TOKEN = null;
    @endauth
  </script>

  <style>
    /* Mobile Menu Styling */
    @media (max-width: 768px) {
      #navbar-mobile {
        display: none;
      }

      #navbar-mobile.show {
        display: block !important;
        position: absolute;
        left: 0;
        right: 0;
        padding: 1rem;
        background-color: var(--color-bg2-chat);
        box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
        z-index: 1000;
        top: 60px;
        /* Adjust based on navbar height */
      }
    }
  </style>
</head>

<body style="height: 100%;" hx-ext="head-support">
  <nav class="navbar navbar-light">
    <div class="container">
      <a class="navbar-brand" href="/" hx-push-url="/" hx-get="/htmx/home" hx-indicator="#spinner"
        hx-target="#app-body">
        g0
      </a>
      <button id="onoff" style="color: inherit;background: transparent;" class="btn"
        onclick="switchColorScheme()">on/off</button>
      @guest
        <select onchange="switchBaseTheme(this.value)" style="padding:0">
          <option value="v0" {{ ($user->preferences['theme'] ?? 'v0') === 'v0' ? 'selected' : '' }}>Theme V0</option>
          <option value="v1" {{ ($user->preferences['theme'] ?? 'v0') === 'v1' ? 'selected' : '' }}>Theme V1</option>
          <option value="v2" {{ ($user->preferences['theme'] ?? 'v0') === 'v2' ? 'selected' : '' }}>Theme V2</option>
        </select>
      @endguest
      @php $currentLang = app()->getLocale(); @endphp
      <div class="language-switcher dropdown">
        <button class="btn btn-sm btn-outline-primary dropdown-toggle btn-action" id="langDropdown">
          {{ strtoupper($currentLang) }}
        </button>
        <?php $languages = \App\Domains\Publishing\Models\Language::where('active', true)->get();?>
        <ul class="dropdown-menu" aria-labelledby="langDropdown">
          @foreach($languages as $lang)
            <li>
              <a href="{{ route('change.lang', $lang->code) }}"
                class="dropdown-item {{ $currentLang == $lang->code ? 'active' : '' }}">
                {{ $lang->label }}
              </a>
            </li>
          @endforeach
        </ul>
      </div>
      <img id="spinner" alt="" class="htmx-indicator" src="/assets/images/bars.svg">

      <div class="nav-toggle" id="navToggle" onclick="toggleNav()">☰</div>
      @include('components.navbar')
    </div>
  </nav>

  <div id="app-body">
    @yield('content')
    <button id="scrollUpBtn" class="scroll-top" title="Go to top">⬆</button>
  </div>

  {{-- Global Chat Widget --}}
  @include('components.global-chat-popup')
  <link rel="stylesheet" href="{{ Vite::asset('resources/css/global-chat.css') }}">


  <div id="htmx-redirect"></div>

  <script>
    const dropdown = document.querySelector('.language-switcher');
    const button = dropdown.querySelector('.dropdown-toggle');

    button.addEventListener('click', (e) => {
      e.stopPropagation();
      dropdown.classList.toggle('open');
    });

    // Close dropdown when clicking outside
    document.addEventListener('click', () => {
      dropdown.classList.remove('open');
    });
    window.themePaths = {
      v0: "{{ Vite::asset('resources/css/themes/v0/theme-v0.css') }}",
      v1: "{{ Vite::asset('resources/css/theme-v1.css') }}",
      v2: "{{ Vite::asset('resources/css/theme-v2.css') }}"
    };
    document.getElementById("scrollUpBtn").addEventListener("click", () => {
      // Check if already at the top
      if (window.scrollY === 0 || window.pageYOffset === 0) {
        // Show a friendly message
        const message = document.createElement('div');
        message.textContent = "{{ text('already_on_top', "We're already on top mate") }}";
        message.style.cssText = `
            position: fixed;
            top: 20px;
            left: 50%;
            transform: translateX(-50%);
            background: var(--primary-color, #5cb85c);
            color: white;
            padding: 12px 24px;
            border-radius: 8px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.15);
            z-index: 10000;
            font-weight: 600;
            animation: slideDown 0.3s ease-out;
          `;
        document.body.appendChild(message);

        // Remove message after 2 seconds
        setTimeout(() => {
          message.style.animation = 'slideUp 0.3s ease-out';
          setTimeout(() => message.remove(), 300);
        }, 2000);
        return;
      }

      window.scrollTo({ top: 0, behavior: "smooth" });
      if (document.getElementById("admin-content")) {
        document.getElementById("admin-content").scrollTo({ top: 0, behavior: "smooth" });
      }
    });
    function scrollToTop() {
      window.scrollTo({
        top: 0,
        behavior: "smooth"
      });
    }
    const appBody = document.getElementById("app-body");

    appBody.addEventListener("click", (event) => {
      const hxLink = event.target.closest("[hx-get].scroll-top");
      if (!hxLink) return;

      event.preventDefault();
      window.scrollTo({ top: 0, behavior: "smooth" });
    });
    var sessionLifetimeInMinutes = {{ config('session.lifetime') }};
    var sessionLifetimeInSeconds = sessionLifetimeInMinutes * 60;
    setTimeout(function () {
      window.location.reload();
    }, sessionLifetimeInSeconds * 1000);
    function toggleNav() {
      var navbar = document.getElementById('navbar-mobile');
      var toggle = document.getElementById('navToggle');

      if (!navbar || !toggle) return;

      navbar.classList.toggle('show');
      toggle.classList.toggle('active');

      if (navbar.classList.contains('show')) {
        toggle.textContent = 'x';
      } else {
        toggle.textContent = '☰';
      }
    }

    // Use event delegation for closing the menu when links are clicked
    // This ensures it works even after HTMX swaps the navbar content
    document.addEventListener("click", function (e) {
      var navbar = document.getElementById('navbar-mobile');
      var toggle = document.getElementById('navToggle');

      if (navbar && navbar.classList.contains('show')) {
        // Check if clicked element is a link or button INSIDE the navbar
        if ((e.target.tagName === "A" || e.target.tagName === "BUTTON") && navbar.contains(e.target)) {
          navbar.classList.remove("show");
          if (toggle) {
            toggle.classList.remove("active");
            toggle.textContent = '☰';
          }
        }
      }
    });
  </script>
  <script>
    document.addEventListener("DOMContentLoaded", () => {
      const themeLink = document.getElementById('theme-css');

      let baseTheme = localStorage.getItem('baseTheme') || '{{ $user->preferences['theme'] ?? 'v0' }}';
      let colorScheme = localStorage.getItem('colorScheme') || '{{ $user->preferences['color_scheme'] ?? 'light' }}';

      themeLink.href = window.themePaths[baseTheme];
      document.documentElement.setAttribute("data-theme", colorScheme);

      window.switchBaseTheme = function (newBase) {
        baseTheme = newBase;
        themeLink.href = window.themePaths[newBase];
        localStorage.setItem("baseTheme", newBase);
        savePreference({ theme: newBase });
      };

      window.switchColorScheme = function () {
        colorScheme = (colorScheme === 'light') ? 'dark' : 'light';
        document.documentElement.setAttribute("data-theme", colorScheme);
        localStorage.setItem("colorScheme", colorScheme);
        savePreference({ color_scheme: colorScheme });
      };

      function savePreference(pref) {
        fetch('/htmx/settings', {
          method: 'POST',
          headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
          },
          body: JSON.stringify(pref)
        });
      }
    });
    document.body.addEventListener('htmx:configRequest', (event) => {
      event.detail.headers['X-CSRF-TOKEN'] = '{{ csrf_token() }}';
    });
  </script>
</body>

</html>