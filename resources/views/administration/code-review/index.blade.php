<x-admin.page active="dashboard" :models="[]">
    <!-- Main Container: Full Screen, Hidden Scrollbar -->
    <div id="codetok-container">

        <!-- Top Gradient Overlay -->
        <div class="gradient-overlay top"></div>

        <!-- Main Feed (Swiper) -->
        <div id="feed" class="snap-container">
            {{-- Slides injected here --}}
        </div>

        <!-- Bottom Gradient Overlay -->
        <div class="gradient-overlay bottom"></div>

        <!-- Return Home (Top Left) -->
        <a href="{{ route('admin.index') }}" class="back-button">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2"
                stroke="currentColor" width="32" height="32">
                <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 19.5L8.25 12l7.5-7.5" />
            </svg>
        </a>

        <!-- Comment Modal -->
        <div id="comment-modal" class="modal hidden">
            <div class="modal-content">
                <div class="modal-header">
                    <h3>Chat</h3>
                    <button onclick="closeComment()" class="close-btn">✕</button>
                </div>

                <div id="chat-history" class="chat-history">
                    <!-- Messages injected here -->
                    <div class="text-center text-gray-500 mt-4">Start a conversation to get AI feedback.</div>
                </div>

                <div class="chat-input-area">
                    <textarea id="comment-text" placeholder="Type a message..." rows="1"></textarea>
                    <button onclick="saveComment()" class="send-btn">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor" width="20"
                            height="20">
                            <path
                                d="M3.478 2.405a.75.75 0 00-.926.94l2.432 7.905H13.5a.75.75 0 010 1.5H4.984l-2.432 7.905a.75.75 0 00.926.94 60.519 60.519 0 0018.445-8.986.75.75 0 000-1.218A60.517 60.517 0 003.478 2.405z" />
                        </svg>
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Profile Modal (Moved Out) -->
    <div id="profile-modal" class="modal hidden">
        <div class="modal-content profile-content">
            <div class="modal-header">
                <h3>My Code</h3>
                <button onclick="closeProfile()" class="close-btn">✕</button>
            </div>

            <div class="profile-tabs">
                <button class="tab-btn active" onclick="switchTab('pinned')">Pinned</button>
                <button class="tab-btn" onclick="switchTab('commented')">Comments</button>
            </div>

            <div id="profile-list" class="profile-list">
                <!-- Items injected here -->
                <div class="text-center text-gray-500 mt-4">Loading...</div>
            </div>
        </div>
    </div>

    <style>
        /* Reset & Layout */
        #codetok-container {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background-color: #000;
            color: #fff;
            z-index: 9999;
            overflow: hidden;
            font-family: ui-sans-serif, system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
        }

        /* Feeds & Snapping */
        .snap-container {
            height: 100%;
            width: 100%;
            overflow-y: scroll;
            scroll-snap-type: y mandatory;
            scroll-behavior: smooth;
            /* Hide scrollbar */
            -ms-overflow-style: none;
            scrollbar-width: none;
        }

        .snap-container::-webkit-scrollbar {
            display: none;
        }

        .slide {
            height: 100%;
            width: 100%;
            scroll-snap-align: start;
            position: relative;
            display: flex;
            align-items: center;
            justify-content: center;
            background-color: #111;
            overflow: hidden;
        }

        /* Code Card */
        .code-card-wrapper {
            width: 100%;
            max-width: 600px;
            padding: 10px;
            transform: scale(0.95);
            transition: transform 0.5s;
        }

        .code-card {
            background-color: #1e1e1e;
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.5);
            border: 1px solid rgba(255, 255, 255, 0.1);
            font-family: monospace;
            font-size: 13px;
            line-height: 1.5;
            max-height: 70vh;
            display: flex;
            flex-direction: column;
        }

        .code-header {
            padding: 8px 16px;
            background-color: rgba(255, 255, 255, 0.05);
            border-bottom: 1px solid rgba(255, 255, 255, 0.05);
            color: #aaa;
            font-size: 11px;
            display: flex;
            justify-content: space-between;
        }

        .code-content {
            margin: 0;
            padding: 16px;
            overflow-x: auto;
            display: block;
        }

        /* Overlays */
        .gradient-overlay {
            position: absolute;
            left: 0;
            width: 100%;
            pointer-events: none;
            z-index: 20;
        }

        .gradient-overlay.top {
            top: 0;
            height: 120px;
            background: linear-gradient(to bottom, rgba(0, 0, 0, 0.8), transparent);
        }

        .gradient-overlay.bottom {
            bottom: 0;
            height: 200px;
            background: linear-gradient(to top, rgba(0, 0, 0, 0.9), rgba(0, 0, 0, 0.4), transparent);
        }

        .back-button {
            position: absolute;
            top: 24px;
            left: 16px;
            z-index: 50;
            color: rgba(255, 255, 255, 0.8);
            transition: color 0.2s;
        }

        .back-button:hover {
            color: #fff;
        }

        /* Right Action Bar */
        .action-bar {
            position: absolute;
            bottom: 100px;
            right: 16px;
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 24px;
            z-index: 30;
        }

        .action-btn {
            background: none;
            border: none;
            padding: 0;
            cursor: pointer;
            transition: transform 0.1s;
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 4px;
            color: white;
            text-shadow: 0 1px 3px rgba(0, 0, 0, 0.5);
        }

        .action-btn:active {
            transform: scale(0.9);
        }

        .icon-shadow {
            filter: drop-shadow(0 2px 4px rgba(0, 0, 0, 0.5));
        }

        .action-label {
            font-size: 12px;
            font-weight: 600;
        }

        /* User Avatar */
        .user-avatar {
            width: 48px;
            height: 48px;
            border-radius: 50%;
            border: 1px solid white;
            padding: 1px;
            margin-bottom: 8px;
            position: relative;
        }

        .user-avatar img {
            width: 100%;
            height: 100%;
            border-radius: 50%;
            object-fit: cover;
        }

        .follow-plus {
            position: absolute;
            bottom: -8px;
            left: 50%;
            transform: translateX(-50%);
            background-color: #ef4444;
            color: white;
            width: 20px;
            height: 20px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 14px;
            font-weight: bold;
        }

        /* Next Button Spin */
        .spin-container {
            width: 40px;
            height: 40px;
            background-color: rgba(30, 30, 30, 0.8);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            animation: spin 8s linear infinite;
        }

        @keyframes spin {
            100% {
                transform: rotate(360deg);
            }
        }

        /* Bottom Info */
        .info-overlay {
            position: absolute;
            bottom: 24px;
            left: 16px;
            right: 80px;
            /* space for actions */
            z-index: 30;
            text-align: left;
        }

        .info-title {
            display: flex;
            align-items: center;
            gap: 8px;
            margin-bottom: 8px;
            font-weight: bold;
            font-size: 16px;
            text-shadow: 0 1px 2px rgba(0, 0, 0, 0.8);
        }

        .new-badge {
            background-color: #2563eb;
            font-size: 10px;
            padding: 2px 6px;
            border-radius: 4px;
        }

        .info-desc {
            font-size: 13px;
            color: #ddd;
            margin: 0;
            opacity: 0.9;
            text-shadow: 0 1px 2px rgba(0, 0, 0, 0.8);
            /* truncate multiline */
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }

        .sound-row {
            display: flex;
            align-items: center;
            gap: 8px;
            margin-top: 8px;
            font-size: 12px;
            color: rgba(255, 255, 255, 0.8);
        }

        /* Modal */
        .modal {
            position: absolute;
            inset: 0;
            background-color: rgba(0, 0, 0, 0.8);
            z-index: 100;
            display: flex;
            align-items: flex-end;
            /* bottom sheet on mobile */
            justify-content: center;
            transition: opacity 0.3s;
        }

        .modal.hidden {
            display: none;
        }

        .modal-content {
            background-color: #111;
            width: 100%;
            max-width: 450px;
            border-top-left-radius: 20px;
            border-top-right-radius: 20px;
            padding: 24px;
            border-top: 1px solid #333;
            animation: slideUp 0.3s ease-out;
            display: flex;
            flex-direction: column;
        }

        @media (min-width: 600px) {
            .modal {
                align-items: center;
            }

            .modal-content {
                border-radius: 20px;
            }
        }

        @keyframes slideUp {
            from {
                transform: translateY(100%);
            }

            to {
                transform: translateY(0);
            }
        }

        .modal-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 16px;
        }

        .modal-header h3 {
            margin: 0;
            font-size: 18px;
        }

        .close-btn {
            background: none;
            border: none;
            color: #888;
            font-size: 20px;
            cursor: pointer;
        }

        /* Chat UI */
        .chat-history {
            flex-grow: 1;
            overflow-y: auto;
            padding: 16px;
            display: flex;
            flex-direction: column;
            gap: 16px;
            background: #0f0f0f;
        }

        .chat-message {
            display: flex;
            flex-direction: column;
            max-width: 85%;
        }

        .chat-message.user {
            align-self: flex-end;
            align-items: flex-end;
        }

        .chat-message.ai {
            align-self: flex-start;
            align-items: flex-start;
        }

        .chat-bubble {
            padding: 10px 14px;
            border-radius: 18px;
            font-size: 14px;
            position: relative;
            word-wrap: break-word;
            line-height: 1.4;
        }

        .chat-message.user .chat-bubble {
            background-color: #2563eb;
            color: white;
            border-bottom-right-radius: 4px;
        }

        .chat-message.ai .chat-bubble {
            background-color: #334155;
            color: #e2e8f0;
            border-bottom-left-radius: 4px;
        }

        .chat-sender {
            font-size: 11px;
            color: #64748b;
            margin-bottom: 4px;
            margin-left: 4px;
        }

        .chat-message.user .chat-sender {
            margin-right: 4px;
            display: none;
            /* Hide for user, simpler look */
        }

        /* Input Area */
        .chat-input-area {
            padding: 12px;
            background-color: #111;
            border-top: 1px solid #333;
            display: flex;
            gap: 10px;
            align-items: center;
        }

        #comment-text {
            flex-grow: 1;
            background-color: #222;
            color: white;
            border: none;
            padding: 10px 14px;
            border-radius: 20px;
            /* Pill shape */
            height: 44px;
            /* Fixed height for single line feel, or auto-grow later */
            resize: none;
            font-family: inherit;
            margin-bottom: 0;
        }

        #comment-text:focus {
            outline: 1px solid #2563eb;
        }

        .send-btn {
            background-color: #2563eb;
            color: white;
            border: none;
            width: 40px;
            height: 40px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: background 0.2s;
        }

        .send-btn:hover {
            background-color: #1d4ed8;
        }

        /* AI Thinking Pulse */
        .thinking-dots {
            display: flex;
            gap: 4px;
            padding: 8px 12px;
        }

        .dot {
            width: 6px;
            height: 6px;
            background-color: #94a3b8;
            border-radius: 50%;
            animation: bounce 1.4s infinite ease-in-out both;
        }

        .dot:nth-child(1) {
            animation-delay: -0.32s;
        }

        .dot:nth-child(2) {
            animation-delay: -0.16s;
        }

        @keyframes bounce {

            0%,
            80%,
            100% {
                transform: scale(0);
            }

            40% {
                transform: scale(1);
            }
        }
    </style>

    {{-- Highlight.js --}}
    <link rel="stylesheet"
        href="https://cdnjs.cloudflare.com/ajax/libs/highlight.js/11.9.0/styles/atom-one-dark.min.css">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/highlight.js/11.9.0/highlight.min.js"></script>

    <script>
        const feed = document.getElementById('feed');
        let currentReview = null;
        let reviewsMap = {}; // ID -> Data

        document.addEventListener('DOMContentLoaded', () => {
            loadNextSlide();
            loadNextSlide();
        });

        async function loadNextSlide() {
            try {
                const res = await fetch("{{ route('admin.code-review.fetch') }}");
                const data = await res.json();

                // Store data
                const slideId = 'slide-' + Math.random().toString(36).substr(2, 9);
                reviewsMap[slideId] = data;

                const slide = document.createElement('div');
                slide.className = "slide";
                slide.dataset.slideId = slideId;

                // Content Structure
                slide.innerHTML = `
                    <!-- Code Container -->
                    <div class="code-card-wrapper" ondblclick="triggerHeart(this)">
                        <div class="code-card">
                            <div class="code-header">
                                <span>${data.language}</span>
                                <span>L${data.start_line} - L${data.end_line}</span>
                            </div>
                            <pre class="code-content"><code class="language-${data.language}">${escapeHtml(data.code)}</code></pre>
                        </div>
                    </div>

                    <!-- Right Action Bar -->
                    <div class="action-bar">
                        <!-- Profile -->
                        <div class="user-avatar" onclick="openProfile()">
                             <img src="https://ui-avatars.com/api/?name=Immune+Dev&background=random">
                             <div class="follow-plus">+</div>
                        </div>

                        <!-- Pin (Heart) -->
                        <div class="action-item">
                            <button onclick="togglePin(this)" class="action-btn" id="btn-pin-${data.content_hash}">
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor" width="36" height="36" class="icon-shadow">
                                    <path d="M11.645 20.91l-.007-.003-.022-.012a15.247 15.247 0 01-.383-.218 25.18 25.18 0 01-4.244-3.17C4.688 15.36 2.25 12.174 2.25 8.25 2.25 5.322 4.714 3 7.688 3A5.5 5.5 0 0112 5.052 5.5 5.5 0 0116.313 3c2.973 0 5.437 2.322 5.437 5.25 0 3.925-2.438 7.111-4.739 9.256a25.175 25.175 0 01-4.244 3.17 15.247 15.247 0 01-.383.219l-.022.012-.007.004-.003.001a.752.752 0 01-.704 0l-.003-.001z" />
                                </svg>
                                <span class="action-label">Pin</span>
                            </button>
                        </div>

                        <!-- Comment -->
                        <div class="action-item">
                            <button onclick="openComment()" class="action-btn">
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor" width="32" height="32" class="icon-shadow">
                                    <path fill-rule="evenodd" d="M4.804 21.644A6.707 6.707 0 006 21.75a6.721 6.721 0 003.583-1.029c.774.182 1.584.279 2.417.279 5.322 0 9.75-3.97 9.75-9 0-5.03-4.428-9-9-9s-9 3.97-9 9c0 2.409 1.025 4.587 2.674 6.192.234.226.277.428.19.727-.243.832-.709 2.05-1.195 3.14-.048.106-.077.218-.088.334a.75.75 0 00.729.82l.044-.001zM8.79 16.94c.154.083.336.103.506.055 3.208-.9 7.63-2.73 7.63-8.24 0-3.328-3.033-5.25-6.926-5.25-4.502 0-7.5 3.421-7.5 6.75 0 2.057 1.009 3.655 2.651 4.544.174.095.305.258.347.453l.352 1.637c.71-.587 1.258-1.288 1.579-2.028a.755.755 0 011.36.077z" clip-rule="evenodd" />
                                </svg>
                                <span class="action-label">Chat</span>
                            </button>
                        </div>

                        <!-- Next -->
                        <div class="action-item">
                             <button onclick="nextSlide()" class="action-btn">
                                <div class="spin-container">
                                     <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="white" width="20" height="20">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 8.25l-7.5 7.5-7.5-7.5" />
                                    </svg>
                                </div>
                                <span class="action-label">Next</span>
                            </button>
                        </div>
                    </div>

                    <!-- Bottom Info Overlay -->
                    <div class="info-overlay">
                        <div class="info-title">
                            <h3>@${data.file_path.split('/').pop()}</h3>
                            <span class="new-badge">NEW</span>
                        </div>
                        <p class="info-desc">${data.file_path}</p>
                        <div class="sound-row">
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor" width="12" height="12">
                                <path fill-rule="evenodd" d="M19.952 1.651a.75.75 0 01.298.599V16.303a3 3 0 01-2.176 2.884l-1.32.377a2.553 2.553 0 11-1.403-4.909l2.311-.66a1.5 1.5 0 00.438-.328V3.162c0-.414.336-.75.75-.75zM3 18.75a.75.75 0 01.75-.75H6a.75.75 0 010 1.5H3.75A.75.75 0 013 18.75zm13.5-1.5a.75.75 0 01.75.75v3.75a3 3 0 01-3 3h-3a3 3 0 01-3-3V18a.75.75 0 01.75-.75h7.5zM8.25 18.75a.75.75 0 01.75-.75h1.5a.75.75 0 01.75.75v3.75a3 3 0 01-3 3h-3a3 3 0 01-3-3V18.75z" clip-rule="evenodd" />
                            </svg>
                            <span>Original Sound - ${data.language} Code</span>
                        </div>
                    </div>
                `;

                feed.appendChild(slide);
                hljs.highlightElement(slide.querySelector('code'));
                observer.observe(slide);

            } catch (e) {
                console.error("Failed to load snippet", e);
            }
        }

        function triggerHeart(element) {
            const heart = document.createElement('div');
            heart.textContent = '❤️';
            heart.className = 'heart-burst';
            element.parentElement.appendChild(heart);
            setTimeout(() => heart.remove(), 1000);
            togglePin();
        }

        const observer = new IntersectionObserver((entries) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    const slide = entry.target;
                    currentReview = reviewsMap[slide.dataset.slideId];
                    if (slide === feed.lastElementChild) loadNextSlide();
                }
            });
        }, { threshold: 0.5 });

        function escapeHtml(text) {
            return text.replace(/&/g, "&amp;").replace(/</g, "&lt;").replace(/>/g, "&gt;").replace(/"/g, "&quot;").replace(/'/g, "&#039;");
        }

        function nextSlide() {
            feed.scrollBy({ top: window.innerHeight, behavior: 'smooth' });
        }

        async function togglePin(btn = null) {
            if (!currentReview) return;
            await saveInteraction({ is_pinned: true });

            // visual feedback
            if (btn) {
                const svg = btn.querySelector('svg');
                svg.classList.add('text-red-500');
                svg.style.color = '#ef4444';
            }
        }

        const commentModal = document.getElementById('comment-modal');
        const commentText = document.getElementById('comment-text');
        let pollInterval = null;

        function openComment() {
            commentModal.classList.remove('hidden');
            renderChat();
            startPolling();
        }

        function closeComment() {
            commentModal.classList.add('hidden');
            stopPolling();
        }

        function renderChat() {
            const chatHistory = document.getElementById('chat-history');
            chatHistory.innerHTML = '';

            // Check nested review
            const review = currentReview && currentReview.review ? currentReview.review : (currentReview ? currentReview : null);

            if (!review || (!review.comment && !review.ai_response)) {
                chatHistory.innerHTML = '<div class="text-center text-gray-500 mt-8">No comments yet. Start a conversation!</div>';
                if (review && review.waiting_for_ai) {
                    appendThinking(chatHistory);
                }
                return;
            }

            // Render User Comment
            if (review.comment) {
                const userMsg = document.createElement('div');
                userMsg.className = 'chat-message user';
                userMsg.innerHTML = `
                    <div class="chat-bubble">${escapeHtml(review.comment)}</div>
                `;
                chatHistory.appendChild(userMsg);
            }

            // Render AI Response or Thinking
            if (review.ai_response) {
                const aiMsg = document.createElement('div');
                aiMsg.className = 'chat-message ai';
                aiMsg.innerHTML = `
                    <div class="chat-sender">🤖 AI Assistant</div>
                    <div class="chat-bubble">${escapeHtml(review.ai_response)}</div>
                `;
                chatHistory.appendChild(aiMsg);
            } else if (review.waiting_for_ai || (currentReview && currentReview.waiting_for_ai)) {
                appendThinking(chatHistory);
            }

            // Scroll to bottom
            chatHistory.scrollTop = chatHistory.scrollHeight;
        }

        function appendThinking(container) {
            const thinkingMsg = document.createElement('div');
            thinkingMsg.className = 'chat-message ai';
            thinkingMsg.innerHTML = `
                <div class="chat-sender">🤖 AI Assistant</div>
                <div class="chat-bubble thinking-dots">
                    <div class="dot"></div><div class="dot"></div><div class="dot"></div>
                </div>
            `;
            container.appendChild(thinkingMsg);
        }

        // Replaces updateAIUI
        function updateAIUI() {
            // Check if chat is open, if so re-render
            if (!commentModal.classList.contains('hidden')) {
                renderChat();
            }
        }

        async function saveComment() {
            const comment = commentText.value.trim();
            if (!comment) return;

            if (currentReview) {
                // Update local state temporarily
                if (!currentReview.review) currentReview.review = {};
                currentReview.review.comment = comment;

                // Clear old AI response if starting new convo (for now 1:1)
                // Or keep it? The backend overwrites ai_response on new input usually? 
                // Actually the backend creates a NEW request but updates the SAME review row.
                // So we should probably clear any old AI response locally to show "Thinking"
                // BUT wait, does the backend append? No `update(['ai_response' => ...])` 
                // So yes, we should clear the displayed AI response locally to show progress.
                currentReview.review.ai_response = null;
                currentReview.waiting_for_ai = true;
            }

            // Clear input immediately for better UX
            commentText.value = '';
            renderChat();

            await saveInteraction({ comment: comment });

            // Re-render incase ID updated (though renderChat uses ref)
            updateAIUI();
            startPolling();
        }

        function startPolling() {
            if (pollInterval) clearInterval(pollInterval);
            // Must have a review ID to poll
            if (!currentReview || !currentReview.review || !currentReview.review.id) return;

            pollInterval = setInterval(async () => {
                // If we already have the response (e.g. from a previous poll or initial load)
                if (currentReview && currentReview.review && currentReview.review.ai_response) {
                    updateAIUI();
                    stopPolling();
                    return;
                }

                try {
                    const url = `{{ route('admin.code-review.fetch') }}?review_id=${currentReview.review.id}`;
                    const res = await fetch(url);
                    const data = await res.json();
                    if (data && data.review && data.review.ai_response) {
                        // Update the review object in our map/current reference
                        currentReview.review = data.review;

                        // Update Map
                        if (currentReview.file_path) {
                            Object.values(reviewsMap).forEach(v => {
                                if (v.review && v.review.id === data.review.id) {
                                    v.review = data.review;
                                }
                            });
                        }
                        updateAIUI();
                        stopPolling();
                    }
                } catch (e) {
                    console.error("Polling error", e);
                }
            }, 3000);
        }

        function stopPolling() {
            if (pollInterval) clearInterval(pollInterval);
            pollInterval = null;
        }

        async function saveInteraction(payload) {
            if (!currentReview) return;

            // Construct body from top-level fields + payload
            const body = {
                file_path: currentReview.file_path,
                start_line: currentReview.start_line,
                end_line: currentReview.end_line,
                code: currentReview.code,
                ...payload,
                _token: "{{ csrf_token() }}"
            };

            try {
                const res = await fetch("{{ route('admin.code-review.store') }}", {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
                    body: JSON.stringify(body)
                });
                const data = await res.json();

                // CRITICAL: Update currentReview with the returned review object (contains ID)
                if (data.success && data.review) {
                    currentReview.review = data.review;
                }
            } catch (e) {
                console.error("Save failed", e);
            }
        }

        // --- Profile Logic ---
        let profileData = { pinned: [], commented: [] };
        let currentTab = 'pinned';

        function openProfile() {
            document.getElementById('profile-modal').classList.remove('hidden');
            loadProfile();
        }

        function closeProfile() {
            document.getElementById('profile-modal').classList.add('hidden');
        }

        async function loadProfile() {
            try {
                const res = await fetch("{{ route('admin.code-review.list') }}");
                profileData = await res.json();
                renderProfileList();
            } catch (e) {
                console.error("Failed to load profile", e);
            }
        }

        function switchTab(tab) {
            currentTab = tab;
            document.querySelectorAll('.tab-btn').forEach(btn => {
                btn.classList.toggle('active', btn.innerText.toLowerCase().includes(tab === 'pinned' ? 'pinned' : 'comments'));
            });
            renderProfileList();
        }

        function renderProfileList() {
            const list = document.getElementById('profile-list');
            const items = profileData[currentTab] || [];

            if (items.length === 0) {
                list.innerHTML = `<div class="text-center text-gray-500 mt-8">No items yet.</div>`;
                return;
            }

            list.innerHTML = items.map(item => `
                <div class="profile-item" onclick="loadReview(${item.id})">
                    <div class="item-icon">
                        ${currentTab === 'pinned' ? '📌' : '💬'}
                    </div>
                    <div class="item-info">
                        <div class="item-path">@${item.file_path.split('/').pop()}</div>
                        <div class="item-lines">${item.file_path} (L${item.start_line})</div>
                        ${item.comment ? `<div class="item-comment">"${item.comment}"</div>` : ''}
                        ${item.ai_response ? `<div class="item-comment" style="color:#60a5fa">🤖 AI Replied</div>` : ''}
                    </div>
                </div>
            `).join('');
        }

        async function loadReview(id) {
            closeProfile();
            try {
                // Fetch specific review
                const res = await fetch(`{{ route('admin.code-review.fetch') }}?review_id=${id}`);
                const data = await res.json();

                // Manually inject slide at top or just append? 
                // Let's create a special "Replay" slide and scroll to it
                // For simplicity, we just inject it normally and scroll to it.

                // Copy-paste for safety to avoid breaking existing flow in this single edit
                const slideId = 'slide-jump-' + id;
                reviewsMap[slideId] = data;

                const slide = document.createElement('div');
                slide.className = "slide";
                slide.dataset.slideId = slideId;

                slide.innerHTML = `
                    <div class="code-card-wrapper" ondblclick="triggerHeart(this)">
                        <div class="code-card" style="border: 1px solid #ef4444;"> <!-- Highlight loaded review -->
                            <div class="code-header">
                                <span>${data.language} <span style="color:#ef4444">(Jumped)</span></span>
                                <span>L${data.start_line} - L${data.end_line}</span>
                            </div>
                            <pre class="code-content"><code class="language-${data.language}">${escapeHtml(data.code)}</code></pre>
                        </div>
                    </div>
                     <!-- Right Action Bar -->
                    <div class="action-bar">
                        <div class="user-avatar" onclick="openProfile()">
                             <img src="https://ui-avatars.com/api/?name=Immune+Dev&background=random">
                             <div class="follow-plus">+</div>
                        </div>
                        <div class="action-item">
                            <button onclick="togglePin(this)" class="action-btn">
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor" width="36" height="36" class="icon-shadow ${data.review?.is_pinned ? 'text-red-500' : ''}" style="${data.review?.is_pinned ? 'color:#ef4444' : ''}">
                                    <path d="M11.645 20.91l-.007-.003-.022-.012a15.247 15.247 0 01-.383-.218 25.18 25.18 0 01-4.244-3.17C4.688 15.36 2.25 12.174 2.25 8.25 2.25 5.322 4.714 3 7.688 3A5.5 5.5 0 0112 5.052 5.5 5.5 0 0116.313 3c2.973 0 5.437 2.322 5.437 5.25 0 3.925-2.438 7.111-4.739 9.256a25.175 25.175 0 01-4.244 3.17 15.247 15.247 0 01-.383.219l-.022.012-.007.004-.003.001a.752.752 0 01-.704 0l-.003-.001z" />
                                </svg>
                                <span class="action-label">Pin</span>
                            </button>
                        </div>
                        <div class="action-item">
                            <button onclick="openComment()" class="action-btn">
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor" width="32" height="32" class="icon-shadow">
                                    <path fill-rule="evenodd" d="M4.804 21.644A6.707 6.707 0 006 21.75a6.721 6.721 0 003.583-1.029c.774.182 1.584.279 2.417.279 5.322 0 9.75-3.97 9.75-9 0-5.03-4.428-9-9-9s-9 3.97-9 9c0 2.409 1.025 4.587 2.674 6.192.234.226.277.428.19.727-.243.832-.709 2.05-1.195 3.14-.048.106-.077.218-.088.334a.75.75 0 00.729.82l.044-.001zM8.79 16.94c.154.083.336.103.506.055 3.208-.9 7.63-2.73 7.63-8.24 0-3.328-3.033-5.25-6.926-5.25-4.502 0-7.5 3.421-7.5 6.75 0 2.057 1.009 3.655 2.651 4.544.174.095.305.258.347.453l.352 1.637c.71-.587 1.258-1.288 1.579-2.028a.755.755 0 011.36.077z" clip-rule="evenodd" />
                                </svg>
                                <span class="action-label">Chat</span>
                            </button>
                        </div>
                         <div class="action-item">
                             <button onclick="nextSlide()" class="action-btn">
                                <div class="spin-container">
                                     <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="white" width="20" height="20">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 8.25l-7.5 7.5-7.5-7.5" />
                                    </svg>
                                </div>
                                <span class="action-label">Next</span>
                            </button>
                        </div>
                    </div>
                     <div class="info-overlay">
                        <div class="info-title">
                            <h3>@${data.file_path.split('/').pop()}</h3>
                            <span class="new-badge">JUMP</span>
                        </div>
                        <p class="info-desc">${data.file_path}</p>
                    </div>
                `;

                feed.appendChild(slide);
                hljs.highlightElement(slide.querySelector('code'));
                observer.observe(slide);

                // Scroll to it
                slide.scrollIntoView({ behavior: 'smooth' });

            } catch (e) {
                alert('Could not load review');
                console.error(e);
            }
        }
    </script>
</x-admin.page>