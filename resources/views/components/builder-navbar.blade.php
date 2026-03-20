{{-- Builder Navigation Items --}}
<div class="d-flex align-items-center gap-3">
    @auth
        {{-- Authenticated User Links --}}
        <a href="{{ route('sites.index') }}" class="nav-link text-dark font-weight-medium">
            <i class="bi bi-grid-3x3-gap me-1"></i> My Sites
        </a>


        {{-- User Dropdown --}}
        <div class="dropdown">
            <button class="btn btn-sm btn-outline-primary dropdown-toggle" type="button" id="userDropdown"
                data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                <i class="bi bi-person-circle me-1"></i> {{ auth()->user()->name }}
            </button>
            <div class="dropdown-menu dropdown-menu-right shadow-lg border-0" aria-labelledby="userDropdown"
                style="border-radius: 12px;">
                <a class="dropdown-item py-2" href="{{ route('settings.index') }}">
                    <i class="bi bi-gear me-2"></i> Settings
                </a>
                <div class="dropdown-divider"></div>
                <form method="post" action="{{ route('logout') }}" class="px-3 py-2">
                    @csrf
                    <button class="btn btn-sm btn-danger btn-block" style="border-radius: 20px;">
                        <i class="bi bi-box-arrow-right me-1"></i> Logout
                    </button>
                </form>
            </div>
        </div>
    @else
        {{-- Guest Links --}}

        <a href="{{ route('login') }}" class="btn btn-sm btn-outline-primary">
            Log In
        </a>

        <a href="{{ route('signup') }}" class="btn btn-sm btn-primary shadow"
            style="background: var(--primary-gradient); border: none; border-radius: 20px;">
            Get Started
        </a>
    @endauth
</div>

<style>
    .nav-link {
        text-decoration: none;
        transition: color 0.2s ease;
    }

    .nav-link:hover {
        color: var(--primary-color) !important;
    }

    .gap-3 {
        gap: 1rem;
    }

    .dropdown-menu {
        margin-top: 0.5rem;
    }

    .dropdown-item {
        transition: background-color 0.2s ease;
    }

    .dropdown-item:hover {
        background-color: #f8f9fa;
    }
</style>

<script>
    // Bootstrap dropdown functionality
    document.addEventListener('DOMContentLoaded', function () {
        const dropdownToggle = document.getElementById('userDropdown');
        if (dropdownToggle) {
            dropdownToggle.addEventListener('click', function (e) {
                e.preventDefault();
                const dropdownMenu = this.nextElementSibling;
                dropdownMenu.classList.toggle('show');
            });

            // Close dropdown when clicking outside
            document.addEventListener('click', function (e) {
                if (!e.target.closest('.dropdown')) {
                    document.querySelectorAll('.dropdown-menu').forEach(menu => {
                        menu.classList.remove('show');
                    });
                }
            });
        }
    });
</script>