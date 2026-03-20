@props(['navbar_active' => null])
<style>
    /* Navbar Custom Styles */
    .gap-2 {
        gap: 0.5rem;
    }

    .gap-3 {
        gap: 1rem;
    }

    .flex-nowrap {
        flex-wrap: nowrap !important;
    }

    #navbar-desktop .nav-link {
        padding-left: 0.5rem;
        padding-right: 0.5rem;
    }

    /* Mobile Menu Styling */
    @media (max-width: 768px) {
        #navbar-mobile {
            display: none;
        }

        #navbar-mobile.show {
            display: block !important;
            position: absolute;
            top: 100%;
            left: 0;
            right: 0;
            padding: 1rem;
            background-color: var(--color-bg2-chat, #fff);
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
            z-index: 1000;
            border-bottom: 1px solid #dee2e6;
            border-top: 1px solid #dee2e6;
        }
    }
</style>

<nav class="navbar navbar-light {{ $attributes->get('class') }}" style="{{ $attributes->get('style') }}">
    <div class="{{ $containerClass ?? 'container' }} d-flex align-items-center">
        <a class="navbar-brand" href="/" hx-push-url="/" hx-get="/htmx/home" hx-indicator="#spinner"
            hx-target="#app-body">
            g0
        </a>

        <!-- On/Off Switch -->
        <button id="onoff" style="color: inherit;background: transparent; margin-right: 10px;" class="btn"
            onclick="window.switchColorScheme()">on/off</button>

        <!-- Theme Selector (Guest) -->
        @guest
            <select onchange="window.switchBaseTheme(this.value)" style="padding:0; margin-right: 10px;">
                <option value="v0" {{ (optional(auth()->user())->preferences['theme'] ?? 'v0') === 'v0' ? 'selected' : '' }}>
                    Theme V0</option>
                <option value="v1" {{ (optional(auth()->user())->preferences['theme'] ?? 'v0') === 'v1' ? 'selected' : '' }}>
                    Theme V1</option>
                <option value="v2" {{ (optional(auth()->user())->preferences['theme'] ?? 'v0') === 'v2' ? 'selected' : '' }}>
                    Theme V2</option>
            </select>
        @endguest

        <!-- Language Switcher -->
        @php $currentLang = app()->getLocale(); @endphp
        <div class="language-switcher dropdown mr-3">
            <button class="btn btn-sm btn-outline-primary dropdown-toggle btn-action" id="langDropdown"
                data-toggle="dropdown" aria-expanded="false" onclick="this.parentElement.classList.toggle('open')">
                {{ strtoupper($currentLang) }}
            </button>
            <?php $languages = \App\Domains\Publishing\Models\Language::where('active', true)->get();?>
            <ul class="dropdown-menu dropdown-menu-right" aria-labelledby="langDropdown">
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

        <!-- Spacer to push navigation to right -->
        <div class="d-flex align-items-center" style="margin-left: auto;">
            <img id="spinner" alt="" class="htmx-indicator mr-2" src="/assets/images/bars.svg"
                style="height: 16px; display:none;">

            <div class="nav-toggle mr-2" id="navToggle" onclick="toggleNav()">☰</div>

            <!-- Render the shared navbar items -->
            @include('components.navbar')
        </div>
    </div>
</nav>

<script>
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

    document.addEventListener("click", function (e) {
        var navbar = document.getElementById('navbar-mobile');
        var toggle = document.getElementById('navToggle');

        // Close mobile navbar if clicked outside or on link
        if (navbar && navbar.classList.contains('show')) {
            const clickInsideKey = navbar.contains(e.target) || toggle.contains(e.target);
            // If clicked link or button inside, or clicked outside
            if ((navbar.contains(e.target) && (e.target.tagName === "A" || e.target.tagName === "BUTTON")) || !clickInsideKey) {
                if (clickInsideKey && e.target === toggle) return;

                navbar.classList.remove("show");
                if (toggle) {
                    toggle.classList.remove("active");
                    toggle.textContent = '☰';
                }
            }
        }

        // Close Language Dropdown if clicked outside
        const langDropdown = document.querySelector('.language-switcher');
        if (langDropdown && langDropdown.classList.contains('open')) {
            if (!langDropdown.contains(e.target)) {
                langDropdown.classList.remove('open');
            }
        }
    });
</script>