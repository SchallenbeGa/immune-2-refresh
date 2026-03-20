<style>
  ul li:last-child {
    border-bottom: none
  }
</style>
<ul class="conv-history">
  @foreach($conversations as $conversation)
    <li class="whover conv-item {{ isset($activeConvId) && $activeConvId == $conversation->id ? 'active' : '' }}"
      data-conv-id="{{ $conversation->id }}">
      {{-- Clickable conversation title - loads messages inline --}}
      <span class="conv-title flex-grow-1 truncate-text" hx-get="/requests/{{ $conversation->id }}/popup-feed"
        hx-target="#text_chat" hx-swap="innerHTML"
        hx-on::after-request="document.getElementById('conversation_id').value='{{ $conversation->id }}'; document.querySelectorAll('.conv-item').forEach(el => el.classList.remove('active')); this.closest('.conv-item').classList.add('active');"
        style="cursor: pointer;">
        {{ ucfirst($conversation->title) }}
      </span>

      {{-- Rename button --}}
      <button class="btn-action" type="button" title="Rename"
        hx-get="{{ route('htmx.conversation.rename', $conversation) }}" hx-target="closest li" hx-swap="innerHTML">
        ✏️
      </button>

      {{-- Delete button --}}
      <form action="{{ route('conversations.delete', $conversation->id) }}" method="POST" class="inline"
        hx-delete="{{ route('conversations.delete', $conversation->id) }}" hx-target="closest li" hx-swap="outerHTML"
        hx-confirm="Delete this conversation?">
        @csrf
        @method('DELETE')
        <button class="btn-action" type="submit">x</button>
      </form>
    </li>
  @endforeach
</ul>