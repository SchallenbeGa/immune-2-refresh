/**
 * Easy Form Editor Logic
 * Handles CKEditor, Visual Editor sync, Tabs, and Chat
 */

export function initEasyForm() {
    console.log('Easy Form Editor Initialized');

    // Make functions globally available for inline onclick handlers (legacy support)
    window.transmit = transmit;
    window.togglePopup = togglePopup;
    window.exportContent = exportContent;
    window.importContent = importContent;
    window.openTab = openTab;
    window.toggleLeftSidebar = toggleLeftSidebar;
    window.copyArticle = copyArticle;
    window.resetDraft = resetDraft;

    // Initialize Global Vars if not set
    if (!window.currentLang) window.currentLang = 'en';
    if (!window.translations) window.translations = {};

    setupLanguageSwitcher();
    setupDraftRestoration();
    setupChatManager();
    setupSidebarToggle();
}

// ---------------------------------------------------------
// Language Switcher
// ---------------------------------------------------------
function setupLanguageSwitcher() {
    const languageSelect = document.getElementById('language_select');
    if (!languageSelect) return;

    languageSelect.addEventListener('change', function () {
        // Save current content
        if (window.translations) {
            if (!window.translations['title']) window.translations['title'] = {};
            if (!window.translations['description']) window.translations['description'] = {};
            if (!window.translations['body']) window.translations['body'] = {};

            window.translations['title'][window.currentLang] = document.getElementById('title').value;
            window.translations['description'][window.currentLang] = document.getElementById('description').value;
            if (window.ckeditorInstance) {
                window.translations['body'][window.currentLang] = window.ckeditorInstance.getData();
            }
        }

        // Switch language
        window.currentLang = this.value;
        console.log("Switched to:", window.currentLang);

        document.getElementById('title').value = window.translations['title'][window.currentLang] ?? window.translations['title']['en'] ?? '';
        document.getElementById('description').value = window.translations['description'][window.currentLang] ?? window.translations['description']['en'] ?? '';
        if (window.ckeditorInstance) {
            window.ckeditorInstance.setData(window.translations['body'][window.currentLang] ?? window.translations['body']['en'] ?? '');
        }
    });
}

// ---------------------------------------------------------
// CKEditor Setup
// ---------------------------------------------------------
function CustomCmsBlock(editor) {
    editor.model.schema.register('cmsBlock', {
        isObject: true,
        allowWhere: '$block',
        allowContentOf: '$block',
        allowAttributes: ['data-cms-component', 'data-cms-props', 'class', 'style', 'contenteditable']
    });

    // Upcast: HTML -> Model
    editor.conversion.for('upcast').elementToElement({
        view: {
            name: 'div',
            attributes: { 'data-cms-component': /.+/ }
        },
        model: (viewElement, { writer: modelWriter }) => {
            return modelWriter.createElement('cmsBlock', {
                'data-cms-component': viewElement.getAttribute('data-cms-component'),
                'data-cms-props': viewElement.getAttribute('data-cms-props'),
                'class': viewElement.getAttribute('class'),
                'style': viewElement.getAttribute('style'),
                'contenteditable': 'false'
            });
        }
    });

    // Data Downcast: Model -> HTML output
    editor.conversion.for('dataDowncast').elementToElement({
        model: 'cmsBlock',
        view: (modelElement, { writer: viewWriter }) => {
            return viewWriter.createContainerElement('div', {
                'data-cms-component': modelElement.getAttribute('data-cms-component'),
                'data-cms-props': modelElement.getAttribute('data-cms-props'),
                'class': modelElement.getAttribute('class'),
                'style': modelElement.getAttribute('style'),
                'contenteditable': 'false'
            });
        }
    });

    // Editing Downcast: Model -> Visual Editor view
    editor.conversion.for('editingDowncast').elementToElement({
        model: 'cmsBlock',
        view: (modelElement, { writer: viewWriter }) => {
            const componentType = modelElement.getAttribute('data-cms-component');
            const div = viewWriter.createContainerElement('div', {
                'data-cms-component': componentType,
                'data-cms-props': modelElement.getAttribute('data-cms-props'),
                'class': modelElement.getAttribute('class'),
                'style': modelElement.getAttribute('style'),
                'contenteditable': 'false'
            });

            if (componentType === 'design') {
                const inner = viewWriter.createRawElement('div', { class: 'immune-design-placeholder' }, function (domElement) {
                    domElement.innerHTML = '<span style="color:#94a3b8;font-weight:500;">Canvas (Design Block)</span>';
                });
                viewWriter.insert(viewWriter.createPositionAt(div, 0), inner);
            } else if (componentType === 'style') {
                const inner = viewWriter.createRawElement('div', { class: 'immune-style-placeholder', style: 'background:#f8fafc;border:1px dashed #cbd5e1;padding:8px;border-radius:4px;' }, function (domElement) {
                    domElement.innerHTML = '<span style="color:#64748b;font-weight:500;">🎨 Style Block (CSS)</span>';
                });
                viewWriter.insert(viewWriter.createPositionAt(div, 0), inner);
            }
            return div;
        }
    });
}

