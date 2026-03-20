@props(['active' => null, 'models' => []])

<button id="sidebar-toggle-btn" role="button"
    class="btn btn-sm btn-outline-primary d-md-none mt-1 sidebar-toggle">☰</button>

<div class="col-md-3 sidebar-over" id="sidebar">
    <button id="sidebar-toggle-btn-inside" role="button"
        class="btn btn-sm btn-outline-primary d-md-none mt-1 ml-1 sidebar-toggle">☰</button>

    <a class="btn dashboard-btn {{ $active === 'dashboard' ? 'active' : '' }}" data-section="administration"
        href="{{ route('admin.index') }}">
        {{ text('dashboard_title') }}
    </a>

    {{-- Fixed Links --}}
    <a class="btn admin-btn {{ $active === 'website' ? 'active' : '' }}" hx-target="#admin-content"
        hx-indicator="#spinner" data-section="admin.stat" hx-get="{{ route('admin.stat') }}">Website</a>

    <a class="btn admin-btn {{ $active === 'check' ? 'active' : '' }}" hx-target="#admin-content"
        hx-indicator="#spinner" data-section="check.index" hx-get="{{ route('check.index') }}">Check</a>

    <a class="btn admin-btn {{ $active === 'seo-manager' ? 'active' : '' }}" hx-target="#admin-content"
        hx-indicator="#spinner" hx-get="{{ route('admin.seo-manager.index') }}">SEO Manager</a>

    <a class="btn admin-btn {{ $active === 'agents' ? 'active' : '' }}"
        href="{{ route('workflows.standalone.index') }}">AI Agents</a>

    <hr>

    {{-- Dynamic Models --}}
    @php
        // Ideally this comes from a shared provider or composer, 
        // but for now we fallback to checking if $models exists or recreating the list 
        // to ensure the sidebar works even if the controller didn't pass $models.
        // In the original code, $models was passed from controller.
        $models = $models ?? [
            'User',
            'Post',
            'Role',
            'Permission', // Fallback list if not passed, but we should rely on View Composer or passed var
        ];
        // However, checking the original index.blade.php, it uses $models. 
        // We will assume $models is available in the view scope or passed.
        // If this component is used in list.blade.php (htmx partial), the sidebar might not be re-rendered 
        // there, or if it is, $models needs to be shared. 
        // IMPORTANT: The original list.blade.php did NOT include the sidebar (it was just the content).
        // The original index.blade.php had the sidebar.
        // So this sidebar component is primarily for the main layout wrapper.
    @endphp

    @if(isset($models))
        @foreach($models as $m)
            <a class="btn admin-btn {{ $active === strtolower($m) ? 'active' : '' }}" hx-target="#admin-content"
                hx-indicator="#spinner" hx-get="{{ route('admin.list', $m)}}" data-section="{{ strtolower($m) }}"
                href="{{ route('admin.list', $m) }}">{{ ucfirst($m) }}</a>
        @endforeach
    @endif
</div>

<script>
    (function () {
        const sidebar_admin = document.getElementById('sidebar');
        const toggleBtn_ad = document.getElementById('sidebar-toggle-btn');
        const toggleBtn_ad_in = document.getElementById('sidebar-toggle-btn-inside');

        if (sidebar_admin && toggleBtn_ad) {
            function toggleSidebar(event) {
                event.preventDefault();
                if (sidebar_admin.style.transform === 'translateX(0px)') {
                    sidebar_admin.style.transform = 'translateX(-100%)';
                } else {
                    sidebar_admin.style.transform = 'translateX(0)';
                }
            }

            toggleBtn_ad.addEventListener('click', toggleSidebar);
            if (toggleBtn_ad_in) toggleBtn_ad_in.addEventListener('click', toggleSidebar);

            document.addEventListener('click', (e) => {
                if (window.innerWidth < 768 && !sidebar_admin.contains(e.target) && e.target !== toggleBtn_ad && e.target !== toggleBtn_ad_in) {
                    sidebar_admin.style.transform = 'translateX(-100%)';
                }
            });

            const sidebarLinks = sidebar_admin.querySelectorAll('a.btn');
            sidebarLinks.forEach(link => {
                link.addEventListener('click', function () {
                    sidebarLinks.forEach(l => l.classList.remove('active'));
                    this.classList.add('active');
                    if (window.innerWidth < 768) {
                        sidebar_admin.style.transform = 'translateX(-100%)';
                    }
                });
            });
        }
    })();
</script>