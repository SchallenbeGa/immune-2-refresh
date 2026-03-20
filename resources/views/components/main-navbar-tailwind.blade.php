@props(['navbar_active' => null])

<nav class="w-full bg-gray-900 border-b border-gray-700 h-16 relative z-50">
    <div class="container mx-auto px-4 h-full flex items-center justify-between">
        <!-- Brand -->
        <a href="/" class="text-xl font-bold text-white hover:text-blue-400 transition-colors" hx-push-url="/"
            hx-get="/htmx/home" hx-indicator="#spinner" hx-target="#app-body">
            g0
        </a>

        <!-- Desktop Menu -->
        <div class="hidden md:flex items-center gap-6">
            <!-- Language Switcher (Simple) -->
            @php $currentLang = app()->getLocale(); @endphp
            <div class="relative group">
                <button class="text-sm font-medium text-gray-400 hover:text-white uppercase flex items-center gap-1">
                    {{ strtoupper($currentLang) }}
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path>
                    </svg>
                </button>
                <!-- Dropdown -->
                <div
                    class="absolute right-0 top-full mt-2 w-32 bg-gray-800 rounded-md shadow-lg py-1 hidden group-hover:block border border-gray-700">
                    <?php $languages = \App\Domains\Publishing\Models\Language::where('active', true)->get();?>
                    @foreach($languages as $lang)
                        <a href="{{ route('change.lang', $lang->code) }}"
                            class="block px-4 py-2 text-sm {{ $currentLang == $lang->code ? 'text-blue-400 bg-gray-700' : 'text-gray-300 hover:bg-gray-700 hover:text-white' }}">
                            {{ $lang->label }}
                        </a>
                    @endforeach
                </div>
            </div>

            <!-- Navbar Items -->
            <x-navbar-items framework="tailwind" :navbar_active="$navbar_active" />
        </div>

        <!-- Mobile Toggle -->
        <button id="mobile-menu-btn" class="md:hidden text-gray-400 hover:text-white focus:outline-none">
            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16">
                </path>
            </svg>
        </button>
    </div>

    <!-- Mobile Menu -->
    <div id="mobile-menu"
        class="hidden md:hidden absolute top-16 left-0 right-0 bg-gray-900 border-b border-gray-700 px-4 py-4 space-y-4 shadow-xl">
        <x-navbar-items framework="tailwind" :navbar_active="$navbar_active" />

        <!-- Mobile Language -->
        <div class="border-t border-gray-700 pt-4 flex flex-wrap gap-2">
            @foreach($languages as $lang)
                <a href="{{ route('change.lang', $lang->code) }}"
                    class="text-xs px-2 py-1 rounded border border-gray-700 {{ $currentLang == $lang->code ? 'bg-blue-600 text-white border-blue-600' : 'text-gray-400 hover:text-white' }}">
                    {{ $lang->label }}
                </a>
            @endforeach
        </div>
    </div>
</nav>

<script>
    document.getElementById('mobile-menu-btn')?.addEventListener('click', function () {
        const menu = document.getElementById('mobile-menu');
        menu.classList.toggle('hidden');
    });
</script>