function initCKEditor() {
    const editorElement = document.querySelector('#ckeditor-editor');
    if (!editorElement) {
        console.warn('CKEditor: No #ckeditor-editor element found');
        return;
    }

    // Destroy existing
    if (typeof window.ckeditorInstance !== 'undefined' && window.ckeditorInstance) {
        try {
            window.ckeditorInstance.destroy();
            window.ckeditorInstance = null;
        } catch (e) {
            console.warn('CKEditor: Error destroying instance', e);
        }
    }

    if (typeof ClassicEditor === 'undefined') {
        // Retry if loaded via script injection
        setTimeout(initCKEditor, 100);
        return;
    }

    ClassicEditor
        .create(editorElement, {
            extraPlugins: [CustomCmsBlock],
            toolbar: [
                'heading', '|',
                'bold', 'italic', 'link', 'blockQuote', 'codeBlock', '|',
                'numberedList', 'bulletedList', '|',
                'insertTable', 'imageUpload', 'mediaEmbed', 'htmlEmbed', '|',
                'undo', 'redo'
            ],
            ckfinder: {
                // Rely on global csrf token if needed, or pass it via data attribute
                uploadUrl: '/upload-image'
            },
            htmlSupport: {
                allow: [
                    { name: 'style', attributes: true, classes: true, styles: true },
                    { name: 'div', attributes: true, classes: true, styles: true },
                    { name: 'iframe', attributes: true, classes: true, styles: true },
                    { name: /.*/, attributes: true, classes: true, styles: true }
                ]
            },
            htmlEmbed: { showPreviews: true }
        })
        .then(editor => {
            window.ckeditorInstance = editor;

            // Theming
            editor.editing.view.change(writer => {
                writer.setStyle(
                    { 'background-color': 'var(--color-bg)', 'color': 'var(--color-fg)' },
                    editor.editing.view.document.getRoot()
                );
            });

            // Content Sync
            editor.model.document.on('change:data', () => {
                const data = editor.getData();
                const contentField = document.getElementById("contentField");
                if (contentField) contentField.value = data;
            });

            // Restore Draft if new article
            // Note: we check for a distinct flag or absence of article ID
            // Ideally passing "isNew" flag from Blade would be better.
            // For now, checking if #ckeditor-editor is empty might be risky.
            // Relying on localStorage draft logic from original code.
            const draft = localStorage.getItem("draftContent");
            if (draft && (!editorElement.value || editorElement.value.trim() === '')) {
                editor.setData(draft);
                const contentField = document.getElementById("contentField");
                if (contentField) contentField.value = draft;
            }
        })
        .catch(error => {
            console.error('CKEditor initialization failed:', error);
        });
}

