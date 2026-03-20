@extends('layouts.app')

@section('content')
    <div class="container writing-game-page">
        <div class="game-header">
            <h2>{{ text('writing_game', 'Writing Game') }}</h2>

            <div class="controls">
                <select id="lang-select" class="form-select">
                    @foreach($languages as $language)
                        <option value="{{ $language->code }}" {{ $language->code == app()->getLocale() ? 'selected' : '' }}>
                            {{ $language->label }}
                        </option>
                    @endforeach
                </select>

                <span class="arrow">➡️</span>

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
            </div>

            <div class="score-board">
                Score: <span id="score-display">0</span>
            </div>
        </div>

        <div class="game-container">
            <div class="card-display">
                <div class="word-to-translate" id="source-word">Loading...</div>
                <button id="tts-btn" class="btn btn-sm btn-light mb-2" title="Listen">🔊</button>
                <div class="themes" id="word-themes"></div>
                <div id="hint-display" class="hint-text"></div>
            </div>

            <div class="input-area">
                <input type="text" id="user-input" class="form-control" placeholder="Type translation..."
                    autocomplete="off">
                <button id="hint-btn" class="btn btn-warning">💡</button>
                <button id="check-btn" class="btn btn-primary">Check</button>
                <button id="show-answer-btn" class="btn btn-danger">Show Answer</button>
                <button id="next-btn" class="btn btn-secondary" style="display: none;">Next</button>
            </div>

            <div id="feedback-area" class="feedback"></div>
            <button id="solution-tts-btn" class="btn btn-sm btn-light mt-2" style="display: none;"
                title="Listen to Solution">🔊</button>
        </div>
    </div>

    <style>
        .writing-game-page {
            max-width: 800px;
            margin: 40px auto;
            padding: 20px;
        }

        .game-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 40px;
            flex-wrap: wrap;
            gap: 20px;
        }

        .controls {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .arrow {
            font-size: 20px;
        }

        .game-container {
            background: var(--color-bg);
            padding: 40px;
            border-radius: 16px;
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.1);
            text-align: center;
        }

        .word-to-translate {
            font-size: 48px;
            font-weight: bold;
            margin-bottom: 10px;
            color: #333;
        }

        .themes {
            margin-bottom: 40px;
        }

        .theme-tag {
            background: #eee;
            padding: 4px 12px;
            border-radius: 12px;
            font-size: 12px;
            margin: 0 4px;
            color: #666;
        }

        .hint-text {
            font-size: 24px;
            letter-spacing: 5px;
            margin-bottom: 20px;
            color: #888;
            font-family: monospace;
            min-height: 30px;
        }

        .input-area {
            gap: 10px;
            max-width: 500px;
            margin: 0 auto;
            justify-content: center;
        }

        .input-area input {
            padding: 12px 20px;
            font-size: 18px;
            border-radius: 8px;
            border: 2px solid #ddd;
        }

        .input-area button {
            padding: 12px 30px;
            font-size: 18px;
            border-radius: 8px;
            cursor: pointer;
        }

        .feedback {
            margin-top: 20px;
            font-size: 18px;
            font-weight: bold;
            height: 30px;
        }

        .feedback.correct {
            color: #28a745;
        }

        .feedback.wrong {
            color: #dc3545;
        }

        .score-board {
            font-size: 20px;
            font-weight: bold;
            background: var(--color-bg);
            padding: 10px 20px;
            border-radius: 8px;
        }
    </style>

    <script>
        class WritingGame {
            constructor() {
                this.words = [];
                this.currentIndex = 0;
                this.score = 0;
                this.currentWord = null;
                this.hintLevel = 0;
                this.attempts = 0;
                this.init();
            }

            async init() {
                this.setupEventListeners();
                await this.loadWords();
            }

            setupEventListeners() {
                document.getElementById('check-btn').addEventListener('click', () => this.checkAnswer());
                document.getElementById('next-btn').addEventListener('click', () => this.nextWord());
                document.getElementById('hint-btn').addEventListener('click', () => this.showHint());
                document.getElementById('tts-btn').addEventListener('click', () => this.playAudio());
                document.getElementById('show-answer-btn').addEventListener('click', () => this.revealAnswer());
                document.getElementById('lang-select').addEventListener('change', () => this.reload());
                document.getElementById('target-lang-select').addEventListener('change', () => this.reload());
                document.getElementById('theme-filter').addEventListener('change', (e) => this.filterByTheme(e.target.value));

                // Global keyboard shortcuts
                document.addEventListener('keydown', (e) => {
                    if (e.key === 'Enter') {
                        e.preventDefault();
                        if (document.getElementById('next-btn').style.display !== 'none') {
                            this.nextWord();
                        } else {
                            this.checkAnswer();
                        }
                    }
                });
            }

            async loadWords(theme = '') {
                try {
                    const lang = document.getElementById('lang-select').value;
                    const targetLang = document.getElementById('target-lang-select').value;
                    const url = `/api/flashcards/words?lang=${lang}&target_lang=${targetLang}${theme ? `&theme=${theme}` : ''}`;

                    document.getElementById('source-word').textContent = 'Loading...';

                    const response = await fetch(url);
                    const data = await response.json();

                    this.words = data.words;
                    this.currentIndex = 0;
                    this.score = 0;
                    this.updateScore();
                    this.showWord();
                } catch (error) {
                    console.error('Failed to load words:', error);
                    document.getElementById('source-word').textContent = 'Error loading words';
                }
            }

            showWord() {
                if (this.words.length === 0) {
                    document.getElementById('source-word').textContent = 'No words available';
                    return;
                }

                this.currentWord = this.words[this.currentIndex];
                this.attempts = 0; // Reset attempts
                document.getElementById('source-word').textContent = this.currentWord.word;

                // Themes
                const themesContainer = document.getElementById('word-themes');
                themesContainer.innerHTML = `<span class="theme-tag">${this.currentWord.theme}</span>`;

                // Reset UI
                this.hintLevel = 0;
                document.getElementById('hint-display').textContent = '';
                document.getElementById('user-input').value = '';
                document.getElementById('user-input').disabled = false;
                document.getElementById('user-input').focus();
                document.getElementById('feedback-area').textContent = '';
                document.getElementById('feedback-area').className = 'feedback';
                document.getElementById('check-btn').style.display = 'inline-block';
                document.getElementById('next-btn').style.display = 'none';
                document.getElementById('show-answer-btn').style.display = 'inline-block';
                document.getElementById('hint-btn').disabled = false;

                // TTS Reset
                document.getElementById('tts-btn').disabled = false;
                document.getElementById('tts-btn').innerHTML = '🔊';

                // Hide Solution TTS
                const solBtn = document.getElementById('solution-tts-btn');
                if (solBtn) solBtn.style.display = 'none';
            }

            checkAnswer() {
                const input = document.getElementById('user-input').value.trim().toUpperCase();
                if (!input) return;

                const correct = this.currentWord.translation.toUpperCase();
                const feedback = document.getElementById('feedback-area');

                if (input === correct) {
                    feedback.textContent = `Correct! ${this.currentWord.word} = ${this.currentWord.translation}`;
                    feedback.className = 'feedback correct';
                    this.score++;
                    this.updateScore();
                    this.showSolutionTTS();
                    this.endTurn();
                } else {
                    this.attempts++;
                    if (this.attempts >= 2) {
                        this.revealAnswer();
                    } else {
                        feedback.textContent = `Incorrect. Try again!`;
                        feedback.className = 'feedback wrong';
                        feedback.classList.add('shake');
                        setTimeout(() => feedback.classList.remove('shake'), 500);
                    }
                }
            }

            revealAnswer() {
                const feedback = document.getElementById('feedback-area');
                feedback.innerHTML = `Incorrect. Correct: <strong id="correct-answer">${this.currentWord.translation}</strong>`;
                feedback.className = 'feedback wrong';
                this.showSolutionTTS();
                this.endTurn();
                document.getElementById('show-answer-btn').style.display = 'none';
            }

            showSolutionTTS() {
                const solBtn = document.getElementById('solution-tts-btn');
                if (solBtn) {
                    solBtn.style.display = 'inline-block';
                    solBtn.onclick = () => {
                        const targetLang = document.getElementById('target-lang-select').value;
                        this.playAudio(this.currentWord.translation, targetLang, 'solution-tts-btn');
                    };
                }
            }

            async playAudio(text = null, lang = null, btnId = 'tts-btn') {
                if (!text) {
                    if (!this.currentWord) return;
                    text = this.currentWord.word;
                    lang = document.getElementById('lang-select').value;
                }

                const cacheKey = `tts_${lang}_${text}`;

                // Check cache
                const cachedUrl = localStorage.getItem(cacheKey);
                if (cachedUrl) {
                    new Audio(cachedUrl).play();
                    return;
                }

                // Generate
                const btn = document.getElementById(btnId);
                const originalHtml = btn.innerHTML;
                btn.disabled = true;
                btn.innerHTML = '⏳';

                try {
                    const response = await fetch('/writing-game/tts', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
                        },
                        body: JSON.stringify({ text, lang })
                    });

                    const data = await response.json();
                    if (data.requestId) {
                        this.pollTTS(data.requestId, cacheKey, btnId, originalHtml);
                    } else {
                        throw new Error(data.error || 'Failed to start TTS');
                    }
                } catch (error) {
                    console.error('TTS Error:', error);
                    btn.innerHTML = '❌';
                    btn.disabled = false;
                    setTimeout(() => btn.innerHTML = originalHtml, 2000);
                }
            }

            async pollTTS(requestId, cacheKey, btnId, originalHtml) {
                const btn = document.getElementById(btnId);
                const interval = setInterval(async () => {
                    try {
                        const response = await fetch(`/writing-game/tts/status/${requestId}`);
                        const data = await response.json();

                        if (data.status === 'completed' && data.url) {
                            clearInterval(interval);
                            localStorage.setItem(cacheKey, data.url);
                            new Audio(data.url).play();
                            btn.innerHTML = originalHtml;
                            btn.disabled = false;
                        } else if (data.status === 'failed') {
                            clearInterval(interval);
                            btn.innerHTML = '❌';
                            btn.disabled = false;
                        }
                    } catch (e) {
                        clearInterval(interval);
                        btn.innerHTML = '❌';
                        btn.disabled = false;
                    }
                }, 2000);
            }

            showHint() {
                if (!this.currentWord) return;

                const answer = this.currentWord.translation;
                this.hintLevel++;

                let hintText = '';

                if (this.hintLevel === 1) {
                    hintText = answer.split('').map(char => char === ' ' ? ' ' : '_').join(' ');
                } else if (this.hintLevel === 2) {
                    hintText = answer.split('').map((char, index) => {
                        if (char === ' ') return ' ';
                        if (index === 0) return char;
                        return '_';
                    }).join(' ');
                } else {
                    hintText = answer.split('').map((char, index) => {
                        if (char === ' ') return ' ';
                        if (index === 0 || index === answer.length - 1) return char;
                        return '_';
                    }).join(' ');
                    document.getElementById('hint-btn').disabled = true;
                }

                document.getElementById('hint-display').textContent = hintText;
            }

            endTurn() {
                document.getElementById('user-input').disabled = true;
                document.getElementById('check-btn').style.display = 'none';
                document.getElementById('next-btn').style.display = 'inline-block';
                document.getElementById('next-btn').focus();
            }

            nextWord() {
                if (this.currentIndex < this.words.length - 1) {
                    this.currentIndex++;
                    this.showWord();
                } else {
                    alert(`Game Over! Final Score: ${this.score}`);
                    this.loadWords(document.getElementById('theme-filter').value);
                }
            }

            updateScore() {
                document.getElementById('score-display').textContent = this.score;
            }

            filterByTheme(theme) {
                this.loadWords(theme);
            }

            reload() {
                const theme = document.getElementById('theme-filter').value;
                this.loadWords(theme);
            }
        }

        document.addEventListener('DOMContentLoaded', () => {
            new WritingGame();
        });
    </script>
@endsection