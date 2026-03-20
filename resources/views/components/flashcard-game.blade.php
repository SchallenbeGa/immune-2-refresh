<?php 
          try {
    $languages = \App\Domains\Publishing\Models\Language::where('active', true)->get();
} catch (\Exception $e) {
    $languages = collect();
}
        ?>

<div class="container flashcard-page">
    <hr>
    <div class="flashcard-header">
        <h2>{{ text('flashcards_of_the_day', 'flashcards of the day') }}</h2>

        <div class="controls">
            <select id="lang-select" class="form-select">
                @foreach($languages as $language)
                    <option value="{{ $language->code }}" {{ $language->code == app()->getLocale() ? 'selected' : '' }}>
                        {{ $language->label }}
                    </option>
                @endforeach
            </select>

            <select id="target-lang-select" class="form-select">
                @foreach($languages as $language)
                    <option value="{{ $language->code }}" {{ $language->code == 'en' ? 'selected' : '' }}>
                        {{ $language->label }}
                    </option>
                @endforeach
            </select>

            <select id="theme-filter" class="form-select">
                <option value="">{{ text('all_themes', 'All Themes') }}</option>
                <option value="food">{{ text('theme_food', 'Food') }}</option>
                <option value="animals">{{ text('theme_animals', 'Animals') }}</option>
                <option value="colors">{{ text('theme_colors', 'Colors') }}</option>
                <option value="travel">{{ text('theme_travel', 'Travel') }}</option>
                <option value="nature">{{ text('theme_nature', 'Nature') }}</option>
                <option value="technology">{{ text('theme_technology', 'Technology') }}</option>
                <option value="body">{{ text('theme_body', 'Body') }}</option>
                <option value="time">{{ text('theme_time', 'Time') }}</option>
                <option value="emotions">{{ text('theme_emotions', 'Emotions') }}</option>
                <option value="professions">{{ text('theme_professions', 'Professions') }}</option>
                <option value="verbs">{{ text('theme_verbs', 'Verbs') }}</option>
                <option value="phrases">{{ text('theme_phrases', 'Phrases') }}</option>
            </select>

            <button id="shuffle-btn" class="btn btn-secondary">
                {{ text('shuffle', 'Shuffle') }}
            </button>

            <button id="download-btn" class="btn btn-secondary">
                {{ text('download', 'Download') }}
            </button>
        </div>
    </div>

    <div class="progress-bar">
        <div class="progress-fill" id="progress-fill"></div>
        <span class="progress-text" id="progress-text">0 / 0</span>
    </div>

    <div class="flashcard-container">
        <div class="flashcard" id="flashcard">
            <div class="flashcard-inner">
                <div class="flashcard-front">
                    <div class="card-content">
                        <p class="word" id="word-front">{{ text('click_to_start', 'Click to start') }}</p>
                        <p class="hint">{{ text('click_flip_hint', 'Click or press Space to flip') }}</p>
                    </div>
                </div>
                <div class="flashcard-back">
                    <div class="card-content">
                        <p class="word" id="word-back">-</p>
                        <div class="themes" id="word-themes"></div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="navigation">
        <button id="prev-btn" class="btn btn-nav" disabled>
            ← {{ text('previous', 'Previous') }}
        </button>
        <button id="next-btn" class="btn btn-nav">
            {{ text('next', 'Next') }} →
        </button>
    </div>

    <div class="keyboard-hints">
        <span>← {{ text('previous', 'Previous') }}</span>
        <span>{{ text('space_to_flip', 'Space to flip') }}</span>
        <span>{{ text('next', 'Next') }} →</span>
    </div>
</div>

