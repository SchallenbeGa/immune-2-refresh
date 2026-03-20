<form
    hx-post="{{ route('htmx.article.rename', $article) }}"
    hx-target="#sidebar-container"
    hx-swap="outerHTML"
    class="d-inline"
>
    @csrf
    <input
        type="text"
        name="title"
        class="inline rename_span_l"
        value="{{ $article->title }}"
        autofocus
        onkeydown="if(event.key==='Enter'){event.preventDefault();this.form.requestSubmit();}"
        onfocus="this.dataset.focused=true"
        onblur="if(this.dataset.focused){this.form.requestSubmit();}"
    />
</form>