// ---------------------------------------------------------
// Tab Logic & Visual Editor Sync
// ---------------------------------------------------------
async function openTab(evt, tabName) {
    if (evt) evt.preventDefault();

    // 1. LEAVING Visual Tab -> Update CKEditor
    const visualTab = document.getElementById('visual_tab');
    const isLeavingVisual = (visualTab && visualTab.style.display !== 'none' && tabName !== 'visual_tab');

    if (isLeavingVisual && window.ImmuneVisualEditor && window.ImmuneVisualEditor.enabled) {
        console.log("Syncing Visual -> CK...");
        const blocks = window.ImmuneVisualEditor.getBlocksFromDOM();
        try {
            const token = document.querySelector('meta[name="csrf-token"]').content;
            const res = await fetch('/wysiwyg/render-full', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': token },
                body: JSON.stringify({ blocks: blocks })
            });
            const data = await res.json();
            if (window.ckeditorInstance) {
                window.ckeditorInstance.setData(data.html);
            }
        } catch (e) { console.error("Sync to CK failed", e); }
    }

    // 2. UI Switch
    const tabcontent = document.getElementsByClassName("tabcontent");
    for (let i = 0; i < tabcontent.length; i++) tabcontent[i].style.display = "none";

    const tablinks = document.getElementsByClassName("tablinks");
    for (let i = 0; i < tablinks.length; i++) tablinks[i].className = tablinks[i].className.replace(" active", "");

    const targetTab = document.getElementById(tabName);
    if (targetTab) targetTab.style.display = "block";

    if (evt && evt.currentTarget) evt.currentTarget.className += " active";

    // 3. ENTERING Visual Tab -> Update Visual Editor
    if (tabName === 'visual_tab') {
        if (window.ckeditorInstance) {
            console.log("Syncing CK -> Visual...");
            const html = window.ckeditorInstance.getData();
            try {
                const token = document.querySelector('meta[name="csrf-token"]').content;
                const res = await fetch('/wysiwyg/parse-html', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': token },
                    body: JSON.stringify({ html: html })
                });
                const data = await res.json();

                const wrapper = document.querySelector('#visual_tab .aw-wrapper');
                if (wrapper) {
                    // Empty state check
                    const tempDiv = document.createElement('div');
                    tempDiv.innerHTML = data.html;
                    const textContent = tempDiv.textContent.trim();
                    const hasImages = tempDiv.querySelector('img, video, iframe, .immune-design-block');

                    if (!textContent && !hasImages && (!tempDiv.children.length || (tempDiv.children.length === 1 && tempDiv.children[0].tagName === 'P'))) {
                        const placeholder = document.getElementById('aw-empty-placeholder-template');
                        wrapper.innerHTML = placeholder ? placeholder.innerHTML : data.html;
                    } else {
                        wrapper.innerHTML = data.html;
                    }

                    // Re-init Visual Editor
                    if (window.ImmuneVisualEditor) {
                        window.ImmuneVisualEditor.enable();
                        setTimeout(() => {
                            if (window.ImmuneVisualEditor.renderNavigator) window.ImmuneVisualEditor.renderNavigator();
                            if (window.ImmuneVisualEditor.initDesignBlocks) window.ImmuneVisualEditor.initDesignBlocks();
                        }, 50);
                    }
                }
            } catch (e) { console.error("Sync to Visual failed", e); }
        }

        if (window.ImmuneVisualEditor) {
            window.ImmuneVisualEditor.enable();
            const rightSidebar = document.getElementById('right_sidebar');
            if (rightSidebar) {
                rightSidebar.classList.remove('collapsed');
                if (window.updateEditorLayout) window.updateEditorLayout();
            }
        }
        const vBtn = document.getElementById('visual-toggle-btn');
        if (vBtn) vBtn.style.display = 'inline-block';
    } else {
        // Leaving Visual
        if (window.ImmuneVisualEditor && window.ImmuneVisualEditor.enabled) {
            window.ImmuneVisualEditor.disable();
        }
        const rightSidebar = document.getElementById('right_sidebar');
        if (rightSidebar) {
            rightSidebar.classList.add('collapsed');
            if (window.updateEditorLayout) window.updateEditorLayout();
        }
        const vBtn = document.getElementById('visual-toggle-btn');
        if (vBtn) vBtn.style.display = 'none';
    }
}

