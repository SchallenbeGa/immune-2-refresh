<?php 
          try {
    $languages = \App\Domains\Publishing\Models\Language::where('active', true)->get();
} catch (\Exception $e) {
    $languages = collect();
}
        ?>

<div id="word-match-game" class="word-match-container" style="display: none;">
    <hr>
    <div class="match-game-header">
        <h2>{{ text('word_match_challenge', 'word match challenge') }}</h2>

        <div class="match-controls">
            <select id="match-lang-select" class="form-select">
                @foreach($languages as $language)
                    <option value="{{ $language->code }}" {{ $language->code == app()->getLocale() ? 'selected' : '' }}>
                        {{ $language->label }}
                    </option>
                @endforeach
            </select>

            <select id="match-target-lang-select" class="form-select">
                @foreach($languages as $language)
                    <option value="{{ $language->code }}" {{ $language->code == 'en' ? 'selected' : '' }}>
                        {{ $language->label }}
                    </option>
                @endforeach
            </select>
        </div>

        <div class="match-stats">
            <span class="stat">
                <strong>{{ text('score', 'Score') }}:</strong> <span id="match-score">0</span>
            </span>
            <span class="stat">
                <strong>{{ text('matches', 'Matches') }}:</strong> <span id="match-count">0</span>
            </span>
            <span class="stat">
                <strong>{{ text('streak', 'Streak') }}:</strong> <span id="match-streak">0</span>
            </span>
        </div>
    </div>

    <div class="match-game-board">
        <div class="match-column" id="left-column">
            <!-- Source language words -->
        </div>
        <div class="match-column" id="right-column">
            <!-- Target language words -->
        </div>
    </div>

    <div id="match-message" class="match-message"></div>
</div>