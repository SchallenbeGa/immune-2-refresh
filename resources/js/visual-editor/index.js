/**
 * Immune System - Visual Editor Core
 * Handles interaction, highlighting, and sidebar logic.
 */
import { DesignBlock } from './blocks/DesignBlock';
import { StyleBlock } from './blocks/StyleBlock';
import '../../css/immune-design.css'; // Import Styles




class VisualEditor {
    constructor() {
        this.sidebar = null;
        this.formContainer = null;
        this.headerTitle = null;
        this.activeElement = null;
        this.activeProps = {};
        this.enabled = false; // Start disabled
        this.csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
        this.articleId = null; // Will be set from page
        this.blocks = []; // Track all blocks for saving
        this.hasUnsavedChanges = false;

        // Tab State
        this.currentTab = 'navigator'; // 'navigator' or 'properties'
        this.navigatorContainer = null;
        this.dragSource = null;
    }

    toggle() {
        if (this.enabled) {
            this.disable();
        } else {
            this.enable();
        }
    }

    toggleSidebar() {
        const container = document.getElementById('right_sidebar');
        if (container) {
            container.classList.toggle('collapsed');
            if (window.updateEditorLayout) window.updateEditorLayout();
        }
    }

    enable() {
        if (this.enabled) return;
        this.enabled = true;
        this.init();

    }

    disable() {
        if (!this.enabled) return;
        this.enabled = false;
        this.closeEditor();
        // Remove highlight from all elements
        document.querySelectorAll('.aw-editor-highlight').forEach(el => {
            el.classList.remove('aw-editor-highlight');
        });

    }

    init() {
        this.createSidebar();
        this.attachListeners();
        // Initialize Article ID
        if (window.ArticleMeta) {
            this.articleId = window.ArticleMeta.id;
        } else {
            const page = document.querySelector('.post-page');
            if (page) this.articleId = page.dataset.articleId;
        }
        this.startObserver();
        this.initDesignBlocks();
        this.initStyleBlocks();

    }


    createSidebar() {
        const container = document.getElementById('right_sidebar');
        if (!container) return; // Should not happen if layout is correct

        // Create Sidebar DOM
        const sidebar = document.createElement('div');
        sidebar.className = 'aw-editor-sidebar';
        sidebar.innerHTML = `
            <div class="aw-editor-header">
                <div class="aw-editor-drag-handle" style="margin-right:8px;cursor:grab;opacity:0.5">
                    <svg width="12" height="12" viewBox="0 0 24 24" fill="currentColor"><circle cx="4" cy="4" r="2"/><circle cx="12" cy="4" r="2"/><circle cx="20" cy="4" r="2"/><circle cx="4" cy="12" r="2"/><circle cx="12" cy="12" r="2"/><circle cx="20" cy="12" r="2"/><circle cx="4" cy="20" r="2"/><circle cx="12" cy="20" r="2"/><circle cx="20" cy="20" r="2"/></svg>
                </div>
                <h3 class="aw-editor-title">Editor</h3>
                <button type="button" class="aw-editor-close">×</button>
            </div>
            
            <div class="aw-tabs">
                <button type="button" class="aw-tab active" data-tab="navigator">Navigator</button>
                <button type="button" class="aw-tab" data-tab="properties">Properties</button>
                <button type="button" class="aw-tab" data-tab="settings" title="Page Settings">⚙️</button>
            </div>

            <div class="aw-editor-status" id="aw-editor-status"></div>
            
            <div class="aw-editor-content">
                <!-- NAVIGATOR -->
                <div id="aw-editor-navigator" class="aw-scroll-container"></div>

                <!-- PROPERTIES -->
                <div id="aw-editor-properties" class="aw-scroll-container" style="display:none;">
                    <div class="aw-editor-toolbar">
                        <button type="button" data-format="bold" title="Bold"><svg viewBox="0 0 24 24" width="16" height="16" stroke="currentColor" stroke-width="2.5" fill="none" stroke-linecap="round" stroke-linejoin="round"><path d="M6 4h8a4 4 0 0 1 4 4 4 4 0 0 1-4 4H6z"></path><path d="M6 12h9a4 4 0 0 1 4 4 4 4 0 0 1-4 4H6z"></path></svg></button>
                        <button type="button" data-format="italic" title="Italic"><svg viewBox="0 0 24 24" width="16" height="16" stroke="currentColor" stroke-width="2.5" fill="none" stroke-linecap="round" stroke-linejoin="round"><line x1="19" y1="4" x2="10" y2="4"></line><line x1="14" y1="20" x2="5" y2="20"></line><line x1="15" y1="4" x2="9" y2="20"></line></svg></button>
                        <button type="button" data-format="link" title="Link"><svg viewBox="0 0 24 24" width="16" height="16" stroke="currentColor" stroke-width="2.5" fill="none" stroke-linecap="round" stroke-linejoin="round"><path d="M10 13a5 5 0 0 0 7.54.54l3-3a5 5 0 0 0-7.07-7.07l-1.72 1.71"></path><path d="M14 11a5 5 0 0 0-7.54-.54l-3 3a5 5 0 0 0 7.07 7.07l1.71-1.71"></path></svg></button>
                    </div>
                    <div id="aw-editor-form"></div>
                </div>

                <!-- SETTINGS -->
                <div id="aw-editor-settings" class="aw-scroll-container" style="display:none;"></div>
            </div>

            <div class="aw-editor-footer">
                <button type="button" id="aw-editor-delete-block" title="Delete selected block">🗑</button>
                 <div class="aw-add-area">
                    <select id="aw-editor-add-type">
                        <option value="paragraph">Paragraph</option>
                        <option value="h1">Heading 1</option>
                        <option value="h2">Heading 2</option>
                        <option value="h3">Heading 3</option>
                        <option value="list">List</option>
                        <option value="blockquote">Quote</option>
                        <option value="image">Image</option>
                        <option value="video">Video</option>
                        <option value="audio">Audio</option>
                        <option value="embed">Embed</option>
                        <option value="table">Table</option>
                        <option value="chart">Chart</option>
                        <option value="code">Code</option>
                        <option value="design">Canvas</option>
                        <option value="style">Style Block</option>
                        <option value="tip">Tip</option>
                    </select>
                    <button type="button" id="aw-editor-add-block" title="Add Block">＋</button>
                </div>
                <button type="button" id="aw-save-btn" class="aw-save-btn btn" disabled>💾 Save</button>
            </div>
        `;
        container.appendChild(sidebar);

        this.sidebar = sidebar;
        this.statusIndicator = this.sidebar.querySelector('#aw-editor-status');
        this.navigatorContainer = this.sidebar.querySelector('#aw-editor-navigator');
        this.propertiesView = this.sidebar.querySelector('#aw-editor-properties');
        this.settingsView = this.sidebar.querySelector('#aw-editor-settings');
        this.formContainer = this.sidebar.querySelector('#aw-editor-form');
        this.saveBtn = this.sidebar.querySelector('#aw-save-btn');
        this.addTypeSelect = sidebar.querySelector('#aw-editor-add-type');
        this.tabs = this.sidebar.querySelectorAll('.aw-tab');

        // Drag Handle Reference for setupDraggable
        // Assuming setupDraggable looks for .aw-editor-drag-handle

        // Close Button
        const closeBtn = sidebar.querySelector('.aw-editor-close');
        if (closeBtn) {
            closeBtn.addEventListener('click', () => this.closeEditor());
        }

        // Save Button
        this.saveBtn.addEventListener('click', () => this.saveArticle());

        // Delete Button
        sidebar.querySelector('#aw-editor-delete-block').addEventListener('click', () => this.deleteCurrentBlock());

        // Add Button
        sidebar.querySelector('#aw-editor-add-block').addEventListener('click', () => this.addNewBlock());

        // Toolbar
        sidebar.querySelectorAll('[data-format]').forEach(btn => {
            btn.addEventListener('mousedown', (e) => {
                e.preventDefault(); // Keep focus
                this.handleToolbar(e.currentTarget.dataset.format);
            });
        });

        // Tabs
        sidebar.querySelectorAll('.aw-tab').forEach(tab => {
            tab.addEventListener('click', (e) => {
                this.switchTab(e.target.dataset.tab);
            });
        });

        // Initial Render
        this.renderNavigator();
        this.switchTab('navigator');
    }