// ---------------------------------------------------------
// Layout Helpers
// ---------------------------------------------------------
function toggleLeftSidebar() {
    const sidebar = document.getElementById('sidebar');
    if (sidebar) {
        sidebar.classList.toggle('collapsed');
        
        // Handle mobile state explicitly if transform is used by CSS
        if (window.innerWidth < 768) {
            if (sidebar.classList.contains('collapsed')) {
                sidebar.style.transform = 'translateX(-100%)';
            } else {
                sidebar.style.transform = 'translateX(0)';
            }
        }
        
        window.updateEditorLayout();
    }
}

function setupSidebarToggle() {
    const toggleBtn = document.getElementById('sidebar-toggle-btn');
    if (toggleBtn) {
        toggleBtn.addEventListener('click', (e) => {
            e.preventDefault();
            toggleLeftSidebar();
        });
    }

    // Close on click outside for mobile
    document.addEventListener('click', (e) => {
        if (window.innerWidth < 768) {
            const sidebar = document.getElementById('sidebar');
            const toggleBtn = document.getElementById('sidebar-toggle-btn');
            if (sidebar && !sidebar.classList.contains('collapsed') && 
                !sidebar.contains(e.target) && !toggleBtn.contains(e.target)) {
                toggleLeftSidebar();
            }
        }
    });
}

window.updateEditorLayout = function () {
    const sidebar = document.getElementById('sidebar');
    const leftBtn = document.querySelector('button[title="Toggle App Sidebar"]');
    if (sidebar && leftBtn) {
        const isLeftVisible = !sidebar.classList.contains('collapsed');
        leftBtn.innerHTML = isLeftVisible ? '⬅️' : '➡️';
    }
}

// ---------------------------------------------------------
// Chat & Popup
// ---------------------------------------------------------
function togglePopup(event) {
    if (event) event.stopPropagation();
    const container = document.getElementById("popupContainer");
    const chatControl = document.getElementById("chat_control");

    if (container) container.classList.toggle("hidden");

    if (container && !container.classList.contains("hidden") && chatControl) {
        chatControl.classList.remove("hidden");
    }
}

function setupChatManager() {
    // Wait for DOM
    document.addEventListener('DOMContentLoaded', () => {
        if (typeof Immune !== 'undefined' && Immune.chat) {
            Immune.chat.init({
                input: '#user_query',
                sendBtn: '#sndCht',
                chatList: '#text_chat',
                scrollContainer: '#text_chat'
            });
            console.log('✅ ChatManager initialized for editor popup');

            // Apply to Article Listener
            if (Immune.bus) {
                Immune.bus.on('net:responseEnd', (data) => {
                    const chatList = document.getElementById('text_chat');
                    if (!chatList) return;

                    const lastBubble = chatList.querySelector('.assistant-msg:last-child .chat-bubble');
                    if (!lastBubble) return;

                    const contentEl = lastBubble.querySelector('[id^="resp-content-"]');
                    const responseText = contentEl ? contentEl.innerText : '';

                    let actionContainer = lastBubble.querySelector('.chat-actions');
                    if (!actionContainer) {
                        actionContainer = document.createElement('div');
                        actionContainer.className = 'chat-actions';
                        actionContainer.style.cssText = 'display:flex; gap:8px; margin-top:12px; padding-top:8px; border-top:1px solid var(--color-border, #e5e7eb);';

                        // Copy Button
                        const copyBtn = document.createElement('button');
                        copyBtn.className = 'btn btn-sm btn-outline-primary';
                        copyBtn.innerHTML = '<i class="bi bi-clipboard"></i> Copy';
                        copyBtn.onclick = () => {
                            navigator.clipboard.writeText(responseText);
                            copyBtn.innerHTML = '<i class="bi bi-check"></i> Copied';
                            setTimeout(() => copyBtn.innerHTML = '<i class="bi bi-clipboard"></i> Copy', 2000);
                        };

                        // Apply Button
                        const applyBtn = document.createElement('button');
                        applyBtn.className = 'btn btn-sm btn-primary';
                        applyBtn.innerHTML = '<i class="bi bi-magic"></i> Apply to Article';
                        applyBtn.onclick = async () => {
                            const htmlContent = contentEl ? contentEl.innerHTML : '';
                            if (window.ckeditorInstance) {
                                window.ckeditorInstance.setData(htmlContent);
                                const contentField = document.getElementById("contentField");
                                if (contentField) contentField.value = htmlContent;

                                // Sync visual if open
                                const visualTab = document.getElementById('visual_tab');
                                if (visualTab && visualTab.style.display !== 'none') {
                                    // Trigger sync (reuse openTab logic or extract it)
                                    // ideally trigger re-open tab to force sync
                                    openTab(null, 'visual_tab');
                                }
                            }
                        };

                        actionContainer.appendChild(copyBtn);
                        actionContainer.appendChild(applyBtn);
                        lastBubble.appendChild(actionContainer);
                    }
                });
            }
        }
    });
}

