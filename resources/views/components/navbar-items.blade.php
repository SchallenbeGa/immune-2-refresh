@props(['framework' => 'bootstrap', 'navbar_active' => null])

@php
    $isBootstrap = $framework === 'bootstrap';
    $isTailwind = $framework === 'tailwind';

    // Base Classes
    $ulClass = $isBootstrap ? 'nav navbar-nav pull-xs-right' : 'flex items-center gap-4';
    $liClass = $isBootstrap ? 'nav-item' : '';

    // Link Classes
    $linkBaseClass = $isBootstrap
        ? 'nav-link'
        : 'text-sm font-medium transition-colors duration-200';

    $linkInactiveClass = $isBootstrap
        ? ''
        : 'text-gray-400 hover:text-white';

    $linkActiveClass = $isBootstrap
        ? 'active'
        : 'text-white bg-gray-800 rounded-md px-3 py-2';
@endphp

<ul id="navbar-mobile" class="{{ $ulClass }}" hx-swap-oob="true">
    <li class="{{ $liClass }}">
        <a id="nav-link-home" aria-label="homepage" href="/" hx-get="/htmx/home" hx-target="#app-body" hx-push-url="/"
            hx-indicator="#spinner"
            class="{{ $linkBaseClass }} {{ (!isset($navbar_active) || $navbar_active == 'home') ? $linkActiveClass : $linkInactiveClass }}">
            {{ text('nav_home') }}
        </a>
    </li>
    @auth
        @if (auth()->user()->role > 2)
            <li class="{{ $liClass }}">
                <a class="{{ $linkBaseClass }} {{ (isset($navbar_active) && $navbar_active == 'chat') ? $linkActiveClass : $linkInactiveClass }}"
                    href="{{ route('chat.index') }}">{{ text('nav_chat') }}</a>
            </li>
        @endif
        @if (auth()->user()->role >= 1)
            <li class="{{ $liClass }}">
                <button class="gcw-nav-btn" onclick="toggleGlobalChat()" aria-label="Open AI chat assistant" title="AI Chat">
                    💬
                    <span id="gcwBadge" class="gcw-badge"></span>
                </button>
            </li>
        @endif
    @endauth
    @guest
        <li class="{{ $liClass }}">
            <a id="nav-link-sign-in" aria-label="signin page" href="/sign-in" hx-indicator="#spinner" hx-get="/htmx/sign-in"
                hx-target="#app-body" hx-push-url="/sign-in"
                class="{{ $linkBaseClass }} {{ (isset($navbar_active) && $navbar_active == 'sign-in') ? $linkActiveClass : $linkInactiveClass }}">
                {{ text('nav_signin') }}
            </a>
        </li>
        <li class="{{ $liClass }}">
            <a id="nav-link-sign-up" aria-label="signup page" href="/sign-up" hx-indicator="#spinner" hx-get="/htmx/sign-up"
                hx-target="#app-body" hx-push-url="/sign-up"
                class="{{ $linkBaseClass }} {{ (isset($navbar_active) && $navbar_active == 'sign-up') ? $linkActiveClass : $linkInactiveClass }}">
                {{ text('nav_signup') }}
            </a>
        </li>
    @endguest
    @auth
        <li class="{{ $liClass }}">
            <a id="nav-link-websites" aria-label="my websites" href="{{ route('sites.index') }}"
                class="{{ $linkBaseClass }} {{ (isset($navbar_active) && $navbar_active == 'sites') ? $linkActiveClass : $linkInactiveClass }}">
                {{ text('nav_websites') }}
            </a>
        </li>
        <li class="{{ $liClass }}">
            <a id="nav-link-workflows" aria-label="my workflows" href="{{ route('workflows.standalone.index') }}"
                class="{{ $linkBaseClass }} {{ (isset($navbar_active) && $navbar_active == 'workflows') ? $linkActiveClass : $linkInactiveClass }}">
                {{ text('nav_workflows') }}
            </a>
        </li>
        @if (auth()->user()->role > 2)
            <li class="{{ $liClass }}">
                <a id="nav-link-editor" aria-label="new easy article page" href="/editor/easy" hx-get="/htmx/editor/easy"
                    hx-target="#app-body" hx-indicator="#spinner" hx-push-url="/editor/easy"
                    class="{{ $linkBaseClass }} {{ (isset($navbar_active) && $navbar_active == 'easy_editor') ? $linkActiveClass : $linkInactiveClass }}">
                    <i class="ion-compose"></i>{{ text('nav_editor') }}</a>
            </li>
            <li class="{{ $liClass }}">
                <a id="nav-link-admin" aria-label="admin page" href="/administration"
                    class="{{ $linkBaseClass }} {{ (isset($navbar_active) && $navbar_active == 'administration') ? $linkActiveClass : $linkInactiveClass }}">
                    <i class="ion-compose"></i>{{ text('nav_admin') }}</a>
            </li>
        @endif
        <li class="{{ $liClass }}">
            <a id="nav-link-settings" aria-label="user's setting page" href="/settings" hx-get="/htmx/settings"
                hx-indicator="#spinner" hx-target="#app-body" hx-push-url="/settings"
                class="{{ $linkBaseClass }} {{ (isset($navbar_active) && $navbar_active == 'settings') ? $linkActiveClass : $linkInactiveClass }}">
                {{ text('nav_settings') }}
            </a>
        </li>
        <li class="{{ $liClass }}">
            <a id="nav-link-scene" aria-label="3d scene" href="{{ route('scene.index') }}"
                class="{{ $linkBaseClass }} {{ (isset($navbar_active) && $navbar_active == 'scene') ? $linkActiveClass : $linkInactiveClass }}">
                3D Scene
            </a>
        </li>
        <li class="{{ $liClass }}">
            <div class="{{ $isBootstrap ? 'col-md-4' : '' }}">
                <form method="post" action="/logout">
                    <button
                        class="{{ $isBootstrap ? 'btn btn-outline-danger logout-btn' : 'text-red-400 hover:text-red-300 text-sm font-medium' }}">
                        {{ text('nav_logout') }}
                    </button>
                </form>
            </div>
        </li>
    @endauth
</ul>