@props(['enabled' => true])

@if($enabled)
    <style>
        .aw-editor-highlight {
            outline: 2px solid #3b82f6 !important;
            position: relative;
            cursor: pointer;
            z-index: 10;
            border-radius: 4px;
            transition: outline .1s ease;
        }

        .aw-editor-highlight::after {
            content: 'Edit ' attr(data-cms-component);
            position: absolute;
            top: -24px;
            right: 0;
            background: #3b82f6;
            color: white;
            font-size: 10px;
            padding: 2px 6px;
            border-radius: 4px;
            font-family: sans-serif;
            pointer-events: none;
            text-transform: uppercase;
            font-weight: bold;
        }

        /* Sidebar styles delegated to visual-editor.css */
    </style>

    <div id="aw-editor-sidebar" class="aw-editor-sidebar">
        <div id="aw-editor-tools" class="mb-4"></div>
        <h3 style="margin:0 0 12px;color:white;font-size:16px;">Edit Block</h3>
        <div id="aw-editor-form"></div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const sidebar = document.getElementById('aw-editor-sidebar');
            const formContainer = document.getElementById('aw-editor-form');
            let activeElement = null;
            let activeProps = {};

            // 1. Hover & Click Interactivity
            const interactify = (root) => {
                const components = root.querySelectorAll('[data-cms-component]');
                components.forEach(el => {
                    el.addEventListener('mouseover', (e) => {
                        e.stopPropagation();
                        el.classList.add('aw-editor-highlight');
                    });
                    el.addEventListener('mouseout', (e) => {
                        e.stopPropagation();
                        el.classList.remove('aw-editor-highlight');
                    });
                    el.addEventListener('click', (e) => {
                        e.stopPropagation();
                        e.preventDefault(); // Prevent link clicks during editing
                        openEditor(el);
                    });
                });
            };

            // 2. Open Editor Sidebar
            const openEditor = (el) => {
                activeElement = el;
                sidebar.classList.add('active');
                const propsJson = el.getAttribute('data-cms-props') || '{}';

                try {
                    activeProps = JSON.parse(propsJson);
                    renderForm(activeProps);
                } catch (err) {
                    console.error('Failed to parse props', err);
                }
            };

            // 3. Render Form Inputs
            const renderForm = (props) => {
                formContainer.innerHTML = '';

                Object.keys(props).forEach(key => {
                    const val = props[key];
                    const type = typeof val;

                    const group = document.createElement('div');
                    group.className = 'aw-editor-input-group';

                    const label = document.createElement('label');
                    label.className = 'aw-editor-label';
                    label.innerText = key;
                    group.appendChild(label);

                    let input;

                    if (type === 'string' && val.length > 60) {
                        input = document.createElement('textarea');
                        input.className = 'aw-editor-textarea';
                    } else if (type === 'number') {
                        input = document.createElement('input');
                        input.type = 'number';
                        input.className = 'aw-editor-input';
                    } else if (Array.isArray(val)) {
                        // Simplified array handling for demo (JSON string edit)
                        input = document.createElement('textarea');
                        input.className = 'aw-editor-textarea';
                        input.value = JSON.stringify(val);

                        input.addEventListener('change', (e) => {
                            try {
                                const parsed = JSON.parse(e.target.value);
                                updateBlock(key, parsed);
                            } catch (err) {
                                e.target.style.borderColor = 'red';
                            }
                        });
                        group.appendChild(input);
                        formContainer.appendChild(group);
                        return; // Custom handler for array, skip default below
                    } else {
                        input = document.createElement('input');
                        input.type = 'text';
                        input.className = 'aw-editor-input';
                    }

                    if (!input.value) input.value = val;

                    // Debounced Update
                    let timeout;
                    input.addEventListener('input', (e) => {
                        clearTimeout(timeout);
                        timeout = setTimeout(() => {
                            updateBlock(key, type === 'number' ? Number(e.target.value) : e.target.value);
                        }, 300);
                    });

                    group.appendChild(input);
                    formContainer.appendChild(group);
                });
            };

            // 4. Server-Side Render Preview
            const updateBlock = async (key, value) => {
                if (!activeElement) return;

                // Update local props state
                activeProps[key] = value;
                const componentType = activeElement.getAttribute('data-cms-component');

                try {
                    // Get CSRF Token
                    const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');

                    const response = await fetch('/editor/render-block', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': token,
                            'Accept': 'application/json'
                        },
                        body: JSON.stringify({
                            type: componentType,
                            props: activeProps
                        })
                    });

                    if (!response.ok) throw new Error('Render failed');

                    const data = await response.json();

                    // 5. DOM Swap (The Magic)
                    // Create a temp container to convert string to DOM
                    const temp = document.createElement('div');
                    temp.innerHTML = data.html;
                    const newElement = temp.firstElementChild;

                    if (newElement) {
                        activeElement.replaceWith(newElement);
                        activeElement = newElement; // Update reference

                        // Re-attach listeners to the new element
                        // In a production app, we'd use event delegation to avoid this
                        interactify(document.body);

                        // Keep the sidebar open and highlight active
                        activeElement.classList.add('aw-editor-highlight');
                        openEditor(activeElement); // Refresh props on element
                    }

                } catch (err) {
                    console.error('SSR Preview Error:', err);
                }
            };

            // Initialize
            interactify(document.body);

            // Watch for new elements (from existing observer logic or drag-drop)
            const observer = new MutationObserver((mutations) => {
                mutations.forEach((mutation) => {
                    if (mutation.addedNodes.length) {
                        interactify(document.body);
                    }
                });
            });
            observer.observe(document.body, { childList: true, subtree: true });

            // Close on escape
            document.addEventListener('keydown', (e) => {
                if (e.key === 'Escape') {
                    sidebar.classList.remove('active');
                    if (activeElement) activeElement.classList.remove('aw-editor-highlight');
                    activeElement = null;
                }
            });
        });
    </script>
@endif