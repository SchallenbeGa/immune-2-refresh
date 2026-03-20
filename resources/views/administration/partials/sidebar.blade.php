<button id="sidebar-toggle-btn-inside" role="button"
    class="btn btn-sm btn-outline-primary d-md-none mt-1 ml-1 sidebar-toggle">☰</button>

<a class="btn dashboard-btn @if(isset($nav_active) && $nav_active == 'dashboard') active @endif"
    data-section="administration" href="{{ route('admin.index') }}">
    {{ text('dashboard_title') }}
</a>

<a class="btn btn-primary text-white font-bold my-2" href="{{ route('admin.article.write') }}"
    style="background-color:var(--color-primary);border:none;">
    + Write Article
</a>

<div class="sidebar-header"
    style="font-size:11px; font-weight:700; color:#94a3b8; margin: 12px 0 4px 0; text-transform:uppercase;">Content
</div>

{{-- Pages Section --}}
<a class="btn admin-btn @if(isset($nav_active) && $nav_active == 'pages') active @endif"
    href="{{ route('admin.pages.index') }}">
    Pages
</a>

@if(\App\Domains\Publishing\Models\SiteSetting::val('feature_commerce', true))
    <a class="btn admin-btn @if(isset($nav_active) && $nav_active == 'products') active @endif"
        href="{{ route('admin.products.index') }}">
        Products
    </a>
@endif

<a class="btn admin-btn @if(isset($nav_active) && $nav_active == 'menu') active @endif"
    href="{{ route('admin.menus.index') }}">
    Menu Builder
</a>

<a class="btn admin-btn @if(isset($nav_active) && $nav_active == 'features') active @endif"
    href="{{ route('admin.features.index') }}">
    Project Features
</a>

<a class="btn admin-btn @if(isset($nav_active) && $nav_active == 'appearance') active @endif"
    href="{{ route('admin.appearance.index') }}">
    Appearance
</a>

<a class="btn admin-btn @if(isset($nav_active) && $nav_active == 'snapshots') active @endif"
    href="{{ route('admin.snapshots.index') }}">
    Site Snapshots
</a>

<a class="btn admin-btn @if(isset($nav_active) && $nav_active == 'seo') active @endif"
    href="{{ route('admin.seo.index') }}">
    Global SEO
</a>

<a class="btn admin-btn @if(isset($nav_active) && $nav_active == 'media') active @endif"
    href="{{ route('admin.media.index') }}">
    Media Library
</a>

{{-- Models Loop --}}
@foreach($models as $m)
    @if($m === 'Articles')
        @if(\App\Domains\Publishing\Models\SiteSetting::val('feature_blog', true))
            <a class="btn admin-btn @if(isset($nav_active) && $nav_active == 'articles') active @endif"
                href="{{ route('admin.list', 'articles') }}">Articles (Blog)</a>
        @endif
    @else
        <a class="btn admin-btn @if(isset($nav_active) && isset($model) && $model == strtolower($m)) active @endif"
            href="{{ route('admin.list', $m) }}">{{ ucfirst($m) }}</a>
    @endif
@endforeach

<hr>
<div class="sidebar-header"
    style="font-size:11px; font-weight:700; color:#94a3b8; margin: 8px 0 4px 0; text-transform:uppercase;">System</div>

<a class="btn admin-btn" hx-target="#admin-content" hx-indicator="#spinner" data-section="admin.stat"
    hx-get="{{ route('admin.stat') }}">Website</a>
<a class="btn admin-btn" hx-target="#admin-content" hx-indicator="#spinner" data-section="check.index"
    hx-get="{{ route('check.index') }}">Check</a>
<a class="btn admin-btn @if(isset($nav_active) && $nav_active == 'notifications') active @endif"
    href="{{ route('notifications.index') }}">Notifications</a>

<a class="btn admin-btn" hx-target="#admin-content" hx-indicator="#spinner" data-section="site-settings.index"
    hx-get="{{ route('site-settings.index') }}">Mechanic</a>
<a class="btn admin-btn" hx-target="#admin-content" hx-indicator="#spinner" data-section="site-texts.index"
    hx-get="{{ route('site-texts.index') }}">{{ text('nav_translation') }}</a>