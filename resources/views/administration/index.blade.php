<x-admin.page active="dashboard" :models="$models">
    <div hx-trigger="load" hx-target="#admin-content" hx-indicator="#spinner" hx-get="{{ route('htmx.admin.index') }}">
    </div>
</x-admin.page>