    switchTab(tabName) {
        this.currentTab = tabName;

        // Update Buttons
        this.sidebar.querySelectorAll('.aw-tab').forEach(tab => {
            if (tab.dataset.tab === tabName) tab.classList.add('active');
            else tab.classList.remove('active');
        });

        // Update Views
        if (tabName === 'properties') {
            this.propertiesView.style.display = 'block';
            this.navigatorContainer.style.display = 'none';
            this.settingsView.style.display = 'none';

            // Empty State
            if (!this.activeElement) {
                this.formContainer.innerHTML = `
            < div class="aw-empty-state" >
                        <svg style="margin:0 auto 12px;opacity:0.3" width="48" height="48" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"></path></svg>
                        <p style="font-weight:600;margin-bottom:4px">No Block Selected</p>
                        <p style="opacity:0.7">Click a block in the preview or use the Navigator to select one.</p>
                    </div >
            `;
            }
        } else if (tabName === 'settings') {
            this.propertiesView.style.display = 'none';
            this.navigatorContainer.style.display = 'none';
            this.settingsView.style.display = 'block';
            this.renderSettings();
        } else {
            this.propertiesView.style.display = 'none';
            this.settingsView.style.display = 'none';
            this.navigatorContainer.style.display = 'block';
            this.renderNavigator(); // Refresh list
        }
    }

    // [Removed duplicate renderNavigator logic]

    updateBlock(key, value) {
        if (!this.activeElement) return;

        this.activeProps[key] = value;
        this.activeElement.setAttribute('data-cms-props', JSON.stringify(this.activeProps));
        this.hasUnsavedChanges = true;
        this.toggleSaveButton(true);

        // Live DOM Update logic
        const type = this.activeElement.getAttribute('data-cms-component');

        // Generic Text Update
        if (key === 'content' && (type === 'paragraph' || type === 'header' || type === 'h1' || type === 'h2' || type === 'h3')) {
            // For rich text blocks, we might need to find inner element
            // But for now, if it's text content:
            if (this.activeElement.firstChild && this.activeElement.firstChild.nodeType === 3) {
                this.activeElement.textContent = value;
            } else {
                // Try finding a specific slot or just re-rendering might be needed?
                // Simple text update:
                // this.activeElement.innerText = value;
                // Actually index.js does DOM manipulation? 
                // If using Blade components, we can't easily re-render safely without server roundtrip.
                // So we just update attributes for save, and maybe simple CSS classes for style.
            }
        }

        // Live Style Updates (Classes)
        if (['padding', 'background', 'gap', 'align', 'width'].includes(key)) {
            // Remove old class (heuristic: try to guess distinct class groups?)
            // Hard to know what was previous value if not stored.
            // Improve: Store previous props to diff?
            // For now: Just rely on Save -> Refresh for complex structure, OR simple class list toggle?

            // Actually, for immediate feedback:
            // "padding" usually maps to a class on the wrapper.
            // If we have a mapped schema, we can remove all options and add the new one.

            // Hacky but works for prototyping:
            const schemas = {
                'section': {
                    'padding': ['py-2', 'py-4', 'py-8', 'py-12', 'py-16', 'py-0'],
                    'background': ['transparent', 'bg-white', 'bg-gray-50', 'bg-gray-100', 'bg-blue-50', 'bg-dark'],
                    'container': ['container', 'container-fluid']
                },
                'columns': {
                    'gap': ['g-0', 'g-2', 'g-4', 'g-8'],
                    'align': ['align-items-start', 'align-items-center', 'align-items-end']
                },
                'header': {
                    'align': ['text-left', 'text-center', 'text-right']
                }
            };

            const schema = schemas[type];
            if (schema && schema[key]) {
                const options = schema[key];
                // Remove all possible options from classList
                this.activeElement.classList.remove(...options);
                // Add new value
                this.activeElement.classList.add(value);

                // Special case: Section needs inner container check
                if (type === 'section' && key === 'container') {
                    const inner = this.activeElement.querySelector('.container, .container-fluid');
                    if (inner) {
                        inner.classList.remove('container', 'container-fluid');
                        inner.classList.add(value);
                    }
                }
            }
        }

        if (key === 'src' && type === 'image') {
            const img = this.activeElement.querySelector('img');
            if (img) img.src = value;
        }
    }

    moveBlock(direction) {
        if (!this.activeElement) return;

        const el = this.activeElement;
        if (direction === 'up') {
            const prev = el.previousElementSibling; // Define 'prev' here
            if (prev) {
                el.parentNode.insertBefore(el, prev);
                this.scrollToBlock(el);
                this.hasUnsavedChanges = true;
                this.saveBtn.style.display = 'block';
                this.saveBtn.disabled = false;
                this.saveBtn.innerText = '💾 Save Changes';
            }
        } else {
            const next = el.nextElementSibling;
            if (next) {
                el.parentNode.insertBefore(next, el);
                this.scrollToBlock(el);
                this.hasUnsavedChanges = true;
                this.saveBtn.style.display = 'block';
                this.saveBtn.disabled = false;
                this.saveBtn.innerText = '💾 Save Changes';
            }
        }
    }

    scrollToBlock(el) {
        el.scrollIntoView({ behavior: 'smooth', block: 'center' });
    }

    handleToolbar(format) {
        // Use native execCommand for WYSIWYG experience
        if (format === 'link') {
            const url = prompt('URL:', 'https://');
            if (url) document.execCommand('createLink', false, url);
        } else {
            document.execCommand(format, false, null);
        }
    }

    /**
     * Updates the empty placeholder visibility based on block count
     */
    updateEmptyPlaceholder() {
        const wrapper = document.querySelector('.aw-wrapper');
        if (!wrapper) return;

        // Count actual blocks (elements with data-cms-component attribute)
        const blocks = wrapper.querySelectorAll('[data-cms-component]');
        const placeholder = wrapper.querySelector('.aw-empty-placeholder');

        if (blocks.length === 0) {
            // No blocks - show placeholder
            if (!placeholder) {
                const newPlaceholder = document.createElement('div');
                newPlaceholder.className = 'aw-empty-placeholder';
                newPlaceholder.style.cssText = 'padding: 2rem; text-align: center; color: #6c757d; border: 2px dashed #dee2e6; border-radius: 0.5rem; margin-top: 2rem;';
                newPlaceholder.innerHTML = `
                    <p class="mb-0">Visual Builder Area</p>
                    <small>Use the sidebar to add blocks to your article.</small>
                `;
                wrapper.appendChild(newPlaceholder);
            }
        } else {
            // Has blocks - hide placeholder
            if (placeholder) {
                placeholder.remove();
            }
        }
    }

