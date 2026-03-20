/**
 * StyleBlock - CSS Injection Block for the Visual Editor
 * 
 * Allows authors to add scoped CSS styles to their articles.
 * In edit mode: Shows a code editor interface
 * In view mode: Injects styles into the document
 */
export class StyleBlock {
    static get type() { return 'style'; }
    static get label() { return 'Style Block'; }
    static get icon() {
        return '<path d="M12 2.69l5.66 5.66a8 8 0 1 1-11.31 0z"/>';
    }

    constructor(containerElement, props = {}) {
        this.container = containerElement;
        this.props = props;
        this.readOnly = props.readOnly === true;
        this.content = props.content || '';
        this.scoped = props.scoped !== false; // Default to scoped
    }

    mount() {
        // Create wrapper
        this.wrapper = document.createElement('div');
        this.wrapper.className = 'immune-style-block-editor';

        if (this.readOnly) {
            // Read-only mode: Just inject the styles
            this.injectStyles();
            return;
        }

        // Edit mode: Show code editor interface
        this.renderEditor();
        this.container.innerHTML = '';
        this.container.appendChild(this.wrapper);
    }

    renderEditor() {
        // Header
        const header = document.createElement('div');
        header.className = 'immune-style-header';
        header.innerHTML = `
            <div class="immune-style-title">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M12 2.69l5.66 5.66a8 8 0 1 1-11.31 0z"/>
                </svg>
                <span>Style Block</span>
            </div>
            <div class="immune-style-actions">
                <label class="immune-style-toggle">
                    <input type="checkbox" ${this.scoped ? 'checked' : ''}>
                    <span>Scoped</span>
                </label>
            </div>
        `;
        this.wrapper.appendChild(header);

        // Scoped toggle handler
        const scopedCheckbox = header.querySelector('input[type="checkbox"]');
        scopedCheckbox.addEventListener('change', (e) => {
            this.scoped = e.target.checked;
            this.sync();
        });

        // Code editor area
        const editorContainer = document.createElement('div');
        editorContainer.className = 'immune-style-editor-container';

        // Line numbers
        this.lineNumbers = document.createElement('div');
        this.lineNumbers.className = 'immune-style-line-numbers';

        // Textarea for editing
        this.textarea = document.createElement('textarea');
        this.textarea.className = 'immune-style-textarea';
        this.textarea.value = this.content;
        this.textarea.placeholder = '/* Enter your CSS styles here */\n\n.my-class {\n  color: #ff6b35;\n}';
        this.textarea.spellcheck = false;

        // Update line numbers on input
        this.textarea.addEventListener('input', (e) => {
            this.content = e.target.value;
            this.updateLineNumbers();
            this.debouncedSync();
        });

        this.textarea.addEventListener('scroll', () => {
            this.lineNumbers.scrollTop = this.textarea.scrollTop;
        });

        // Tab support
        this.textarea.addEventListener('keydown', (e) => {
            if (e.key === 'Tab') {
                e.preventDefault();
                const start = this.textarea.selectionStart;
                const end = this.textarea.selectionEnd;
                this.textarea.value = this.textarea.value.substring(0, start) + '  ' + this.textarea.value.substring(end);
                this.textarea.selectionStart = this.textarea.selectionEnd = start + 2;
                this.content = this.textarea.value;
                this.debouncedSync();
            }
        });

        editorContainer.appendChild(this.lineNumbers);
        editorContainer.appendChild(this.textarea);
        this.wrapper.appendChild(editorContainer);

        // Initial line numbers
        this.updateLineNumbers();

        // Info footer
        const footer = document.createElement('div');
        footer.className = 'immune-style-footer';
        footer.innerHTML = `
            <span class="immune-style-hint">
                💡 Tip: Use CSS variables (--var-name) for consistent theming
            </span>
        `;
        this.wrapper.appendChild(footer);
    }

    updateLineNumbers() {
        const lines = this.content.split('\n').length;
        let html = '';
        for (let i = 1; i <= Math.max(lines, 10); i++) {
            html += `<div>${i}</div>`;
        }
        this.lineNumbers.innerHTML = html;
    }

    debouncedSync() {
        clearTimeout(this._syncTimeout);
        this._syncTimeout = setTimeout(() => this.sync(), 500);
    }

    sync() {
        const event = new CustomEvent('block:update', {
            detail: {
                key: 'content',
                value: this.content
            },
            bubbles: true
        });
        this.container.dispatchEvent(event);

        // Also sync scoped property
        const scopedEvent = new CustomEvent('block:update', {
            detail: {
                key: 'scoped',
                value: this.scoped
            },
            bubbles: true
        });
        this.container.dispatchEvent(scopedEvent);
    }

    injectStyles() {
        // For read-only mode, ensure styles are active
        // The Blade template already renders the <style> tag,
        // but this method can be used for dynamic updates
        const existingStyle = this.container.querySelector('style');
        if (existingStyle) {
            existingStyle.textContent = this.content;
        }
    }

    destroy() {
        clearTimeout(this._syncTimeout);
    }
}
