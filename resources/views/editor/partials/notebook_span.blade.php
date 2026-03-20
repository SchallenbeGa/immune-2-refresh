<span class="editable flex-grow-1 truncate-text note_span"
      hx-get="{{ route('htmx.notebook.rename', $notebook) }}"
      hx-target="this"
      hx-swap="outerHTML">
      <img style="display: inline;width:1rem;margin-right:0.5rem" src="/assets/images/book2.svg"><b>{{ ucfirst($notebook->name) }}</b>
</span>
