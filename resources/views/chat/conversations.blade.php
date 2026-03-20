<style>
  ul li:last-child {
    border-bottom: none
  }
</style>
<ul class="conv-history">
  @foreach($conversations as $conversation)

    <li class="whover">
      @include('chat.span_conversation', ['conversation' => $conversation])

      <form action="{{ route('conversations.delete', $conversation->id) }}" method="POST" class="inline">
        @csrf
        @method('DELETE')
        <a class="btn btn-action" href="/requests/{{ $conversation->id }}/feed">o</a>
        <button class="btn btn-action" type="submit">x</button>
      </form>
    </li>

  @endforeach
</ul>