    addNewBlock() {
        const type = this.addTypeSelect.value;
        const wrapper = document.querySelector('.aw-wrapper');

        // 1. Create Block
        const dummy = document.createElement('div');
        dummy.setAttribute('data-cms-component', type);

        // Default props
        let props = { content: 'New Block' };
        if (type === 'section') props = { padding: 'py-8', background: 'bg-white', container: 'container' };
        if (type === 'columns') props = { gap: 'g-4', align: 'align-items-start' };
        if (type === 'image') props = { src: 'https://placehold.co/600x400', alt: 'Image', caption: '' };
        if (type === 'video') props = { src: '', caption: '' };
        if (type === 'audio') props = { src: '', title: 'Track Title' };
        if (type === 'list') props = { items: ['Item 1', 'Item 2'], style: 'ul' };
        if (type === 'table') props = { headers: ['Col 1', 'Col 2'], rows: [['Cell 1', 'Cell 2']] };
        if (type === 'chart') props = { label: 'New Chart', color: '#3b82f6', data: [{ x: 'A', y: 10 }, { x: 'B', y: 20 }] };
        if (type === 'code') props = { content: 'console.log("Hello World");', language: 'javascript' };
        if (type === 'design') props = { height: '500px', data: null };

        dummy.setAttribute('data-cms-props', JSON.stringify(props));

        // 2. Insert Logic
        if (this.activeElement) {
            const activeType = this.activeElement.getAttribute('data-cms-component');
            if (this.isContainer(activeType)) {
                // Insert Inside
                let target = this.activeElement;
                if (activeType === 'section') target = this.activeElement.querySelector('.container') || this.activeElement;
                if (activeType === 'columns') target = this.activeElement.querySelector('.col-md-9') || this.activeElement.querySelector('[class*="col"]') || this.activeElement;

                target.appendChild(dummy);
            } else {
                // Insert After
                this.activeElement.parentNode.insertBefore(dummy, this.activeElement.nextSibling);
            }
        } else {
            // Append to Root
            wrapper.appendChild(dummy);
        }

        // 3. Init & Select
        // Need to render internal structure for containers immediately?
        // Ideally backend does this, but for JS-only add, we might need basic HTML structure for Section/Columns
        if (type === 'section') {
            dummy.className = `py - 8 bg - white`;
            dummy.innerHTML = `< div class="container" >< !--Blocks --></div > `;
        } else if (type === 'columns') {
            dummy.className = `row g - 4 align - items - start`;
            dummy.innerHTML = `< div class="col-md-6" >< !--Col 1 -- ></div > <div class="col-md-6"><!-- Col 2 --></div>`;
        } else {
            // Leaf blocks might need basic innerHTML to be clickable/visible?
            // "updateBlock" usually handles content.
            // Let's rely on server render -> Oh wait, we are in JS.
            // We need basic preview for new blocks.
            if (type === 'paragraph') dummy.innerText = props.content;
            if (type === 'header') dummy.innerHTML = `< h2 > ${props.content}</h2 > `;
            if (type === 'image') dummy.innerHTML = `< img src = "${props.src}" class="img-fluid" alt = "${props.alt}" > `;
            if (type === 'code') dummy.innerHTML = `< pre style = "background:#eee;padding:10px;border-radius:4px" > <code>${props.content}</code></pre > `;
            if (type === 'design') dummy.innerHTML = `< div class="immune-design-placeholder" style = "height:500px;background:#f8fafc;display:flex;align-items:center;justify-content:center;" > Loading Canvas...</div > `;
        }

        this.openEditor(dummy);
        this.renderNavigator();
        this.scrollToBlock(dummy);

        if (type === 'design') {
            this.mountDesignBlock(dummy);
        }

        this.hasUnsavedChanges = true;
        this.toggleSaveButton(true);

        // Hide empty placeholder when first block is added
        this.updateEmptyPlaceholder();
    }

    deleteCurrentBlock() {
        if (!this.activeElement) return;
        if (confirm('Are you sure you want to delete this block?')) {
            this.activeElement.remove();
            this.activeElement = null;
            this.closeEditor();
            this.hasUnsavedChanges = true;
            this.saveBtn.style.display = 'block';

            // Show empty placeholder if no blocks remain
            this.updateEmptyPlaceholder();
            this.renderNavigator();
        }
    }


    // Note: scrollToBlock defined earlier at line 342
    // Note: renderForm defined after closeEditor at line 687 with full schema support

    renderMediaEditor(type) {
        const fields = [];
        if (type === 'image') fields.push('src', 'alt', 'caption');
        if (type === 'video') fields.push('src', 'caption');
        if (type === 'audio') fields.push('src', 'title');

        fields.forEach(key => {
            const group = document.createElement('div');
            group.className = 'aw-editor-input-group';

            const label = document.createElement('label');
            label.className = 'aw-editor-label';
            label.innerText = key;
            group.appendChild(label);

            if (key === 'src') {
                // Upload Input
                const fileInput = document.createElement('input');
                fileInput.type = 'file';
                fileInput.className = 'aw-editor-input';
                fileInput.style.marginBottom = '4px';
                fileInput.accept = type === 'image' ? 'image/*' : (type === 'video' ? 'video/*' : 'audio/*');

                fileInput.addEventListener('change', async (e) => {
                    const file = e.target.files[0];
                    if (file) {
                        const formData = new FormData();
                        formData.append('file', file);

                        this.setStatus('saving');
                        try {
                            const res = await fetch('/wysiwyg/upload', {
                                method: 'POST',
                                headers: {
                                    'X-CSRF-TOKEN': this.csrfToken,
                                },
                                body: formData
                            });
                            const data = await res.json();
                            if (data.url) {
                                // Update the text input below
                                const textInput = group.querySelector('input[type=text]');
                                if (textInput) {
                                    textInput.value = data.url;
                                    textInput.dispatchEvent(new Event('input'));
                                }
                                this.setStatus('saved');
                            } else {
                                alert('Upload failed');
                                this.setStatus('error');
                            }
                        } catch (err) {
                            console.error(err);
                            alert('Upload error');
                            this.setStatus('error');
                        }
                    }
                });
                group.appendChild(fileInput);
            }

            const input = this.createInput(key, this.activeProps[key] || '', 'text');
            group.appendChild(input);
            this.formContainer.appendChild(group);
        });
    }

    renderChartEditor() {
        // Simple Chart Data Editor
        // Label, Color
        ['label', 'color'].forEach(key => {
            const group = document.createElement('div');
            group.className = 'aw-editor-input-group';
            group.innerHTML = `< label class="aw-editor-label" > ${key}</label > `;
            const input = this.createInput(key, this.activeProps[key], key === 'color' ? 'text' : 'text');
            group.appendChild(input);
            this.formContainer.appendChild(group);
        });

        // Data Points
        const group = document.createElement('div');
        group.innerHTML = '<label class="aw-editor-label">Data Points (JSON)</label>';
        const textarea = document.createElement('textarea');
        textarea.className = 'aw-editor-textarea';
        textarea.value = JSON.stringify(this.activeProps.data || [], null, 2);

        let timeout;
        textarea.addEventListener('input', (e) => {
            clearTimeout(timeout);
            timeout = setTimeout(() => {
                try {
                    const parsed = JSON.parse(e.target.value);
                    e.target.style.borderColor = '#334155';
                    this.updateBlock('data', parsed);
                } catch (err) {
                    e.target.style.borderColor = 'red';
                }
            }, 500);
        });

        group.appendChild(textarea);
        this.formContainer.appendChild(group);
    }


