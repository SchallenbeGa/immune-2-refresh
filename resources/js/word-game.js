export class WordGame {
    constructor(translations = {}) {
        this.currentLevel = null;
        this.selectedCells = [];
        this.foundWords = new Set();
        this.totalXP = 0;
        this.translations = translations;
        this.init();
    }

    init() {
        this.setupEventListeners();
    }

    setupEventListeners() {
        document.getElementById('clear-word')?.addEventListener('click', () => this.clearSelection());
        document.getElementById('submit-word')?.addEventListener('click', () => this.submitWord());
        document.getElementById('new-level')?.addEventListener('click', () => this.loadLevel());
    }

    async open() {
        document.getElementById('word-game').style.display = 'block';
        await this.loadLevel();
    }

    close() {
        document.getElementById('word-game').style.display = 'none';
    }

    async loadLevel() {
        try {
            const response = await fetch('/game/level');
            const data = await response.json();

            this.currentLevel = data.level;

            // Parse letters if it's a string (double-encoded JSON)
            if (typeof this.currentLevel.letters === 'string') {
                this.currentLevel.letters = JSON.parse(this.currentLevel.letters);
            }

            this.totalXP = data.progress.xp;
            this.foundWords.clear();

            this.renderGrid();
            this.updateStats();
            this.clearSelection();

            document.getElementById('found-words-list').innerHTML = '';
        } catch (error) {
            console.error('Load level error:', error);
            this.showMessage('Failed to load level', 'error');
        }
    }

    renderGrid() {
        const grid = document.getElementById('game-grid');
        grid.innerHTML = '';

        this.currentLevel.letters.forEach((letter, index) => {
            const cell = document.createElement('div');
            cell.className = 'grid-cell';
            cell.textContent = letter;
            cell.dataset.index = index;

            cell.addEventListener('click', () => this.selectCell(index));

            grid.appendChild(cell);
        });
    }

    selectCell(index) {
        const cells = document.querySelectorAll('.grid-cell');
        const cell = cells[index];

        // If already selected, deselect from that point
        const existingIndex = this.selectedCells.indexOf(index);
        if (existingIndex !== -1) {
            this.selectedCells = this.selectedCells.slice(0, existingIndex);
            this.updateSelection();
            return;
        }

        // Check if adjacent to last selected cell
        if (this.selectedCells.length > 0) {
            const lastIndex = this.selectedCells[this.selectedCells.length - 1];
            if (!this.isAdjacent(lastIndex, index)) {
                this.showMessage('Select adjacent letters only', 'error');
                return;
            }
        }

        this.selectedCells.push(index);
        this.updateSelection();
    }

    isAdjacent(index1, index2) {
        const gridSize = 4;
        const row1 = Math.floor(index1 / gridSize);
        const col1 = index1 % gridSize;
        const row2 = Math.floor(index2 / gridSize);
        const col2 = index2 % gridSize;

        const rowDiff = Math.abs(row1 - row2);
        const colDiff = Math.abs(col1 - col2);

        return rowDiff <= 1 && colDiff <= 1 && (rowDiff + colDiff > 0);
    }

    updateSelection() {
        const cells = document.querySelectorAll('.grid-cell');
        cells.forEach((cell, index) => {
            cell.classList.remove('selected');
            if (this.selectedCells.includes(index)) {
                cell.classList.add('selected');
            }
        });

        const word = this.selectedCells.map(i => this.currentLevel.letters[i]).join('');
        document.getElementById('selected-word').textContent = word;
    }

    clearSelection() {
        this.selectedCells = [];
        this.updateSelection();
    }

    async submitWord() {
        if (this.selectedCells.length < 3) {
            this.showMessage('Word must be at least 3 letters', 'error');
            return;
        }

        const word = this.selectedCells.map(i => this.currentLevel.letters[i]).join('');

        if (this.foundWords.has(word)) {
            this.showMessage('Already found this word!', 'error');
            this.clearSelection();
            return;
        }

        try {
            const response = await fetch('/game/validate', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                },
                body: JSON.stringify({
                    word: word,
                    level_id: this.currentLevel.id,
                    path: this.selectedCells,
                }),
            });

            const data = await response.json();

            if (data.valid) {
                this.foundWords.add(word);
                this.totalXP = data.total_xp;
                this.addFoundWord(word, data.xp);
                this.updateStats();
                this.showMessage(data.message, 'success');
                this.clearSelection();
            } else {
                this.showMessage(data.message, 'error');
            }
        } catch (error) {
            this.showMessage('Error validating word', 'error');
        }
    }

    addFoundWord(word, xp) {
        const container = document.getElementById('found-words-list');
        const wordEl = document.createElement('span');
        wordEl.className = 'found-word';
        wordEl.textContent = `${word} (+${xp} XP)`;
        container.appendChild(wordEl);
    }

    updateStats() {
        document.getElementById('game-xp').textContent = this.totalXP;
        document.getElementById('words-found').textContent = this.foundWords.size;
        document.getElementById('total-words').textContent = this.currentLevel?.total_words || 0;

        const theme = this.currentLevel?.theme || '-';
        // Use injected translations
        const translatedTheme = this.translations[theme] || theme;
        document.getElementById('game-theme').textContent = translatedTheme;
    }

    showMessage(text, type = 'success') {
        const msg = document.getElementById('game-message');
        msg.textContent = text;
        msg.className = `game-message ${type} show`;

        setTimeout(() => {
            msg.classList.remove('show');
        }, 3000);
    }
}
