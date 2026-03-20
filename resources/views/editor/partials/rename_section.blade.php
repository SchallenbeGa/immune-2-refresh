<div class="inline">
    @csrf
    <input type="text" name="name" value="{{ $section->name }}"
           class="rename_span_s"
           autofocus
           hx-post="{{ route('htmx.section.rename', $section) }}"
           hx-target="this"
           hx-swap="outerHTML"
           hx-trigger="keyup[enter], blur"
    />
</div>
