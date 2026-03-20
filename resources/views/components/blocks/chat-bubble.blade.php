@php
    $settings = $block['settings'] ?? [];
    $position = $settings['position'] ?? 'bottom-right';
    $theme = $settings['theme'] ?? 'primary';
    $title = $settings['title'] ?? 'Chat with us';
    $subtitle = $settings['subtitle'] ?? 'We typically reply within minutes';
    $initialMessage = $settings['initial_message'] ?? 'Hi! How can we help you today?';
    $workflowId = $settings['workflow_id'] ?? null;
    $showAvatar = $settings['show_avatar'] ?? true;
    $avatarUrl = $settings['avatar_url'] ?? null;

    $positionClasses = match ($position) {
        'bottom-left' => 'left: 20px; right: auto;',
        'top-right' => 'top: 20px; bottom: auto;',
        'top-left' => 'top: 20px; bottom: auto; left: 20px; right: auto;',
        default => 'right: 20px; bottom: 20px;', // bottom-right
    };
@endphp

<style>
    .chat-bubble-widget {
        position: fixed;
        {{ $positionClasses }}
        z-index: 9999;
        font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
    }

    .chat-bubble-trigger {
        width: 60px;
        height: 60px;
        border-radius: 50%;
        background: var(--bs-{{ $theme }}, #0d6efd);
        border: none;
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
        cursor: pointer;
        display: flex;
        align-items: center;
        justify-content: center;
        transition: transform 0.2s, box-shadow 0.2s;
    }

    .chat-bubble-trigger:hover {
        transform: scale(1.05);
        box-shadow: 0 6px 20px rgba(0, 0, 0, 0.2);
    }

    .chat-bubble-trigger i {
        font-size: 28px;
        color: white;
    }

    .chat-bubble-window {
        position: absolute;
        bottom: 70px;
        {{ str_contains($position, 'left') ? 'left: 0;' : 'right: 0;' }}
        width: 360px;
        max-width: calc(100vw - 40px);
        height: 500px;
        max-height: calc(100vh - 120px);
        background: white;
        border-radius: 16px;
        box-shadow: 0 8px 32px rgba(0, 0, 0, 0.15);
        display: none;
        flex-direction: column;
        overflow: hidden;
    }

    .chat-bubble-window.open {
        display: flex;
    }

    .chat-bubble-header {
        padding: 16px;
        background: var(--bs-{{ $theme }}, #0d6efd);
        color: white;
    }

    .chat-bubble-header h4 {
        margin: 0;
        font-size: 16px;
        font-weight: 600;
    }

    .chat-bubble-header p {
        margin: 4px 0 0;
        font-size: 12px;
        opacity: 0.9;
    }

    .chat-bubble-messages {
        flex: 1;
        overflow-y: auto;
        padding: 16px;
        background: #f8f9fa;
    }

    .chat-bubble-message {
        max-width: 80%;
        padding: 10px 14px;
        border-radius: 18px;
        margin-bottom: 8px;
        font-size: 14px;
        line-height: 1.4;
    }

    .chat-bubble-message.bot {
        background: white;
        margin-right: auto;
        border-bottom-left-radius: 4px;
        box-shadow: 0 1px 2px rgba(0, 0, 0, 0.1);
    }

    .chat-bubble-message.user {
        background: var(--bs-{{ $theme }}, #0d6efd);
        color: white;
        margin-left: auto;
        border-bottom-right-radius: 4px;
    }

    .chat-bubble-typing {
        display: flex;
        gap: 4px;
        padding: 10px 14px;
        background: white;
        border-radius: 18px;
        border-bottom-left-radius: 4px;
        max-width: 60px;
    }

    .chat-bubble-typing span {
        width: 8px;
        height: 8px;
        background: #adb5bd;
        border-radius: 50%;
        animation: typing-bounce 1.4s infinite ease-in-out;
    }

    .chat-bubble-typing span:nth-child(1) {
        animation-delay: 0s;
    }

    .chat-bubble-typing span:nth-child(2) {
        animation-delay: 0.2s;
    }

    .chat-bubble-typing span:nth-child(3) {
        animation-delay: 0.4s;
    }

    @keyframes typing-bounce {

        0%,
        80%,
        100% {
            transform: scale(1);
            opacity: 0.5;
        }

        40% {
            transform: scale(1.2);
            opacity: 1;
        }
    }

    .chat-bubble-input-area {
        padding: 12px 16px;
        border-top: 1px solid #e9ecef;
        display: flex;
        gap: 8px;
    }

    .chat-bubble-input {
        flex: 1;
        border: 1px solid #dee2e6;
        border-radius: 24px;
        padding: 10px 16px;
        font-size: 14px;
        outline: none;
        transition: border-color 0.2s;
    }

    .chat-bubble-input:focus {
        border-color: var(--bs-{{ $theme }}, #0d6efd);
    }

    .chat-bubble-send {
        width: 40px;
        height: 40px;
        border-radius: 50%;
        background: var(--bs-{{ $theme }}, #0d6efd);
        border: none;
        color: white;
        cursor: pointer;
        display: flex;
        align-items: center;
        justify-content: center;
        transition: opacity 0.2s;
    }

    .chat-bubble-send:hover {
        opacity: 0.9;
    }

    .chat-bubble-send:disabled {
        opacity: 0.5;
        cursor: not-allowed;
    }
</style>

<div class="chat-bubble-widget" id="chat-bubble-widget-{{ $block['id'] ?? 'main' }}"
    data-workflow-id="{{ $workflowId }}" data-initial-message="{{ $initialMessage }}">

    <!-- Trigger Button -->
    <button class="chat-bubble-trigger" onclick="toggleChatBubble(this)">
        <i class="bi bi-chat-dots"></i>
    </button>

    <!-- Chat Window -->
    <div class="chat-bubble-window">
        <div class="chat-bubble-header">
            @if($showAvatar && $avatarUrl)
                <img src="{{ $avatarUrl }}" alt="Avatar"
                    style="width: 32px; height: 32px; border-radius: 50%; margin-bottom: 8px;">
            @endif
            <h4>{{ $title }}</h4>
            <p>{{ $subtitle }}</p>
        </div>

        <div class="chat-bubble-messages">
            <!-- Messages will be injected here -->
        </div>

        <div class="chat-bubble-input-area">
            <input type="text" class="chat-bubble-input" placeholder="Type a message..."
                onkeypress="if(event.key==='Enter')sendChatBubbleMessage(this)">
            <button class="chat-bubble-send" onclick="sendChatBubbleMessage(this.previousElementSibling)">
                <i class="bi bi-send"></i>
            </button>
        </div>
    </div>
</div>

<script>
    (function () {
        // Initialize on load
        document.addEventListener('DOMContentLoaded', function () {
            const widget = document.getElementById('chat-bubble-widget-{{ $block['id'] ?? 'main' }}');
            const initialMsg = widget.dataset.initialMessage;
            if (initialMsg) {
                addChatMessage(widget, initialMsg, 'bot');
            }
        });
    })();

    function toggleChatBubble(trigger) {
        const widget = trigger.closest('.chat-bubble-widget');
        const window = widget.querySelector('.chat-bubble-window');
        window.classList.toggle('open');

        if (window.classList.contains('open')) {
            const input = window.querySelector('.chat-bubble-input');
            setTimeout(() => input.focus(), 100);
        }
    }

    function addChatMessage(widget, text, type) {
        const container = widget.querySelector('.chat-bubble-messages');
        const msg = document.createElement('div');
        msg.className = 'chat-bubble-message ' + type;
        msg.textContent = text;
        container.appendChild(msg);
        container.scrollTop = container.scrollHeight;
    }

    function showTypingIndicator(widget) {
        const container = widget.querySelector('.chat-bubble-messages');
        const typing = document.createElement('div');
        typing.className = 'chat-bubble-typing';
        typing.id = 'typing-indicator';
        typing.innerHTML = '<span></span><span></span><span></span>';
        container.appendChild(typing);
        container.scrollTop = container.scrollHeight;
    }

    function hideTypingIndicator(widget) {
        const typing = widget.querySelector('#typing-indicator');
        if (typing) typing.remove();
    }

    async function sendChatBubbleMessage(input) {
        const message = input.value.trim();
        if (!message) return;

        const widget = input.closest('.chat-bubble-widget');
        const workflowId = widget.dataset.workflowId;

        // Add user message
        addChatMessage(widget, message, 'user');
        input.value = '';

        // Show typing indicator
        showTypingIndicator(widget);

        try {
            // Send to workflow API
            const response = await fetch('/api/chat/workflow/' + (workflowId || 'default') + '/execute', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || ''
                },
                body: JSON.stringify({ message: message })
            });

            const data = await response.json();
            hideTypingIndicator(widget);

            if (data.response) {
                addChatMessage(widget, data.response, 'bot');
            } else {
                addChatMessage(widget, 'Sorry, something went wrong. Please try again.', 'bot');
            }
        } catch (error) {
            hideTypingIndicator(widget);
            addChatMessage(widget, 'Connection error. Please try again.', 'bot');
            console.error('Chat error:', error);
        }
    }
</script>