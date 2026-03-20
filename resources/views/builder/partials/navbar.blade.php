<div class="d-flex align-items-center w-100 justify-content-between">
    <div class="d-flex align-items-center">
        <a href="{{ route('sites.index') }}" class="btn btn-light btn-sm mr-3 ml-1">
            <i class="bi bi-arrow-left"></i> {{ text('btn_back') }}
        </a>
        <button class="btn btn-sm btn-outline-secondary mr-2" onclick="toggleLeftSidebar()" title="Toggle Left Sidebar">
            <i class="bi bi-layout-sidebar"></i>
        </button>
        <button class="btn btn-sm btn-outline-secondary mr-3" onclick="toggleSidebar()"
            title="{{ text('toggle_sidebar') }}">
            <i class="bi bi-layout-sidebar-reverse"></i>
        </button>

        <h5 class="font-weight-bold">
            {{ $website->name }}
            <span class="text-muted small ml-2">
                @if($active === 'editor') {{ text('mode_editor') }} @endif
                @if($active === 'flow') {{ text('mode_flow') }} @endif
                @if($active === 'preview') {{ text('mode_preview') }} @endif
            </span>
        </h5>
    </div>

    <div class="btn-group" style="display: flex;">
        <a href="{{ route('builder.edit', $website->id) }}"
            class="btn {{ $active === 'editor' ? 'btn-primary active' : 'btn-outline-primary' }}">
            <i class="bi bi-pencil"></i> {{ text('mode_editor') }}
        </a>
        <a href="{{ route('builder.flow', $website->id) }}"
            class="btn {{ $active === 'flow' ? 'btn-primary active' : 'btn-outline-primary' }}">
            <i class="bi bi-diagram-3-fill"></i> {{ text('mode_flow') }}
        </a>
        <a href="{{ route('builder.preview', $website->id) }}"
            class="btn {{ $active === 'preview' ? 'btn-primary active' : 'btn-outline-primary' }}">
            <i class="bi bi-eye"></i> {{ text('mode_preview') }}
        </a>
    </div>

    <div class="d-flex align-items-center">
        {{ $slot ?? '' }}
    </div>
</div>