@extends('layouts.app')

@section('content')
    <div class="easy_form_layout" style="height: calc(100vh - 60px);">
        <div class="easy-editor-content" id="edit_div" style="overflow-y: auto;">
            <div class="sites-dashboard py-5 bg-white">
                <div class="container">
                    {{-- Header --}}
                    <div class="text-center mb-5">
                        <h1 class="h2 font-weight-bold mb-2">{{ text('nav_websites') }}</h1>
                        <p class="text-muted">
                            {{ text('sites_dashboard_subtitle') }}
                        </p>
                    </div>

                    {{-- Tabs --}}
                    <div class="d-flex justify-content-center mb-4">
                        <div class="nav nav-pills custom-pills" id="sites-tabs" role="tablist">
                            <a class="nav-link {{ $current_status !== 'archived' ? 'active' : '' }}"
                                href="{{ route('sites.index') }}">
                                {{ text('sites_tab_active') }}
                            </a>
                            <a class="nav-link {{ $current_status === 'archived' ? 'active' : '' }}"
                                href="{{ route('sites.index', ['status' => 'archived']) }}">
                                {{ text('sites_tab_archived') }}
                            </a>
                        </div>
                    </div>

                    {{-- Search and View Toggle --}}
                    <div class="row mb-4">
                        <div class="col-md-8">
                            <form method="GET" action="{{ route('sites.index') }}" class="form-inline">
                                <input type="hidden" name="status" value="{{ $current_status }}">
                                <input type="hidden" name="view" value="{{ $view }}">
                                <div class="input-group w-100">
                                    <input type="text" name="search" class="form-control border-right-0"
                                        placeholder="{{ text('sites_search_placeholder') }}" value="{{ $search ?? '' }}">
                                    <div class="input-group-append">
                                        <button class="btn btn-outline-secondary border-left-0" type="submit">
                                            <i class="bi bi-search"></i>
                                        </button>
                                    </div>
                                </div>
                            </form>
                        </div>
                        <div class="col-md-4 text-right">
                            <div class="btn-group" role="group">
                                <a href="{{ route('sites.index', array_merge(request()->all(), ['view' => 'grid'])) }}"
                                    class="btn btn-outline-secondary {{ $view === 'grid' ? 'active' : '' }}">
                                    <i class="bi bi-grid-3x3-gap"></i> {{ text('view_grid') }}
                                </a>
                                <a href="{{ route('sites.index', array_merge(request()->all(), ['view' => 'list'])) }}"
                                    class="btn btn-outline-secondary {{ $view === 'list' ? 'active' : '' }}">
                                    <i class="bi bi-list-ul"></i> {{ text('view_list') }}
                                </a>
                            </div>
                        </div>
                    </div>

                    {{-- Success Message --}}
                    @if(session('success'))
                        <div class="alert alert-success alert-dismissible fade show shadow-sm border-0 mb-4" role="alert">
                            <i class="bi bi-check-circle-fill mr-2"></i> {{ session('success') }}
                            <button type="button" class="close" data-dismiss="alert">
                                <span>&times;</span>
                            </button>
                        </div>
                    @endif

                    {{-- Websites Grid --}}
                    @if($websites->count() > 0)
                        <div class="row mt-1">
                            {{-- Create New Card (Only on Active tab) --}}
                            @if($current_status !== 'archived')
                                <div class="col-md-6 col-lg-4 mb-4">
                                    <div class="card h-100 border-0 shadow-sm website-card">
                                        <div class="website-preview d-flex align-items-center justify-content-center bg-light text-muted"
                                            style="height: 160px;">
                                            <i class="bi bi-plus-lg" style="font-size: 2rem;"></i>
                                        </div>
                                        <div class="">
                                            <h5 class="card-title font-weight-bold">{{ text('create_new_btn') }}</h5>
                                            <p class="card-text text-muted small mb-4">
                                                {{ text('sites_create_desc') }}
                                            </p>
                                            <a href="{{ route('sites.create') }}" class="btn btn-primary">
                                                {{ text('new_badge') }}
                                            </a>
                                        </div>
                                    </div>
                                </div>
                            @endif

                            @foreach($websites as $website)
                                @php
                                    // Deterministic gradient based on ID
                                    $gradients = [
                                        'linear-gradient(135deg, #e0c3fc 0%, #8ec5fc 100%)',
                                        'linear-gradient(120deg, #f6d365 0%, #fda085 100%)',
                                        'linear-gradient(to right, #43e97b 0%, #38f9d7 100%)',
                                        'linear-gradient(to right, #ff9966 0%, #ff5e62 100%)',
                                        'linear-gradient(to top, #30cfd0 0%, #330867 100%)',
                                    ];
                                    $bg = $gradients[$website->id % count($gradients)];
                                @endphp

                                <div class="col-md-6 col-lg-4 mb-4">
                                    <div class="card h-100 border-0 shadow-sm website-card">
                                        {{-- Preview Icon Area --}}
                                        <div class="website-preview d-flex align-items-center justify-content-center position-relative"
                                            style="background: {{ $bg }}; color: white; height: 160px;">

                                            <i class="bi bi-window"
                                                style="font-size: 2.5rem; text-shadow: 0 2px 4px rgba(0,0,0,0.1);"></i>

                                            {{-- Status Badge --}}
                                            <div class="position-absolute top-0 right-0 m-3">
                                                @if($website->is_published)
                                                    <span class="badge badge-success shadow-sm">{{ text('status_published') }}</span>
                                                @else
                                                    <span
                                                        class="badge badge-light shadow-sm text-muted">{{ text('status_draft') }}</span>
                                                @endif
                                            </div>
                                        </div>

                                        <div class="">
                                            <div class="d-flex justify-content-between align-items-start mb-2">
                                                <div>
                                                    <h5 class="card-title font-weight-bold mb-1 text-truncate"
                                                        style="max-width: 200px;" title="{{ $website->name }}">
                                                        {{ $website->name }}
                                                    </h5>
                                                    <small class="text-muted d-block text-truncate" style="max-width: 200px;">
                                                        {{ $website->custom_domain ?? $website->slug . '.immune.app' }}
                                                    </small>
                                                </div>
                                                <div class="dropdown-menu dropdown-menu-right border-0 shadow">
                                                    <form action="{{ route('sites.duplicate', $website->id) }}" method="POST">
                                                        @csrf
                                                        <button class="btn-action" type="submit"><i class="bi bi-files mr-2"></i>
                                                        </button>
                                                    </form>
                                                    <div class="dropdown-divider"></div>
                                                    <form action="{{ route('builder.export.code', $website->id) }}" method="POST">
                                                        @csrf
                                                        <button class="btn-action" type="submit" title="Export Laravel Code"><i
                                                                class="bi bi-code-slash mr-2"></i></button>
                                                    </form>
                                                    <div class="dropdown-divider"></div>
                                                    @if($website->archived_at)
                                                        <form action="{{ route('sites.restore', $website->id) }}" method="POST">
                                                            @csrf
                                                            <button class="btn-action" type="submit"><i
                                                                    class="bi bi-arrow-counterclockwise mr-2"></i></button>
                                                        </form>
                                                    @else
                                                        <form action="{{ route('sites.archive', $website->id) }}" method="POST">
                                                            @csrf
                                                            <button class="btn-action" type="submit"><i
                                                                    class="bi bi-archive mr-2"></i></button>
                                                        </form>
                                                    @endif
                                                    <form action="{{ route('sites.destroy', $website->id) }}" method="POST"
                                                        onsubmit="return confirm('Are you sure?');">
                                                        @csrf
                                                        @method('DELETE') <!-- Assuming destroy route needs DELETE method -->
                                                        <button class="btn-action" type="submit"><i
                                                                class="bi bi-trash mr-2"></i></button>
                                                    </form>
                                                </div>
                                            </div>

                                            {{-- Quick Stats --}}
                                            <div class="mb-3">
                                                <div class="d-flex justify-content-between align-items-center mb-2">
                                                    <span class="badge badge-light border font-weight-normal text-muted">
                                                        <i class="bi bi-file-earmark-text mr-1"></i>
                                                        {{ $website->pages_count ?? $website->pages->count() }}
                                                        {{ text('pages_count') }}
                                                    </span>
                                                    @if($website->orders_count > 0)
                                                        <span class="badge badge-light border font-weight-normal text-muted">
                                                            <i class="bi bi-box-seam mr-1"></i> {{ $website->orders_count }}
                                                            {{ text('orders_count') }}
                                                        </span>
                                                    @endif
                                                </div>
                                                @if($website->total_revenue > 0)
                                                    <div class="mb-2">
                                                        <small class="text-muted">{{ text('revenue_label') }}</small>
                                                        <strong
                                                            class="text-success">${{ number_format($website->total_revenue, 2) }}</strong>
                                                    </div>
                                                @endif
                                                <small class="text-muted d-block">
                                                    {{ text('updated_at_label') }} {{ $website->updated_at->diffForHumans() }}
                                                </small>
                                            </div>

                                            {{-- Main Action --}}
                                            <a href="{{ route('builder.edit', $website->id) }}"
                                                class="btn btn-primary btn-block btn-sm mt-auto shadow-sm">
                                                {{ text('edit_website_btn') }}
                                            </a>

                                            {{-- Secondary Actions Row --}}
                                            <div class="mt-3 d-flex justify-content-between px-2">
                                                <a href="{{ route('builder.database.index', $website) }}" class="text-muted"
                                                    title="Database" data-toggle="tooltip"><i class="bi bi-database"></i></a>
                                                <a href="{{ route('builder.workflows.index', $website) }}" class="text-muted"
                                                    title="Workflows" data-toggle="tooltip"><i class="bi bi-diagram-3"></i></a>
                                                <a href="{{ route('builder.agent.builder', $website->id) }}" class="text-muted"
                                                    title="AI Agents" data-toggle="tooltip"><i class="bi bi-robot"></i></a>
                                                <a href="{{ route('public.site.home', $website->id) }}" target="_blank"
                                                    class="text-muted" title="Preview" data-toggle="tooltip"><i
                                                        class="bi bi-eye"></i></a>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @else
                        {{-- Empty State --}}
                        <div class="text-center py-5">

                            <h3 class="font-weight-bold mb-2">{{ text('sites_no_projects') }}</h3>
                            <p class="text-muted mb-4" style="max-width: 400px; margin: 0 auto;">
                                @if($current_status === 'archived')
                                    {{ text('sites_no_archived') }}
                                @else
                                    {{ text('sites_start_first_project') }}
                                @endif
                            </p>
                            <a href="{{ route('sites.create') }}" class="btn btn-primary btn-lg rounded-pill px-5 shadow-sm">
                                {{ text('create_website_btn') }}
                            </a>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
    </div>

    <style>
        .website-card {
            transition: all 0.3s ease;
            overflow: hidden;
            border-radius: 12px;
            border: 1px solid #eee !important;
        }

        .website-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 12px 24px rgba(0, 0, 0, 0.08) !important;
            border-color: var(--primary-color) !important;
        }

        .custom-pills .nav-link {
            border-radius: 20px;
            padding: 0.5rem 2rem;
            color: #6c757d;
            font-weight: 500;
            margin: 0 5px;
            transition: all 0.2s;
        }

        .custom-pills .nav-link:hover {
            background-color: #f8f9fa;
            color: var(--primary-color);
        }

        .custom-pills .nav-link.active {
            background-color: var(--primary-color, #667eea);
            color: white;
            box-shadow: 0 4px 10px rgba(102, 126, 234, 0.3);
        }
    </style>


@endsection