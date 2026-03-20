<style>
    .word-match-container {
        max-width: 800px;
    }

    .match-game-header {
        margin-bottom: 30px;
    }

    .match-game-header h2 {
        margin: 0 0 15px 0;
    }

    .match-controls {
        display: flex;
        gap: 12px;
        margin-bottom: 15px;
        flex-wrap: wrap;
    }

    .match-controls .form-select {
        padding: 8px 16px;
        border-radius: 8px;
        cursor: pointer;
    }

    .match-stats {
        display: flex;
        gap: 20px;
        flex-wrap: wrap;
    }

    .match-stats .stat {
        font-size: 14px;
    }

    .match-game-board {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 20px;
        margin-bottom: 20px;
    }

    .match-column {
        display: flex;
        flex-direction: column;
        gap: 10px;
    }

    .match-word-btn {
        background: var(--color-bg2-chat);
        border: 2px solid transparent;
        border-radius: 8px;
        font-size: 18px;
        font-weight: 600;
        cursor: pointer;
        transition: all 0.2s;
        text-align: center;
    }

    .match-word-btn:hover {
        transform: translateY(-2px);
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
    }

    .match-word-btn.selected {
        border-color: #667eea;
        transform: scale(1.05);
    }

    .match-word-btn.matched {
        opacity: 0;
        transform: scale(0);
        pointer-events: none;
    }

    .match-message {
        text-align: center;
        padding: 10px;
        border-radius: 8px;
        font-weight: 600;
        opacity: 0;
        transition: opacity 0.3s;
    }

    .match-message.show {
        opacity: 1;
    }

    .match-message.success {
        background: #d4edda;
        color: #155724;
    }

    .match-message.error {
        background: #f8d7da;
        color: #721c24;
    }

    @media (max-width: 768px) {
        .word-match-container {
            padding: 10px;
        }

        .match-game-board {
            gap: 10px;
            /* Keep two columns on mobile */
            grid-template-columns: 1fr 1fr;
        }

        .match-word-btn {
            font-size: 14px;
            padding: 10px 8px;
        }

        .match-controls .form-select {
            font-size: 14px;
            padding: 6px 12px;
        }

        .match-stats {
            font-size: 12px;
        }
    }
</style>

<script>
    // Initialize WordMatchGame (class is now global from app.js)
    var wordMatchGame;
    function initWordMatchGame() {
        if (typeof WordMatchGame !== 'undefined') {
            wordMatchGame = new WordMatchGame();
        } else {
            console.warn('WordMatchGame class not found - waiting for load');
        }
    }
    document.addEventListener('DOMContentLoaded', initWordMatchGame);
    document.addEventListener('htmx:afterSwap', initWordMatchGame);

    function openWordMatchGame() {
        if (typeof wordMatchGame !== 'undefined' && wordMatchGame) {
            const gameEl = document.getElementById('word-match-game');
            const wordGameEl = document.getElementById('word-game');

            if (gameEl.style.display === 'none') {
                if (wordGameEl) wordGameEl.style.display = 'none';
                wordMatchGame.open();
            } else {
                wordMatchGame.close();
            }
        }
    }
</script>

<style>
    .grid {
        display: grid;
        grid-template-columns: repeat(4, 1fr);
        gap: 8px;
        max-width: 400px;
        margin: 0 auto;
    }

    .grid-cell {
        aspect-ratio: 1;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 24px;
        font-weight: bold;
        border-radius: 12px;
        cursor: pointer;
        transition: all 0.2s;
        user-select: none;
    }

    .grid-cell:hover {
        transform: scale(1.05);
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.2);
    }

    .grid-cell.selected {

        transform: scale(1.1);
    }

    .grid-cell.used {
        opacity: 0.5;
        cursor: not-allowed;
    }

    .game-controls {
        display: flex;
        flex-direction: column;
        gap: 12px;
        margin: 20px 0;
    }
</style>

<script>
    // Initialize WordGame (class is global from app.js)
    var wordGame;
    function initWordGame() {
        if (typeof WordGame !== 'undefined') {
            const translations = {
                'food': '{{ text("theme_food", "Food") }}',
                'animals': '{{ text("theme_animals", "Animals") }}',
                'colors': '{{ text("theme_colors", "Colors") }}',
                'travel': '{{ text("theme_travel", "Travel") }}',
                'nature': '{{ text("theme_nature", "Nature") }}',
                'technology': '{{ text("theme_technology", "Technology") }}',
                'body': '{{ text("theme_body", "Body") }}',
                'time': '{{ text("theme_time", "Time") }}'
            };
            wordGame = new WordGame(translations);
        }
    }
    document.addEventListener('DOMContentLoaded', initWordGame);
    document.addEventListener('htmx:afterSwap', initWordGame);

    function openWordGame() {
        if (typeof wordGame !== 'undefined' && wordGame) {
            const gameEl = document.getElementById('word-game');
            const matchGameEl = document.getElementById('word-match-game');

            if (gameEl.style.display === 'none') {
                if (matchGameEl) matchGameEl.style.display = 'none';
                wordGame.open();
            } else {
                wordGame.close();
            }
        }
    }
</script>