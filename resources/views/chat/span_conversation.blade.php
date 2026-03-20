<span class="editable flex-grow-1 truncate-text"
      hx-get="{{ route('htmx.conversation.rename', $conversation) }}"
      hx-target="this"
      hx-swap="outerHTML">
      {{ ucfirst($conversation->title) }}
</span>