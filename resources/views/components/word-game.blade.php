{{-- Word Game Component --}}
<div id="word-game" class="word-game-container" style="display: none;">
    <div class="game-header">
        <h3></h3>
        <div class="game-stats">
            <span class="stat">
                <strong>{{ text('xp', 'XP') }}:</strong> <span id="game-xp">0</span>
            </span>
            <span class="stat">
                <strong>{{ text('words', 'Words') }}:</strong> <span id="words-found">0</span>/<span
                    id="total-words">0</span>
            </span>
            <span class="stat">
                <strong>{{ text('theme', 'Theme') }}:</strong> <span id="game-theme">-</span>
            </span>
        </div>
    </div>

    <div class="game-board">
        <div id="game-grid" class="grid"></div>
    </div>

    <div class="game-controls">
        <div class="current-word">
            <span id="selected-word"></span>
            <button id="clear-word" class="btn btn-sm">{{ text('clear', 'Clear') }}</button>
        </div>
        <button id="submit-word" class="btn btn-primary">{{ text('submit_word', 'Submit Word') }}</button>
        <button id="new-level" class="btn btn-secondary">{{ text('new_level', 'New Level') }}</button>
    </div>

    <div class="found-words">
        <h4>{{ text('found_words', 'Found Words') }}:</h4>
        <div id="found-words-list"></div>
    </div>

    <div id="game-message" class="game-message"></div>
</div>