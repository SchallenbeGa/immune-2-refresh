<div class="inline">
    @csrf
    <input type="text" name="name" value="{{ $notebook->name }}"
           autofocus
           class="rename_span_s"
           hx-post="{{ route('htmx.notebook.rename', $notebook) }}"
           hx-target="this"
           hx-swap="outerHTML"
           hx-trigger="keyup[enter], blur"
    />
</div>
