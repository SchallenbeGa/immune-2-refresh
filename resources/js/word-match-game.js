export class WordMatchGame {
    constructor() {
        this.words = [];
        this.leftWords = [];
        this.rightWords = [];
        this.selectedLeft = null;
        this.selectedRight = null;
        this.score = 0;
        this.matches = 0;
        this.streak = 0;
        this.init();
    }

    init() {
        this.setupEventListeners();
    }

    setupEventListeners() {
        document.getElementById('match-lang-select')?.addEventListener('change', () => this.reload());
        document.getElementById('match-target-lang-select')?.addEventListener('change', () => this.reload());
    }

    async open() {
        document.getElementById('word-match-game').style.display = 'block';
        await this.loadWords();
    }

    close() {
        document.getElementById('word-match-game').style.display = 'none';
    }

    async loadWords() {
        try {
            const lang = document.getElementById('match-lang-select').value;
            const targetLang = document.getElementById('match-target-lang-select').value;
            const url = `/api/flashcards/words?lang=${lang}&target_lang=${targetLang}`;
            const response = await fetch(url);
            const data = await response.json();

            this.words = data.words;
            this.renderWords();
        } catch (error) {
            console.error('Failed to load words:', error);
            this.showMessage('Failed to load words', 'error');
        }
    }

    renderWords() {
        if (this.words.length < 5) {
            this.showMessage('Not enough words available', 'error');
            return;
        }

        // Get 5 random words
        const shuffled = [...this.words].sort(() => Math.random() - 0.5);
        this.leftWords = shuffled.slice(0, 5);
        this.rightWords = [...this.leftWords].sort(() => Math.random() - 0.5);

        const leftColumn = document.getElementById('left-column');
        const rightColumn = document.getElementById('right-column');

        leftColumn.innerHTML = '';
        rightColumn.innerHTML = '';

        this.leftWords.forEach((word, index) => {
            const btn = this.createWordButton(word.word, 'left', index);
            leftColumn.appendChild(btn);
        });

        this.rightWords.forEach((word, index) => {
            const btn = this.createWordButton(word.translation, 'right', index);
            rightColumn.appendChild(btn);
        });
    }

    createWordButton(text, side, index) {
        const btn = document.createElement('button');
        btn.className = 'match-word-btn';
        btn.textContent = text;
        btn.dataset.side = side;
        btn.dataset.index = index;
        btn.dataset.word = text;

        btn.addEventListener('click', () => this.selectWord(side, index, btn));

        return btn;
    }

    selectWord(side, index, btn) {
        if (side === 'left') {
            // Deselect previous left selection
            if (this.selectedLeft) {
                this.selectedLeft.classList.remove('selected');
            }
            this.selectedLeft = btn;
            btn.classList.add('selected');
        } else {
            // Deselect previous right selection
            if (this.selectedRight) {
                this.selectedRight.classList.remove('selected');
            }
            this.selectedRight = btn;
            btn.classList.add('selected');
        }

        // Check if both words are selected
        if (this.selectedLeft && this.selectedRight) {
            this.checkMatch();
        }
    }

    checkMatch() {
        const leftIndex = parseInt(this.selectedLeft.dataset.index);
        const rightIndex = parseInt(this.selectedRight.dataset.index);

        const leftWord = this.leftWords[leftIndex];
        const rightWord = this.rightWords[rightIndex];

        // Check if they're the same word (by ID)
        if (leftWord.id === rightWord.id) {
            // Correct match!
            this.handleCorrectMatch();
        } else {
            // Wrong match
            this.handleWrongMatch();
        }
    }

    handleCorrectMatch() {
        this.selectedLeft.classList.add('matched');
        this.selectedRight.classList.add('matched');

        this.matches++;
        this.streak++;
        this.score += 10 * this.streak;

        this.updateStats();
        this.showMessage(`Perfect! +${10 * this.streak} points`, 'success');

        // Remove matched words and add new ones
        setTimeout(() => {
            this.replaceMatchedWords();
        }, 500);

        this.selectedLeft = null;
        this.selectedRight = null;
    }

    handleWrongMatch() {
        this.streak = 0;
        this.updateStats();
        this.showMessage('Not a match! Try again', 'error');

        // Deselect both
        this.selectedLeft.classList.remove('selected');
        this.selectedRight.classList.remove('selected');
        this.selectedLeft = null;
        this.selectedRight = null;
    }

    replaceMatchedWords() {
        if (this.words.length < 5) {
            this.loadWords();
            return;
        }

        // Get new random words
        const available = this.words.filter(w =>
            !this.leftWords.some(lw => lw.id === w.id)
        );

        if (available.length === 0) {
            // Reload all words
            this.loadWords();
            return;
        }

        const newWord = available[Math.floor(Math.random() * available.length)];

        // Find and replace the matched buttons
        const leftColumn = document.getElementById('left-column');
        const rightColumn = document.getElementById('right-column');

        const matchedLeft = leftColumn.querySelector('.matched');
        const matchedRight = rightColumn.querySelector('.matched');

        if (matchedLeft && matchedRight) {
            const leftIndex = parseInt(matchedLeft.dataset.index);
            const rightIndex = parseInt(matchedRight.dataset.index);

            // Update arrays
            this.leftWords[leftIndex] = newWord;
            this.rightWords[rightIndex] = newWord;

            // Create new buttons
            const newLeftBtn = this.createWordButton(newWord.word, 'left', leftIndex);
            const newRightBtn = this.createWordButton(newWord.translation, 'right', rightIndex);

            // Replace in DOM
            matchedLeft.replaceWith(newLeftBtn);
            matchedRight.replaceWith(newRightBtn);
        }
    }

    updateStats() {
        document.getElementById('match-score').textContent = this.score;
        document.getElementById('match-count').textContent = this.matches;
        document.getElementById('match-streak').textContent = this.streak;
    }

    showMessage(text, type = 'success') {
        const msg = document.getElementById('match-message');
        msg.textContent = text;
        msg.className = `match-message ${type} show`;

        setTimeout(() => {
            msg.classList.remove('show');
        }, 2000);
    }

    reload() {
        this.score = 0;
        this.matches = 0;
        this.streak = 0;
        this.updateStats();
        this.loadWords();
    }
}