    attachListeners() {
        // Delegate listeners to body for dynamic elements
        document.body.addEventListener('mouseover', (e) => this.handleHover(e));
        document.body.addEventListener('mouseout', (e) => this.handleHoverOut(e));
        document.body.addEventListener('click', (e) => this.handleClick(e));

        // Keydown for Escape
        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape') this.closeEditor();
        });
    }

    getEditable(target) {
        return target.closest('[data-cms-component]');
    }

    handleHover(e) {
        if (!this.enabled) return;
        const el = this.getEditable(e.target);
        if (el) {
            e.stopPropagation();
            el.classList.add('aw-editor-highlight');
        }
    }

    handleHoverOut(e) {
        if (!this.enabled) return;
        const el = this.getEditable(e.target);
        if (el) {
            e.stopPropagation();
            el.classList.remove('aw-editor-highlight');
            // If strictly hovering out of active element, keep highlight if sidebar open? 
            // For now simpler is better: keep highlight only if activeElement matches
            if (this.activeElement === el) {
                el.classList.add('aw-editor-highlight');
            }
        }
    }

    handleClick(e) {
        if (!this.enabled) return;
        const el = this.getEditable(e.target);
        if (el) {
            e.preventDefault();
            e.stopPropagation();
            this.openEditor(el);
        }
    }

    startObserver() {
        // Watch for new content (e.g. from infinite scroll or dynamic loads)
        // With delegation, we might not strictly need this, but good for specific initialization actions if needed.
        const observer = new MutationObserver(() => {
            // Re-check bindings if necessary
        });
        observer.observe(document.body, { childList: true, subtree: true });
    }

    openEditor(el) {
        // Deselect previous and hide its toolbar if it was a design block
        if (this.activeElement) {
            this.activeElement.classList.remove('aw-editor-highlight');
            // Hide canvas toolbar from previous block
            if (this.activeElement._immuneBlock && this.activeElement._immuneBlock.hideToolbar) {
                this.activeElement._immuneBlock.hideToolbar();
            }
        }

        this.activeElement = el;
        this.activeElement.classList.add('aw-editor-highlight');

        const type = el.getAttribute('data-cms-component');
        // If not in standard list, maybe fallback
        // this.headerTitle no longer exists in new UI
        // this.headerTitle.innerText = `Edit ${ type } `;
        this.sidebar.classList.add('active');

        // Ensure container is visible
        const container = document.getElementById('right_sidebar');
        if (container) {
            container.classList.remove('collapsed');
        }

        // Show canvas toolbar if this is a design block
        if (type === 'design' && el._immuneBlock && el._immuneBlock.showToolbar) {
            el._immuneBlock.showToolbar();
        }

        // Parse Props
        try {
            const propsJson = el.getAttribute('data-cms-props') || '{}';
            this.activeProps = JSON.parse(propsJson);
            this.renderForm();
            this.switchTab('properties'); // Switch to edit mode
        } catch (err) {

            this.formContainer.innerHTML = '<div style="color:red">Error parsing component data.</div>';
        }
    }

    closeEditor() {
        this.sidebar.classList.remove('active');
        if (this.activeElement) {
            this.activeElement.classList.remove('aw-editor-highlight');
            // Hide canvas toolbar if it was a design block
            if (this.activeElement._immuneBlock && this.activeElement._immuneBlock.hideToolbar) {
                this.activeElement._immuneBlock.hideToolbar();
            }
            this.activeElement = null;
        }

        // Hide the layout container
        const container = document.getElementById('right_sidebar');
        if (container && !container.classList.contains('collapsed')) {
            container.classList.add('collapsed');
            if (window.updateEditorLayout) window.updateEditorLayout();
        }
    }

    renderForm() {
        this.formContainer.innerHTML = '';

        if (!this.activeElement) return;
        const type = this.activeElement.getAttribute('data-cms-component');

        // --- Block Type Switcher ---
        const convertibles = ['paragraph', 'h1', 'h2', 'h3', 'blockquote', 'tip', 'code'];
        if (convertibles.includes(type)) {
            const typeGroup = document.createElement('div');
            typeGroup.className = 'aw-editor-input-group';
            typeGroup.style.borderBottom = '1px solid #e2e8f0';
            typeGroup.style.paddingBottom = '12px';
            typeGroup.style.marginBottom = '12px';

            typeGroup.innerHTML = '<label class="aw-editor-label">Block Type</label>';
            const typeSelect = document.createElement('select');
            typeSelect.className = 'aw-editor-input';

            const options = [
                { val: 'paragraph', label: 'Paragraph' },
                { val: 'h1', label: 'Heading 1' },
                { val: 'h2', label: 'Heading 2' },
                { val: 'h3', label: 'Heading 3' },
                { val: 'blockquote', label: 'Quote' },
                { val: 'tip', label: 'Tip / Alert' },
                { val: 'code', label: 'Code Block' }
            ];

            options.forEach(opt => {
                const o = document.createElement('option');
                o.value = opt.val;
                o.innerText = opt.label;
                if (opt.val === type) o.selected = true;
                typeSelect.appendChild(o);
            });

            typeSelect.addEventListener('change', (e) => this.changeBlockType(e.target.value));
            typeGroup.appendChild(typeSelect);
            this.formContainer.appendChild(typeGroup);
        }
        // ---------------------------

        // Specialized Editors
        if (type === 'table') {
            this.renderTableEditor();
            return;
        }

        // Schema Definitions
        const schemas = {
            'section': [
                { key: 'padding', label: 'Padding', type: 'select', options: ['py-2', 'py-4', 'py-8', 'py-12', 'py-16', 'py-0'] },
                { key: 'background', label: 'Background', type: 'select', options: ['transparent', 'bg-white', 'bg-gray-50', 'bg-gray-100', 'bg-blue-50', 'bg-dark'] },
                { key: 'container', label: 'Container', type: 'select', options: ['container', 'container-fluid'] }
            ],
            'columns': [
                // Currently columns are defined by children, changing layout is complex.
                // For now, let's allow editing Gap and Align
                { key: 'gap', label: 'Gap', type: 'select', options: ['g-0', 'g-2', 'g-4', 'g-8'] },
                { key: 'align', label: 'Vertical Align', type: 'select', options: ['align-items-start', 'align-items-center', 'align-items-end'] }
            ],
            'image': [
                { key: 'src', label: 'Image URL', type: 'text' },
                { key: 'alt', label: 'Alt Text', type: 'text' },
                { key: 'caption', label: 'Caption', type: 'text' },
                { key: 'width', label: 'Width', type: 'select', options: ['w-100', 'w-75', 'w-50', 'w-25', 'w-auto'] }
            ],
            'paragraph': [
                { key: 'content', label: 'Text', type: 'wysiwyg' }
            ],
            'blockquote': [
                { key: 'content', label: 'Quote', type: 'textarea' },
                { key: 'cite', label: 'Citation', type: 'text' }
            ],
            'list': [
                { key: 'items', label: 'Items', type: 'array' },
                { key: 'style', label: 'Style', type: 'select', options: ['ul', 'ol'] }
            ],
            'code': [
                { key: 'content', label: 'Code', type: 'textarea' },
                { key: 'language', label: 'Language', type: 'text' }
            ],
            'tip': [
                { key: 'content', label: 'Message', type: 'textarea' },
                { key: 'type', label: 'Type', type: 'select', options: ['info', 'warning', 'success', 'danger'] }
            ],
            'header': [
                { key: 'content', label: 'Text', type: 'textarea' },
                { key: 'level', label: 'Level', type: 'select', options: ['h1', 'h2', 'h3', 'h4'] },
                { key: 'align', label: 'Alignment', type: 'select', options: ['text-left', 'text-center', 'text-right'] }
            ],
            'button': [
                { key: 'content', label: 'Label', type: 'text' },
                { key: 'link', label: 'Link URL', type: 'text' },
                { key: 'style', label: 'Style', type: 'select', options: ['primary', 'secondary', 'outline', 'link'] },
                { key: 'size', label: 'Size', type: 'select', options: ['sm', 'md', 'lg', 'xl'] },
                { key: 'align', label: 'Alignment', type: 'select', options: ['text-left', 'text-center', 'text-right'] }
            ],
            'h1': [
                { key: 'content', label: 'Text', type: 'textarea' },
                { key: 'align', label: 'Alignment', type: 'select', options: ['text-left', 'text-center', 'text-right'] }
            ],
            'h2': [
                { key: 'content', label: 'Text', type: 'textarea' },
                { key: 'align', label: 'Alignment', type: 'select', options: ['text-left', 'text-center', 'text-right'] }
            ],
            'h3': [
                { key: 'content', label: 'Text', type: 'textarea' },
                { key: 'align', label: 'Alignment', type: 'select', options: ['text-left', 'text-center', 'text-right'] }
            ],
            'video': [
                { key: 'src', label: 'Video URL', type: 'text' },
                { key: 'caption', label: 'Caption', type: 'text' },
                { key: 'autoplay', label: 'Autoplay', type: 'select', options: ['false', 'true'] }
            ],
            'embed': [
                { key: 'src', label: 'Embed URL', type: 'text' },
                { key: 'height', label: 'Height', type: 'select', options: ['300px', '400px', '500px', '600px'] },
                { key: 'title', label: 'Title', type: 'text' }
            ]
        };

        const schema = schemas[type];

        if (schema) {
            // Render from Schema
            schema.forEach(field => {
                const val = this.activeProps[field.key] || '';

                const group = document.createElement('div');
                group.className = 'aw-editor-input-group';

                const label = document.createElement('label');
                label.className = 'aw-editor-label';
                label.innerText = field.label;
                group.appendChild(label);

                if (field.type === 'select') {
                    const select = document.createElement('select');
                    select.className = 'aw-editor-input';
                    if (field.options) {
                        field.options.forEach(opt => {
                            const option = document.createElement('option');
                            option.value = opt;
                            option.innerText = opt;
                            if (val === opt) option.selected = true;
                            select.appendChild(option);
                        });
                    }
                    select.addEventListener('change', (e) => this.updateBlock(field.key, e.target.value));
                    group.appendChild(select);
                } else {
                    const input = this.createInput(field.key, val, field.type);
                    group.appendChild(input);
                }
                this.formContainer.appendChild(group);
            });
        } else {
            // Fallback: Generic Props
            Object.keys(this.activeProps).forEach(key => {
                if (key === 'children') return; // handled via children parsing

                const val = this.activeProps[key];
                const type = this.detectType(val, key);

                const group = document.createElement('div');
                group.className = 'aw-editor-input-group';

                const label = document.createElement('label');
                label.className = 'aw-editor-label';
                label.innerText = key;
                group.appendChild(label);

                const input = this.createInput(key, val, type);
                group.appendChild(input);
                this.formContainer.appendChild(group);
            });
        }
    }

    renderTableEditor() {
        this.formContainer.innerHTML = ''; // Clear previous
        // Ensure defaults
        if (!this.activeProps.headers) this.activeProps.headers = [];
        if (!this.activeProps.rows) this.activeProps.rows = [];

        const container = document.createElement('div');
        container.className = 'aw-table-editor';
        container.style.cssText = 'display:flex;flex-direction:column;gap:16px;';

        // 1. Headers Section
        const headersSection = document.createElement('div');
        headersSection.innerHTML = '<h4 class="aw-editor-label">Columns</h4>';
        const headersGrid = document.createElement('div');
        // Dynamic grid layout is cleaner inline or via dynamic class, inline is fine for variable columns
        headersGrid.style.cssText = 'display:grid;grid-template-columns:repeat(auto-fill, minmax(80px, 1fr));gap:4px;margin-bottom:8px;';

        this.activeProps.headers.forEach((header, index) => {
            const input = document.createElement('input');
            input.className = 'aw-editor-input';
            input.value = header;
            input.placeholder = `Col ${index + 1} `;
            input.oninput = (e) => this.updateTableData('header', index, 0, e.target.value);
            headersGrid.appendChild(input);
        });

        // Add Column Button
        const addColBtn = document.createElement('button');
        addColBtn.innerText = '+ Col';
        addColBtn.className = 'aw-editor-input aw-btn-dashed'; // Will add aw-btn-dashed to CSS
        addColBtn.onclick = () => this.addTableColumn();
        headersGrid.appendChild(addColBtn);

        headersSection.appendChild(headersGrid);
        container.appendChild(headersSection);

        // 2. Rows Section
        const rowsSection = document.createElement('div');
        rowsSection.innerHTML = '<h4 class="aw-editor-label">Rows</h4>';
        const rowsContainer = document.createElement('div');
        rowsContainer.style.cssText = 'display:flex;flex-direction:column;gap:4px;';

        this.activeProps.rows.forEach((row, rowIndex) => {
            const rowDiv = document.createElement('div');
            rowDiv.style.cssText = 'display:grid;grid-template-columns:repeat(' + this.activeProps.headers.length + ', 1fr) 30px;gap:4px;align-items:center;';

            // Cells
            row.forEach((cell, colIndex) => {
                if (colIndex >= this.activeProps.headers.length) return;

                const input = document.createElement('input');
                input.className = 'aw-editor-input';
                input.value = cell;
                input.oninput = (e) => this.updateTableData('cell', colIndex, rowIndex, e.target.value);
                rowDiv.appendChild(input);
            });

            // Fill missing cells
            for (let i = row.length; i < this.activeProps.headers.length; i++) {
                const input = document.createElement('input');
                input.className = 'aw-editor-input';
                input.value = '';
                input.oninput = (e) => this.updateTableData('cell', i, rowIndex, e.target.value);
                rowDiv.appendChild(input);
            }

            // Remove Row Button
            const removeRowBtn = document.createElement('button');
            removeRowBtn.innerHTML = '&times;';
            removeRowBtn.className = 'aw-btn-icon-danger'; // Will add to CSS
            removeRowBtn.title = 'Remove Row';
            removeRowBtn.onclick = () => this.removeTableRow(rowIndex);
            rowDiv.appendChild(removeRowBtn);

            rowsContainer.appendChild(rowDiv);
        });

        rowsSection.appendChild(rowsContainer);

        // Add Row Button
        const addRowBtn = document.createElement('button');
        addRowBtn.innerText = '+ Add Row';
        addRowBtn.className = 'aw-editor-input aw-btn-dashed';
        addRowBtn.style.marginTop = '8px';
        addRowBtn.onclick = () => this.addTableRow();
        rowsSection.appendChild(addRowBtn);

        container.appendChild(rowsSection);
        this.formContainer.appendChild(container);
    }

    addTableColumn() {
        this.activeProps.headers.push('New Col');
        // Add empty cell to all rows
        this.activeProps.rows.forEach(row => row.push(''));
        this.refreshTable();
    }

    addTableRow() {
        const newRow = new Array(this.activeProps.headers.length).fill('');
        this.activeProps.rows.push(newRow);
        this.refreshTable();
    }

    removeTableRow(index) {
        if (confirm('Delete this row?')) {
            this.activeProps.rows.splice(index, 1);
            this.refreshTable();
        }
    }

    updateTableData(type, colIndex, rowIndex, value) {
        if (type === 'header') {
            this.activeProps.headers[colIndex] = value;
        } else {
            // Ensure row exists
            if (!this.activeProps.rows[rowIndex]) {
                this.activeProps.rows[rowIndex] = [];
            }
            this.activeProps.rows[rowIndex][colIndex] = value;
        }

        // Debounce update
        clearTimeout(this._tableDebounce);
        this.setStatus('saving');
        this._tableDebounce = setTimeout(() => {
            this.updateBlock('table', this.activeProps); // Sending whole object trigger
        }, 500);
    }

    refreshTable() {
        this.renderTableEditor();
        this.updateBlock('refresh', this.activeProps); // Trigger render
    }

    detectType(val, key) {
        if (Array.isArray(val)) return 'array';
        if (typeof val === 'number') return 'number';
        // Treat 'content' or 'text' keys as rich text
        if (typeof val === 'string' && (key === 'content' || key === 'text' || val.includes('<'))) return 'wysiwyg';
        if (typeof val === 'string' && val.length > 60) return 'textarea';
        return 'text';
    }

    createInput(key, val, type) {
        let input;

        if (type === 'wysiwyg') {
            input = document.createElement('div');
            input.className = 'aw-editor-wysiwyg';
            input.contentEditable = true;
            input.innerHTML = val;
        } else if (type === 'textarea' || type === 'array') {
            input = document.createElement('textarea');
            input.className = 'aw-editor-textarea';
            input.value = type === 'array' ? JSON.stringify(val, null, 2) : val;
        } else {
            input = document.createElement('input');
            input.className = 'aw-editor-input';
            input.type = type === 'number' ? 'number' : 'text';
            input.value = val;
        }

        // Event Handling with Debounce
        let timeout;
        input.addEventListener('input', (e) => {
            clearTimeout(timeout);
            this.setStatus('saving');
            timeout = setTimeout(() => {
                let cleanVal = type === 'wysiwyg' ? e.target.innerHTML : e.target.value;

                // Parse Logic
                if (type === 'number') cleanVal = Number(cleanVal);
                if (type === 'array') {
                    try {
                        cleanVal = JSON.parse(cleanVal);
                        e.target.style.borderColor = '#334155';
                    } catch (err) {
                        e.target.style.borderColor = '#ef4444';
                        return; // Don't submit invalid JSON
                    }
                }

                this.updateBlock(key, cleanVal);
            }, 500);
        });

        return input;
    }

    setStatus(state) {
        this.statusIndicator.className = 'aw-editor-status';
        if (state === 'saving') {
            this.statusIndicator.innerText = 'Syncing...';
            this.statusIndicator.classList.add('saving');
        } else if (state === 'saved') {
            this.statusIndicator.innerText = 'Synced';
            this.statusIndicator.classList.add('saved');
            setTimeout(() => {
                this.statusIndicator.classList.remove('saved');
            }, 2000);
        }
    }

    toggleSaveButton(show) {
        if (!this.saveBtn) return;
        if (show) {
            this.saveBtn.style.display = 'block';
            this.saveBtn.disabled = false;
            this.saveBtn.innerText = '💾 Save Changes';
            this.saveBtn.classList.add('aw-save-btn-active');
        } else {
            this.saveBtn.disabled = true;
            this.saveBtn.innerText = '💾 Save';
            this.saveBtn.classList.remove('aw-save-btn-active');
        }
    }

    async updateBlock(key, value) {
        if (!this.activeElement) return;

        // Update State
        // Avoid circular reference and special keys
        if (key && key !== 'refresh' && key !== 'init' && value !== this.activeProps) {
            this.activeProps[key] = value;
        }
        const componentType = this.activeElement.getAttribute('data-cms-component');

        try {
            console.log('Rendering block for Article:', this.articleId || 'N/A');
            // if (!this.articleId) throw new Error('No Article ID found');

            // Web Route (CSRF Protected)
            const response = await fetch('/wysiwyg/render', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                },
                body: JSON.stringify({
                    type: componentType,
                    props: this.activeProps,
                    article_id: this.articleId
                })
            });

            const text = await response.text();
            console.log('SSR Response:', response.status, text.substring(0, 50) + '...');

            if (!response.ok) {
                console.error('Render error response:', response.status, text);
                // alert('❌ Unable to render block.');
                return;
            }

            const data = JSON.parse(text);
            // Swap DOM
            const temp = document.createElement('div');
            temp.innerHTML = data.html;
            const newElement = temp.firstElementChild;

            if (newElement) {
                this.activeElement.replaceWith(newElement);
                this.activeElement = newElement;

                // Re-highlight
                this.activeElement.classList.add('aw-editor-highlight');

                this.setStatus('saved');

                // Mark as having unsaved changes and show save button
                this.hasUnsavedChanges = true;
                if (this.saveBtn) {
                    this.saveBtn.style.display = 'block';
                    this.saveBtn.disabled = false;
                    this.saveBtn.innerText = '💾 Save Changes';
                }
            }

        } catch (err) {
            console.error('SSR Preview Error:', err);
            this.statusIndicator.innerText = 'Error';
            this.statusIndicator.style.color = '#ef4444';
        }
    }

    // --- Helper for Containers ---
    isContainer(type) {
        return ['section', 'columns', 'feed'].includes(type);
    }

    getBlocksFromDOM() {
        const container = document.querySelector('.aw-wrapper') || document.querySelector('.ck-content') || document.body;
        return this.parseChildren(container);
    }

    renderNavigator() {
        if (!this.navigatorContainer) return;
        this.navigatorContainer.innerHTML = '';

        const container = document.querySelector('.aw-wrapper') || document.querySelector('.ck-content') || document.body;
        // REVISIT: simple recursion over DOM is easier for Navigator than using the JSON output.
        // Let's iterate DOM like parseChildren does, but render items.

        this.renderDomTree(container, this.navigatorContainer, 0);
    }

    renderDomTree(rootElement, outputContainer, depth) {
        Array.from(rootElement.children).forEach(child => {
            if (child.hasAttribute('data-cms-component')) {
                // Render Item
                this.renderNavigatorItem(child, outputContainer, depth);
            } else {
                // Keep searching down generic wrappers
                this.renderDomTree(child, outputContainer, depth);
            }
        });
    }

    renderNavigatorItem(blockElement, container, depth) {
        const type = blockElement.getAttribute('data-cms-component');
        const isActive = this.activeElement === blockElement;

        const item = document.createElement('div');
        item.className = `aw-nav-item ${isActive ? 'active' : ''}`;
        item.style.paddingLeft = `${(depth * 15) + 12}px`; // Indentation
        item.draggable = true;

        item.innerHTML = `
            <span class="aw-nav-icon">
                ${this.getIconForType(type)}
            </span>
            <span class="aw-nav-label">${type}</span>
        `;

        // Listeners (Click, Hover)
        item.addEventListener('click', (e) => {
            e.stopPropagation(); // Prevent bubbling selection
            this.openEditor(blockElement);
            this.switchTab('properties');
        });

        item.addEventListener('mouseenter', () => {
            if (this.activeElement !== blockElement) blockElement.classList.add('aw-editor-highlight');
        });
        item.addEventListener('mouseleave', () => {
            blockElement.classList.remove('aw-editor-highlight');
        });

        // Drag Events (Nested-Aware)
        item.addEventListener('dragstart', (e) => {
            e.dataTransfer.effectAllowed = 'move';
            e.stopPropagation(); // Only drag the specific item, not parent
            this.dragSource = blockElement;
            item.classList.add('dragging');
        });

        item.addEventListener('dragend', () => {
            item.classList.remove('dragging');
            document.querySelectorAll('.aw-nav-item').forEach(el => {
                el.style.borderTop = '';
                el.style.borderBottom = '';
                el.style.background = ''; // reset highlight
            });
            this.dragSource = null;
        });

        item.addEventListener('dragover', (e) => {
            e.preventDefault();
            e.stopPropagation();

            if (this.dragSource === blockElement) return;

            const rect = item.getBoundingClientRect();
            const relY = e.clientY - rect.top;
            const height = rect.height;
            const isContainer = this.isContainer(type);

            // Logic:
            // Top 25%: Drop Before
            // Bottom 25%: Drop After (or Before Next)
            // Middle 50%: Drop Inside (if Container)

            item.style.borderTop = '';
            item.style.borderBottom = '';
            item.style.background = '';

            if (isContainer && relY > height * 0.25 && relY < height * 0.75) {
                // Inside
                item.style.background = 'rgba(59, 130, 246, 0.1)';
            } else if (relY < height / 2) {
                // Before
                item.style.borderTop = '2px solid #3b82f6';
            } else {
                // After
                item.style.borderBottom = '2px solid #3b82f6';
            }
        });

        item.addEventListener('dragleave', () => {
            item.style.borderTop = '';
            item.style.borderBottom = '';
            item.style.background = '';
        });

        item.addEventListener('drop', (e) => {
            e.preventDefault();
            e.stopPropagation();

            if (!this.dragSource || this.dragSource === blockElement) return;

            const rect = item.getBoundingClientRect();
            const relY = e.clientY - rect.top;
            const height = rect.height;
            const isContainer = this.isContainer(type);

            let action = '';
            if (isContainer && relY > height * 0.25 && relY < height * 0.75) {
                action = 'inside';
            } else if (relY < height / 2) {
                action = 'before';
            } else {
                action = 'after';
            }

            // Perform DOM Move
            if (action === 'inside') {
                // Find correct container div specific to block type
                let targetContainer = blockElement;
                if (type === 'section') {
                    targetContainer = blockElement.querySelector('.container') || blockElement;
                } else if (type === 'columns') {
                    // Default to first column for now if dropping on generic "Columns" handle
                    // Actually better to forbid general drop or ask. 
                    // Let's drop into first column (safe fallback)
                    targetContainer = blockElement.querySelector('.col-md-9') || blockElement.querySelector('[class*="col"]') || blockElement;
                }
                targetContainer.appendChild(this.dragSource);
            } else if (action === 'before') {
                blockElement.parentNode.insertBefore(this.dragSource, blockElement);
            } else if (action === 'after') {
                blockElement.parentNode.insertBefore(this.dragSource, blockElement.nextSibling);
            }

            this.hasUnsavedChanges = true;
            this.toggleSaveButton(true);
            this.renderNavigator();
            // restore open state? TODO
        });

        container.appendChild(item);

        // Recurse if Container
        if (this.isContainer(type)) {
            if (type === 'section') {
                // Render children of the container div
                const contentDiv = blockElement.querySelector('.container');
                if (contentDiv) this.renderDomTree(contentDiv, container, depth + 1);
            } else if (type === 'columns') {
                // Pass columns wrapper
                blockElement.querySelectorAll(':scope > .row > [class*="col"]').forEach(colDiv => {
                    this.renderDomTree(colDiv, container, depth + 1);
                });
            } else {
                // Fallback for generic containers
                this.renderDomTree(blockElement, container, depth + 1);
            }
        }
    }

    getIconForType(type) {
        const icons = {
            'header': '<path d="M4 12h16M4 12V6a2 2 0 0 1 2-2h12a2 2 0 0 1 2 2v6"/><circle cx="12" cy="18" r="2"/>',
            'paragraph': '<path d="M4 6h16M4 12h16M4 18h10"/>',
            'image': '<rect width="18" height="18" x="3" y="3" rx="2" ry="2"/><circle cx="9" cy="9" r="2"/><path d="m21 15-3.086-3.086a2 2 0 0 0-2.828 0L6 21"/>',
            'list': '<path d="M8 6h13M8 12h13M8 18h13M3 6h.01M3 12h.01M3 18h.01"/>',
            'section': '<rect width="18" height="18" x="3" y="3" rx="2"/><path d="M3 9h18M9 21V9"/>',
            'button': '<rect width="16" height="10" x="4" y="7" rx="2"/><line x1="8" y1="12" x2="16" y2="12"/>',
            'columns': '<rect width="18" height="18" x="3" y="3" rx="2"/><path d="M12 3v18"/>',
            'feed': '<path d="M4 11a9 9 0 0 1 9 9"/><path d="M4 4a16 16 0 0 1 16 16"/><circle cx="5" cy="19" r="1"/>',
            'game': '<path d="M12 2a10 10 0 1 0 10 10 10.011 10.011 0 0 0-10-10zm0 14a4 4 0 1 1 4-4 4.005 4.005 0 0 1-4 4zm0-6a2 2 0 1 0 2 2 2.002 2.002 0 0 0-2-2z"/>',
            'design': '<path d="M12 2a10 10 0 1 0 10 10 10.011 10.011 0 0 0-10-10zm0 14a4 4 0 1 1 4-4 4.005 4.005 0 0 1-4 4zm0-6a2 2 0 1 0 2 2 2.002 2.002 0 0 0-2-2z"/>',
            'style': '<path d="M12 2.69l5.66 5.66a8 8 0 1 1-11.31 0z"/>',
            'default': '<circle cx="12" cy="12" r="1"/>'
        };
        return `<svg viewBox="0 0 24 24" width="14" height="14" stroke="currentColor" stroke-width="2" fill="none" stroke-linecap="round" stroke-linejoin="round">${icons[type] || icons['default']}</svg>`;
    }

    // Find direct child components (skipping generic wrappers)
    parseChildren(element) {
        const blocks = [];
        Array.from(element.children).forEach(child => {
            if (child.hasAttribute('data-cms-component')) {
                // It is a component
                const type = child.getAttribute('data-cms-component');
                let props = {};
                try { props = JSON.parse(child.getAttribute('data-cms-props') || '{}'); } catch (e) { }

                const block = { type, ...props };

                // Recurse key types
                if (type === 'section') {
                    block.content = this.parseChildren(child); // Usually Wrapper -> Section -> Container -> Blocks
                    // Actually, for a 'section' block in DOM: <section data-cms..><div container> [BLOCKS] </div></section>
                    // parseChildren(child) scans <section>'s children (div.container).
                    // div.container has no data-cms, so it recurses.
                } else if (type === 'columns') {
                    // Handle columns logic (row -> cols)
                    // Similar to parseDOMBranch logic above, but specifically for this node
                    const cols = [];
                    child.querySelectorAll(':scope > .row > [class*="col"]').forEach(colDiv => {
                        cols.push({
                            width: colDiv.className,
                            content: this.parseChildren(colDiv)
                        });
                    });
                    if (cols.length === 0) {
                        // Fallback: maybe direct content?
                        // block.content = this.parseChildren(child); 
                    } else {
                        block.columns = cols;
                    }
                }

                blocks.push(block);
            } else {
                // Not a component, scan deeper (merge results)
                blocks.push(...this.parseChildren(child));
            }
        });
        return blocks;
    }

    renderSettings() {
        if (!window.ArticleMeta) return;
        const meta = window.ArticleMeta;

        this.settingsView.innerHTML = `
            < div class="aw-editor-input-group" >
                <label class="aw-editor-label">Article Title</label>
                <input type="text" class="aw-editor-input" id="meta-title" value="${meta.title || ''}">
            </div>
            <div class="aw-editor-input-group">
                <label class="aw-editor-label">URL Slug</label>
                <input type="text" class="aw-editor-input" id="meta-slug" value="${meta.slug || ''}">
            </div>
            <div class="aw-editor-input-group">
                <label class="aw-editor-label">Description (SEO)</label>
                <textarea class="aw-editor-textarea" id="meta-desc" rows="3">${meta.description || ''}</textarea>
            </div>
            <div class="aw-settings-checkbox-group">
                <label class="aw-editor-label" style="margin:0;cursor:pointer;" for="meta-public">Publicly Visible</label>
                <div class="aw-checkbox-wrapper">
                    <input type="checkbox" id="meta-public" ${meta.is_public ? 'checked' : ''}>
                </div>
            </div>
             <p class="aw-settings-hint">
                Changes here are saved automatically when you click the main "Save Changes" button below.
            </p>
        `;

        // Bind Events
        const titleInput = this.settingsView.querySelector('#meta-title');
        titleInput.addEventListener('input', (e) => {
            meta.title = e.target.value;
            // Live Update H1
            const h1 = document.querySelector('.banner h1');
            if (h1) h1.textContent = meta.title;
            this.hasUnsavedChanges = true;
            this.toggleSaveButton(true);
        });

        this.settingsView.querySelector('#meta-slug').addEventListener('input', (e) => {
            meta.slug = e.target.value;
            this.hasUnsavedChanges = true;
            this.toggleSaveButton(true);
        });

        this.settingsView.querySelector('#meta-desc').addEventListener('input', (e) => {
            meta.description = e.target.value;
            this.hasUnsavedChanges = true;
            this.toggleSaveButton(true);
        });

        this.settingsView.querySelector('#meta-public').addEventListener('change', (e) => {
            meta.is_public = e.target.checked;
            this.hasUnsavedChanges = true;
            this.toggleSaveButton(true);
        });
    }

    async saveArticle() {
        if (this.isSaving) return;
        this.isSaving = true;
        this.saveBtn.textContent = 'Saving...';
        this.saveBtn.disabled = true;

        try {
            const articleId = this.articleId || document.querySelector('.post-page').dataset.articleId;
            const meta = window.ArticleMeta; // Ensure meta is accessible here

            // 1. Save Content
            const blocks = this.getBlocksFromDOM();
            const contentRes = await fetch(`/ wysiwyg / save`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                },
                body: JSON.stringify({
                    article_id: articleId,
                    blocks: blocks,
                    lang: document.documentElement.lang || 'en'
                })
            });

            if (!contentRes.ok) throw new Error('Failed to save content');

            // 2. Save Meta (if changed)
            if (meta.title || meta.slug) {
                const metaRes = await fetch('/wysiwyg/update-meta', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                    },
                    body: JSON.stringify({
                        article_id: articleId,
                        title: meta.title,
                        slug: meta.slug,
                        description: meta.description,
                        is_public: meta.is_public
                    })
                });

                if (!metaRes.ok) throw new Error('Failed to save metadata');

                // Update URL if slug changed
                if (meta.slug) {
                    const newUrl = `/ articles / ${meta.slug} `;
                    if (window.location.pathname !== newUrl) {
                        window.history.replaceState(null, '', newUrl);
                    }
                }
            }

            this.hasUnsavedChanges = false;
            this.setStatus('saved');
            this.saveBtn.textContent = 'Saved!';
            setTimeout(() => {
                this.saveBtn.textContent = '💾 Save';
                this.saveBtn.disabled = true;
            }, 2000);

        } catch (err) {
            console.error('Save Error:', err);
            this.saveBtn.textContent = 'Error';
            alert('Failed to save article. Check console.');
        } finally {
            this.isSaving = false;
        }
    }

    changeBlockType(newType) {
        if (!this.activeElement) return;

        // 1. Update DOM Attribute
        this.activeElement.setAttribute('data-cms-component', newType);

        // 2. Adjust props for new type defaults if needed
        // For simple text blocks, 'content' is shared.
        // If switching to 'tip', ensure 'type' is set. 
        if (newType === 'tip' && !this.activeProps.type) {
            this.activeProps.type = 'info';
        }
        // If switching to 'code', ensure 'language'
        if (newType === 'code' && !this.activeProps.language) {
            this.activeProps.language = 'html';
        }

        // 3. Force Re-render via Backend
        // We reuse updateBlock but pass a dummy key to bypass property check
        this.updateBlock('init', this.activeProps);

        // 4. Update Form UI to reflect new type's fields
        setTimeout(() => this.renderForm(), 100);
    }

    renderSettings() {
        this.settingsView.innerHTML = '';
        const container = document.createElement('div');
        container.style.cssText = 'display:flex;flex-direction:column;gap:20px;padding-bottom:40px;';

        // 1. Theme Configuration
        const themeSection = document.createElement('div');
        themeSection.innerHTML = '<h4 class="aw-editor-label" style="margin-bottom:12px;border-bottom:1px solid #e2e8f0;padding-bottom:4px;">Theme & Appearance</h4>';

        // Base Theme (v0, v1, v2)
        const themeGroup = document.createElement('div');
        themeGroup.className = 'aw-editor-input-group';
        themeGroup.innerHTML = '<label class="aw-editor-label">Base Layout</label>';
        const themeSelect = document.createElement('select');
        themeSelect.className = 'aw-editor-input';
        ['v0', 'v1', 'v2'].forEach(t => {
            const opt = document.createElement('option');
            opt.value = t;
            opt.innerText = `Theme ${t.toUpperCase()} `;
            // Simple check: read from localStorage or data attribute on body
            const current = localStorage.getItem('baseTheme') || 'v0';
            if (current === t) opt.selected = true;
            themeSelect.appendChild(opt);
        });
        themeSelect.addEventListener('change', (e) => {
            if (window.switchBaseTheme) window.switchBaseTheme(e.target.value);
        });
        themeGroup.appendChild(themeSelect);
        themeSection.appendChild(themeGroup);

        // Color Scheme (Light/Dark)
        const colorGroup = document.createElement('div');
        colorGroup.className = 'aw-editor-input-group';
        colorGroup.style.display = 'flex';
        colorGroup.style.justifyContent = 'space-between';
        colorGroup.style.alignItems = 'center';
        colorGroup.innerHTML = '<label class="aw-editor-label" style="margin:0">Dark Mode</label>';
        const toggleBtn = document.createElement('button');
        toggleBtn.innerText = 'Toggle';
        toggleBtn.className = 'aw-editor-input';
        toggleBtn.style.width = 'auto';
        toggleBtn.onclick = () => {
            if (window.switchColorScheme) window.switchColorScheme();
        };
        colorGroup.appendChild(toggleBtn);
        themeSection.appendChild(colorGroup);

        container.appendChild(themeSection);

        // 2. Global SEO
        const seoSection = document.createElement('div');
        seoSection.innerHTML = '<h4 class="aw-editor-label" style="margin-bottom:12px;border-bottom:1px solid #e2e8f0;padding-bottom:4px;">Global SEO</h4>';

        // Site Name
        const nameGroup = document.createElement('div');
        nameGroup.className = 'aw-editor-input-group';
        nameGroup.innerHTML = '<label class="aw-editor-label">Site Name</label>';
        const nameInput = document.createElement('input');
        nameInput.className = 'aw-editor-input';
        nameInput.value = document.title; // Initial guess
        nameInput.placeholder = 'My Awesome Site';
        nameInput.addEventListener('change', async (e) => {
            // Save to backend via fetch
            await this.saveSetting('site_name', e.target.value);
            document.title = e.target.value; // Optimistic update
        });
        nameGroup.appendChild(nameInput);
        seoSection.appendChild(nameGroup);

        // Site Description
        const descGroup = document.createElement('div');
        descGroup.className = 'aw-editor-input-group';
        descGroup.innerHTML = '<label class="aw-editor-label">Site Description</label>';
        const descInput = document.createElement('textarea');
        descInput.className = 'aw-editor-textarea';
        const metaDesc = document.querySelector('meta[name="description"]');
        descInput.value = metaDesc ? metaDesc.content : '';
        descInput.addEventListener('change', async (e) => {
            await this.saveSetting('site_description', e.target.value);
        });
        descGroup.appendChild(descInput);
        seoSection.appendChild(descGroup);

        container.appendChild(seoSection);

        // 3. Actions (Export)
        const actionsSection = document.createElement('div');
        actionsSection.innerHTML = '<h4 class="aw-editor-label" style="margin-bottom:12px;border-bottom:1px solid #e2e8f0;padding-bottom:4px;">Actions</h4>';

        const exportBtn = document.createElement('button');
        exportBtn.className = 'aw-save-btn btn'; // reuse save btn style
        exportBtn.style.display = 'block';
        exportBtn.style.width = '100%';
        exportBtn.style.textAlign = 'center';
        exportBtn.style.marginTop = '8px';
        exportBtn.style.background = '#10b981'; // Green
        exportBtn.innerText = '⚡ Export Site (Zip)';
        exportBtn.onclick = () => {
            const form = document.createElement('form');
            form.method = 'POST';
            form.action = '/admin/static/export'; // Direct submit to download
            const csrf = document.createElement('input');
            csrf.type = 'hidden';
            csrf.name = '_token';
            csrf.value = this.csrfToken;
            form.appendChild(csrf);
            document.body.appendChild(form);
            form.submit();
        };
        actionsSection.appendChild(exportBtn);

        container.appendChild(actionsSection);

        this.settingsView.appendChild(container);
    }

    async saveSetting(key, value) {
        try {
            await fetch('/htmx/settings', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': this.csrfToken
                },
                body: JSON.stringify({ [key]: value })
            });
            // Show toast?
        } catch (e) {
            console.error('Failed to save setting', e);
            alert('Failed to save setting');
        }
    }

    // --- Design Block Integration ---

    initDesignBlocks() {
        // Find all design blocks and mount them
        document.querySelectorAll('[data-cms-component="design"]').forEach(el => {
            this.mountDesignBlock(el);
        });
    }

    mountDesignBlock(el) {
        // Avoid double mount
        if (el.dataset.immuneMounted) return;

        const props = JSON.parse(el.getAttribute('data-cms-props') || '{}');
        const designBlock = new DesignBlock(el, props);
        designBlock.mount();

        el.dataset.immuneMounted = 'true';
        el._immuneBlock = designBlock; // Store reference for toolbar control

        // Listen for updates from the block
        el.addEventListener('block:update', (e) => {
            const { key, value } = e.detail;
            // Update internal props logic
            // We need to verify if this is the active element to trigger UI updates, 
            // but for data attribute update we can do it directly.

            // Update attribute
            let currentProps = JSON.parse(el.getAttribute('data-cms-props') || '{}');
            currentProps[key] = value;
            el.setAttribute('data-cms-props', JSON.stringify(currentProps));

            // If active, update activeProps
            if (this.activeElement === el) {
                this.activeProps[key] = value;
                this.hasUnsavedChanges = true;
                this.toggleSaveButton(true);
            } else {
                // Even if not active, we have unsaved changes in the DOM
                this.hasUnsavedChanges = true;
                this.toggleSaveButton(true);
            }
        });
    }

    // --- Style Block Integration ---

    initStyleBlocks() {
        // Find all style blocks and mount them
        document.querySelectorAll('[data-cms-component="style"]').forEach(el => {
            this.mountStyleBlock(el);
        });
    }

    mountStyleBlock(el) {
        // Avoid double mount
        if (el.dataset.immuneMounted) return;

        const props = JSON.parse(el.getAttribute('data-cms-props') || '{}');
        const styleBlock = new StyleBlock(el, props);
        styleBlock.mount();

        el.dataset.immuneMounted = 'true';

        // Listen for updates from the block
        el.addEventListener('block:update', (e) => {
            const { key, value } = e.detail;

            // Update attribute
            let currentProps = JSON.parse(el.getAttribute('data-cms-props') || '{}');
            currentProps[key] = value;
            el.setAttribute('data-cms-props', JSON.stringify(currentProps));

            // If active, update activeProps
            if (this.activeElement === el) {
                this.activeProps[key] = value;
                this.hasUnsavedChanges = true;
                this.toggleSaveButton(true);
            } else {
                // Even if not active, we have unsaved changes in the DOM
                this.hasUnsavedChanges = true;
                this.toggleSaveButton(true);
            }
        });
    }
}

// Bootstrap
// Bootstrap logic compatible with HTMX and direct loads
const bootstrapVisualEditor = () => {
    if (!window.ImmuneVisualEditor) {
        window.ImmuneVisualEditor = new VisualEditor();
        console.log('Visual Editor Initialized');
    }
};

// Always listen for the standard event (covers Refresh/Interactive)
document.addEventListener('DOMContentLoaded', bootstrapVisualEditor);

// Listen for HTMX events (covers Navigation)
document.addEventListener('htmx:afterSwap', bootstrapVisualEditor);
document.addEventListener('htmx:historyRestore', bootstrapVisualEditor);

// Only run immediately if we are 100% sure we missed the event (Lazy Load / HTMX Injection)
if (document.readyState === 'complete') {
    bootstrapVisualEditor();
}

