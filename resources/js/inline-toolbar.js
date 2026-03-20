function initInlineToolbar() {
    // Create toolbar element
    const toolbar = document.createElement('div');
    toolbar.id = 'inline-toolbar';
    toolbar.className = 'inline-toolbar';
    toolbar.style.display = 'none';
    toolbar.innerHTML = `
        <button type="button" data-cmd="bold" title="Bold"><i class="bi bi-type-bold"></i></button>
        <button type="button" data-cmd="italic" title="Italic"><i class="bi bi-type-italic"></i></button>
        <div class="separator"></div>
        <button type="button" data-cmd="fontSizeUp" title="Increase Size"><i class="bi bi-plus-lg"></i></button>
        <button type="button" data-cmd="fontSizeDown" title="Decrease Size"><i class="bi bi-dash-lg"></i></button>
    `;
    document.body.appendChild(toolbar);

    // Event listeners
    let isSelecting = false;

    document.addEventListener('selectionchange', () => {
        // Debounce or just wait for mouseup usually better, but selectionchange handles keyboard too.
        // We actually prefer mouseup/keyup for positioning to avoid jitter.
    });

    const updateToolbar = () => {
        const selection = window.getSelection();
        if (!selection || selection.isCollapsed || !selection.rangeCount) {
            toolbar.style.display = 'none';
            return;
        }

        const range = selection.getRangeAt(0);
        // Check if selection is within a contenteditable
        let parent = range.commonAncestorContainer;
        if (parent.nodeType === 3) parent = parent.parentNode;

        const editable = parent.closest('[contenteditable="true"]');
        if (!editable) {
            toolbar.style.display = 'none';
            return;
        }

        // Position toolbar
        const rect = range.getBoundingClientRect();
        const toolbarRect = toolbar.getBoundingClientRect();

        // Calculate absolute position
        const top = rect.top + window.scrollY - toolbarRect.height - 10;
        const left = rect.left + window.scrollX + (rect.width / 2) - (toolbarRect.width / 2);

        toolbar.style.top = `${Math.max(0, top)}px`;
        toolbar.style.left = `${Math.max(0, left)}px`;
        toolbar.style.display = 'flex';
    };

    document.addEventListener('mouseup', () => setTimeout(updateToolbar, 50));
    document.addEventListener('keyup', (e) => {
        if (e.key === 'Shift' || e.key.startsWith('Arrow')) {
            setTimeout(updateToolbar, 50);
        }
    });

    // Toolbar actions
    toolbar.addEventListener('click', (e) => {
        const btn = e.target.closest('button');
        if (!btn) return;

        e.preventDefault();
        const cmd = btn.dataset.cmd;

        if (cmd === 'bold' || cmd === 'italic') {
            document.execCommand(cmd, false, null);
        } else if (cmd === 'fontSizeUp') {
            changeFontSize(1);
        } else if (cmd === 'fontSizeDown') {
            changeFontSize(-1);
        }

        // Keep toolbar visible/updated
        updateToolbar();
    });

    // Prevent toolbar from stealing focus and hiding selection
    toolbar.addEventListener('mousedown', (e) => {
        e.preventDefault();
    });

    function changeFontSize(delta) {
        // execCommand('fontSize') uses 1-7. We stick to that or use CSS scaling? usage implies visual builder.
        // Standard execCommand 'fontSize' is weird (1-7).
        // Let's try to find current size or just step through 1-7.

        // Browser implementation of fontSize is tricky. 
        // A safer bet for "inline" without complex parsing is likely just using big/small or explicit classes.
        // But execCommand('fontSize', false, int) is standard legacy.

        const selection = window.getSelection();
        if (!selection.rangeCount) return;

        // This is a naive implementation; a real one would parse computed style.
        // Let's try strict execCommand for now as per plan.
        const parent = selection.anchorNode.parentElement;
        const currentSize = parseInt(document.queryCommandValue('fontSize')) || 3;
        let newSize = currentSize + delta;
        if (newSize < 1) newSize = 1;
        if (newSize > 7) newSize = 7;

        document.execCommand('fontSize', false, newSize);
    }
}

// Init when DOM ready
if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initInlineToolbar);
} else {
    initInlineToolbar();
}
