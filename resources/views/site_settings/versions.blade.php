
<div class="container">
    <h1>Versions for {{ $item->key }}</h1>

    <table class="table">
        <thead><tr><th>#</th><th>When</th><th>User</th><th>Note</th><th>Actions</th></tr></thead>
        <tbody>
        @foreach($versions as $v)
            <tr>
                <td>{{ $v->id }}</td>
                <td>{{ $v->created_at }}</td>
                <td>{{ optional($v->user)->name ?? $v->user_id }}</td>
                <td>{{ $v->note }}</td>
                <td>
                    <form hx-indicator="#spinner" hx-target="#admin-content" class="inline" hx-post="{{ route('site-settings.revert', [$item->id, $v->id]) }}">
                        @csrf
                        <button class="btn btn-sm btn-warning">Revert</button>
                    </form>
                    <button class="btn btn-sm btn-outline-secondary" onclick="showVersion({{ json_encode($v->value) }})">Preview</button>
                </td>
            </tr>
        @endforeach
        </tbody>
    </table>
    <a hx-target="#admin-content" hx-indicator="#spinner" hx-get="{{ route('site-settings.index') }}" class="btn btn-link">{{ text('back_btn') }}</a>
    {{ $versions->links() }}
</div>

<script>
function showVersion(value) {
    const w = window.open('', '_blank');
    w.document.write(value);
}
</script>
