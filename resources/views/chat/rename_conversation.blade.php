<div class="inline">
<input type="hidden" name="_token" value="{{ csrf_token() }}">
    <input type="text" name="title" value="{{ $conversation->title }}"
           autofocus
           class="rename_span_s"
           hx-post="{{ route('htmx.conversation.rename', $conversation) }}"
           hx-target="this"
           hx-swap="outerHTML"
           hx-trigger="keyup[enter], blur"
    />
</div>