<style>
    .flashcard-page {
        max-width: 800px;
        margin: 40px auto;
        padding: 20px;
    }

    .flashcard-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 30px;
        flex-wrap: wrap;
        gap: 20px;
    }

    .flashcard-header h2 {
        margin: 0;
    }

    .controls {
        gap: 12px;
        align-items: center;
    }

    .form-select {
        padding: 8px 16px;
        border-radius: 8px;

        cursor: pointer;
    }

    .progress-bar {
        position: relative;
        height: 8px;
        background: var(--bg-secondary, #e0e0e0);
        border-radius: 4px;
        margin-bottom: 40px;
        overflow: hidden;
    }

    .progress-fill {
        height: 100%;
        background: linear-gradient(90deg, #667eea 0%, #764ba2 100%);
        transition: width 0.3s ease;
        width: 0%;
    }

    .progress-text {
        position: absolute;
        top: -25px;
        right: 0;
        font-size: 14px;
        font-weight: 600;
    }

    .flashcard-container {
        perspective: 1000px;
        margin-bottom: 30px;
    }

    .flashcard {
        width: 100%;
        height: 400px;
        cursor: pointer;
    }

    .flashcard-inner {
        position: relative;
        width: 100%;
        height: 100%;
        transition: transform 0.6s;
        transform-style: preserve-3d;
    }

    .flashcard.flipped .flashcard-inner {
        transform: rotateY(180deg);
    }

    .flashcard-front,
    .flashcard-back {
        position: absolute;
        width: 100%;
        height: 100%;
        backface-visibility: hidden;
        border-radius: 16px;
        box-shadow: 0 10px 40px rgba(0, 0, 0, 0.1);
        display: flex;
        align-items: center;
        justify-content: center;

    }

    .flashcard-back {
        transform: rotateY(180deg);

    }

    .card-content {
        text-align: center;
        padding: 40px;
    }

    .word {
        font-size: 48px;
        font-weight: bold;
        margin: 0 0 20px 0;
    }

    .hint {
        font-size: 14px;
        color: var(--text-secondary, #666);
        margin: 0;
    }

    .themes {
        display: flex;
        gap: 8px;
        justify-content: center;
        flex-wrap: wrap;
        margin-top: 20px;
    }

    .theme-tag {
        padding: 4px 12px;
        background: rgba(255, 255, 255, 0.2);
        border-radius: 12px;
        font-size: 12px;
    }

    .navigation {
        display: flex;
        justify-content: center;
        gap: 20px;
        margin-bottom: 20px;
    }

    .btn-nav {
        padding: 12px 32px;
        font-size: 16px;
        font-weight: 600;
        border: none;
        border-radius: 8px;
        cursor: pointer;

        transition: all 0.2s;
    }

    .btn-nav:hover:not(:disabled) {
        transform: translateY(-2px);
        box-shadow: 0 4px 12px rgba(102, 126, 234, 0.4);
    }

    .btn-nav:disabled {
        opacity: 0.5;
        cursor: not-allowed;
    }

    .keyboard-hints {
        display: flex;
        justify-content: center;
        gap: 30px;
        font-size: 12px;
        color: var(--text-secondary, #666);
    }

    @media (max-width: 768px) {
        .flashcard {
            height: 300px;
        }

        .word {
            font-size: 36px;
        }

        .keyboard-hints {
            display: none;
        }
    }
</style>

<script>
    class FlashcardApp {
        constructor() {
            this.words = [];
            this.currentIndex = 0;
            this.isFlipped = false;
            this.init();
        }

        async init() {
            this.setupEventListeners();
            await this.loadWords();
        }

        setupEventListeners() {
            document.getElementById('flashcard')?.addEventListener('click', () => this.flip());
            document.getElementById('prev-btn')?.addEventListener('click', () => this.previous());
            document.getElementById('next-btn')?.addEventListener('click', () => this.next());
            document.getElementById('shuffle-btn')?.addEventListener('click', () => this.shuffle());
            document.getElementById('shuffle-btn')?.addEventListener('click', () => this.shuffle());
            document.getElementById('theme-filter')?.addEventListener('change', (e) => this.filterByTheme(e.target.value));
            document.getElementById('lang-select')?.addEventListener('change', () => this.reload());
            document.getElementById('target-lang-select')?.addEventListener('change', () => this.reload());
            document.getElementById('download-btn')?.addEventListener('click', () => this.download());

            // Keyboard shortcuts
            document.addEventListener('keydown', (e) => {
                if (e.key === 'ArrowLeft') this.previous();
                if (e.key === 'ArrowRight') this.next();
                if (e.key === ' ') {
                    e.preventDefault();
                    this.flip();
                }
            });
        }

        download() {
            const lang = document.getElementById('lang-select').value;
            const targetLang = document.getElementById('target-lang-select').value;
            const theme = document.getElementById('theme-filter').value;

            const url = `/flashcards/download?lang=${lang}&target_lang=${targetLang}${theme ? `&theme=${theme}` : ''}`;
            window.location.href = url;
        }

        async loadWords(theme = '') {
            try {
                const lang = document.getElementById('lang-select').value;
                const targetLang = document.getElementById('target-lang-select').value;
                const url = `/api/flashcards/words?lang=${lang}&target_lang=${targetLang}${theme ? `&theme=${theme}` : ''}`;
                const response = await fetch(url);
                const data = await response.json();

                this.words = data.words;
                this.currentIndex = 0;
                this.showCard();
                this.updateProgress();
            } catch (error) {
                console.error('Failed to load words:', error);
            }
        }

        showCard() {
            if (this.words.length === 0) {
                document.getElementById('word-front').textContent = 'No words available';
                document.getElementById('word-back').textContent = '-';
                return;
            }

            const word = this.words[this.currentIndex];
            document.getElementById('word-front').textContent = word.word;
            document.getElementById('word-back').textContent = word.translation || word.word;

            // Show themes
            const themesContainer = document.getElementById('word-themes');
            themesContainer.innerHTML = word.themes.map(theme =>
                `<span class="theme-tag">${theme}</span>`
            ).join('');

            // Reset flip state
            if (this.isFlipped) {
                this.flip();
            }

            // Update navigation buttons
            document.getElementById('prev-btn').disabled = this.currentIndex === 0;
            document.getElementById('next-btn').disabled = this.currentIndex === this.words.length - 1;
        }

        flip() {
            const card = document.getElementById('flashcard');
            card.classList.toggle('flipped');
            this.isFlipped = !this.isFlipped;
        }

        next() {
            if (this.currentIndex < this.words.length - 1) {
                this.currentIndex++;
                this.showCard();
                this.updateProgress();
            }
        }

        previous() {
            if (this.currentIndex > 0) {
                this.currentIndex--;
                this.showCard();
                this.updateProgress();
            }
        }

        shuffle() {
            this.words = this.words.sort(() => Math.random() - 0.5);
            this.currentIndex = 0;
            this.showCard();
            this.updateProgress();
        }

        filterByTheme(theme) {
            this.loadWords(theme);
        }

        reload() {
            const theme = document.getElementById('theme-filter').value;
            this.loadWords(theme);
        }

        updateProgress() {
            const progress = this.words.length > 0 ? ((this.currentIndex + 1) / this.words.length) * 100 : 0;
            document.getElementById('progress-fill').style.width = `${progress}%`;
            document.getElementById('progress-text').textContent =
                `${this.currentIndex + 1} / ${this.words.length}`;
        }
    }

    // Initialize app
    document.addEventListener('DOMContentLoaded', () => {
        new FlashcardApp();
    });
</script>