// ---------------------------------------------------------
// Misc Tools
// ---------------------------------------------------------
function transmit(event) {
    // Just a stub or triggers the popup
    togglePopup(event);
}

function resetDraft() {
    if (!window.ckeditorInstance) {
        alert("Editor not ready yet.");
        return;
    }
    const defaultTitle = "My New Article";
    const defaultDescription = "A short description goes here.";
    const defaultTags = "example, draft";
    const defaultSlug = "my-new-article";
    const defaultContent = "<h1>My New Article</h1><p>Start writing your amazing content here...</p>";

    window.ckeditorInstance.setData(defaultContent);
    document.getElementById("contentField").value = defaultContent;
    document.getElementById("title").value = defaultTitle;
    document.querySelector("input[name=description]").value = defaultDescription;
    document.querySelector("input[name=slug]").value = defaultSlug;
    document.querySelector("input[name=tags]").value = defaultTags;
}

function copyArticle() {
    if (!window.ckeditorInstance) {
        alert("Editor not ready yet.");
        return;
    }
    const copiedContent = window.ckeditorInstance.getData();
    if (copiedContent.trim() != "") {
        navigator.clipboard.writeText(copiedContent).then(() => {
            alert("Article content copied to clipboard!");
        }).catch(err => {
            console.error("Failed to copy content: ", err);
        });
    }
}

// Import/Export stubs (assumed global previously)
function exportContent() {
    console.log("Export triggered");
}
function importContent(event) {
    console.log("Import triggered", event);
}

function setupDraftRestoration() {
    window.addEventListener("load", () => {
        const draftTitle = localStorage.getItem("draftTitle");
        if (draftTitle && document.getElementById("title")) document.getElementById("title").value = draftTitle;
        const draftDescription = localStorage.getItem("draftDescription");
        if (draftDescription && document.querySelector('input[name=description]')) document.querySelector('input[name=description]').value = draftDescription;
        const draftTags = localStorage.getItem("draftTags");
        if (draftTags && document.querySelector('input[name=tags]')) document.querySelector('input[name=tags]').value = draftTags;
    });
}


// ---------------------------------------------------------
// Init Triggers
// ---------------------------------------------------------

// If CKEditor script is loaded, init immediately. Else load it.
export function loadCKEditor(assetUrl) {
    if (typeof ClassicEditor === 'undefined') {
        const script = document.createElement('script');
        script.src = assetUrl;
        script.onload = initCKEditor;
        document.head.appendChild(script);
    } else {
        initCKEditor();
    }
}

// HTMX Events
document.body.addEventListener('htmx:afterSwap', function (evt) {
    if (evt.target.id === 'app-body' || evt.target.querySelector('#ckeditor-editor')) {
        console.log('CKEditor: HTMX swap detected, reinitializing...');
        setTimeout(() => {
            if (typeof ClassicEditor !== 'undefined') initCKEditor();
        }, 50);
    }
});

// Auto-bootstrap
if (typeof window !== 'undefined') {
    const bootstrap = () => {
        if (document.getElementById('editor-form')) {
            initEasyForm();
            if (window.ckeditorUrl) {
                loadCKEditor(window.ckeditorUrl);
            }
        }
    };

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', bootstrap);
    } else {
        bootstrap();
    }
}
