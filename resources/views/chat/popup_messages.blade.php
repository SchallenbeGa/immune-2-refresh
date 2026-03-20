{{-- Popup messages view for inline loading in editor popup --}}
@if($messages->isEmpty())
    <div class="chat-empty" style="text-align: center; padding: 2rem; color: var(--color-muted, #6b7280);">
        <p class="mb-0">No messages yet</p>
        <small>Start typing below to begin the conversation.</small>
    </div>
@else
    <ul class="m-b-0 p-0 flex-column gap-3" style="list-style:none;padding-left:0;">
        @foreach($messages as $message)
            @if($message->sent)
                {{-- User Message --}}
                <li class="user-msg align-self-end text-end mb-1">
                    <div class="chat-bubble user">
                        {{ $message->user_query }}
                        <div class="timestamp text-white-50">{{ $message->created_at->format('d/m/Y H:i') }}</div>
                    </div>
                </li>

                {{-- Assistant Response --}}
                @if($message->response)
                    <li class="assistant-msg align-self-start mb-1">
                        <div class="chat-bubble assistant">
                            {!! Str::markdown($message->response) !!}
                            <div class="timestamp">{{ $message->updated_at->format('d/m/Y H:i') }}</div>
                        </div>
                    </li>
                @endif
            @else
                {{-- Pending/Failed Message --}}
                <li class="user-msg align-self-end text-end mb-1">
                    <div class="chat-bubble user pending">
                        {{ $message->user_query }}
                        <div class="timestamp text-white-50">{{ $message->created_at->format('d/m/Y H:i') }} (pending)</div>
                    </div>
                </li>
            @endif
        @endforeach
    </ul>
@endif