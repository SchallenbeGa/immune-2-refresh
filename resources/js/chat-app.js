import { Immune } from '@immune/Core';
import { Chat } from '@immune/ui/ChatManager';

document.addEventListener('DOMContentLoaded', () => {
    // Boot Immune Core
    Immune.boot();

    // Initialize Chat UI
    Chat.init({
        input: '#user_query',
        sendBtn: '#sndCht',
        chatList: '#chat-list',
        scrollContainer: '#c_history',
        convId: '#conversation_id',
        reqId: '#req_id'
    });

    console.log("✅ Immune Chat App Initialized");
});
