import { Timeline } from './Timeline.js';
import { Canvas } from './Canvas.js';
import { Storyboard } from './Storyboard.js';

class VideoEditor {
    constructor() {
        this.config = window.VideoEditorConfig || {};
        this.state = {
            id: null,
            tracks: { video: [], audio: [], overlay: [], music: [] },
            duration: 0,
            currentTime: 0,
            isPlaying: false
        };

        this.timeline = new Timeline(this);
        this.canvas = new Canvas(this);
        this.storyboard = new Storyboard(this);

        this.viewMode = 'preview'; // 'preview' or 'storyboard'

        this.init();
    }

    async init() {
        console.log('VideoEditor: Initializing...');
        await this.loadProject();

        this.bindEvents();
        this.timeline.render();
        this.canvas.render();

        // Start loop
        this.loop();
    }

    async loadProject() {
        try {
            const res = await fetch(this.config.routes.load);
            const data = await res.json();

            if (data.error) {
                alert('Error loading project: ' + data.error);
                return;
            }

            this.state = {
                ...this.state,
                ...data,
                currentTime: 0,
                isPlaying: false
            };

            // Ensure tracks exist
            if (!this.state.tracks.video) this.state.tracks.video = [];
            if (!this.state.tracks.audio) this.state.tracks.audio = [];
            if (!this.state.tracks.overlay) this.state.tracks.overlay = [];
            if (!this.state.tracks.music) this.state.tracks.music = [];

            document.getElementById('project-title').innerText = data.title || 'Untitled Project';

            // Populate Assets sidebar (mock for now based on tracks)
            this.populateAssets();

            // Hide Loader
            const loader = document.getElementById('loader');
            if (loader) loader.classList.add('hidden');

            // Show Regenerate Button if article_id exists
            if (this.state.article_id) {
                const btn = document.getElementById('btn-regenerate');
                if (btn) btn.classList.remove('hidden');
            }

            console.log('Project Loaded', this.state);
        } catch (e) {
            console.error('Failed to load project', e);
            document.getElementById('project-title').innerText = 'Error Loading Project';
            const loader = document.getElementById('loader');
            if (loader) loader.classList.add('hidden');
        }
    }

    populateAssets() {
        const list = document.getElementById('assets-list');
        list.innerHTML = '';

        // Collect all unique sources
        const assets = [];
        // Helper to add unique
        const add = (src, type) => {
            if (src && !assets.find(a => a.src === src)) assets.push({ src, type });
        };

        this.state.tracks.video.forEach(c => add(c.src, c.type));
        this.state.tracks.audio.forEach(c => add(c.src, 'audio'));

        assets.forEach(asset => {
            const el = document.createElement('div');
            el.className = 'p-2 bg-gray-700 rounded mb-2 text-xs truncate cursor-pointer hover:bg-gray-600';
            el.innerText = asset.src ? asset.src.split('/').pop() : 'Unknown';
            el.draggable = true;
            el.ondragstart = (e) => {
                e.dataTransfer.setData('application/json', JSON.stringify(asset));
            };
            list.appendChild(el);
        });
    }

    bindEvents() {
        // Global Keyboard Shortcuts
        document.addEventListener('keydown', (e) => {
            if (e.code === 'Space' || e.key === ' ') {
                const active = document.activeElement;
                const isInput = active.tagName === 'INPUT' || active.tagName === 'TEXTAREA' || active.isContentEditable;

                if (!isInput) {
                    e.preventDefault(); // Prevent scroll
                    // Trigger the existing play button logic to keep UI in sync
                    const btn = document.getElementById('btn-play');
                    if (btn) btn.click();
                }
            }
        });

        // Playback Controls
        const playBtn = document.getElementById('btn-play');
        const iconPlay = document.getElementById('icon-play');
        const iconPause = document.getElementById('icon-pause');

        playBtn.onclick = () => {
            this.togglePlay();
            if (this.state.isPlaying) {
                iconPlay.classList.add('hidden');
                iconPause.classList.remove('hidden');
            } else {
                iconPlay.classList.remove('hidden');
                iconPause.classList.add('hidden');
            }
        };

        // Skip Controls
        document.getElementById('btn-skip-back').onclick = () => this.seek(this.state.currentTime - 5);
        document.getElementById('btn-skip-fwd').onclick = () => this.seek(this.state.currentTime + 5);
        document.getElementById('btn-restart').onclick = () => this.seek(0);

        // Seek Bar
        const seekBar = document.getElementById('seek-bar');
        seekBar.oninput = (e) => {
            // Pause while dragging? Optional. For now just seek.
            this.seek(parseFloat(e.target.value));
        };
        // Update max when metadata loaded (or in updateUI)

        // Save
        document.getElementById('btn-save').onclick = () => this.saveProject();

        // Export
        document.getElementById('btn-export').onclick = () => this.exportVideo();

        // VIEW TOGGLE
        const btnPreview = document.getElementById('view-preview');
        const btnStoryboard = document.getElementById('view-storyboard');
        const previewContainer = document.getElementById('preview-mode-container');
        const storyboardContainer = document.getElementById('storyboard-mode-container');
        const propsPanel = document.getElementById('properties-panel');

        const setView = (mode) => {
            this.viewMode = mode;
            if (mode === 'preview') {
                previewContainer.classList.remove('hidden');
                storyboardContainer.classList.add('hidden');
                // Styles
                btnPreview.className = 'px-3 py-1 rounded bg-gray-600 text-white font-bold transition-all';
                btnStoryboard.className = 'px-3 py-1 rounded text-gray-400 hover:text-white transition-all';
                propsPanel.classList.remove('hidden'); // Show props in preview
                propsPanel.style.display = 'flex';
            } else {
                previewContainer.classList.add('hidden');
                storyboardContainer.classList.remove('hidden');
                // Styles
                btnStoryboard.className = 'px-3 py-1 rounded bg-gray-600 text-white font-bold transition-all';
                btnPreview.className = 'px-3 py-1 rounded text-gray-400 hover:text-white transition-all';
                propsPanel.classList.add('hidden'); // Hide props in storyboard (inline editing)
                propsPanel.style.display = 'none';

                // Render Storyboard
                this.storyboard.render();
            }
        };


        btnPreview.onclick = () => setView('preview');
        btnStoryboard.onclick = () => setView('storyboard');

        // Regenerate Button Handling
        const btnRegenerate = document.getElementById('btn-regenerate');
        // Check if article_id exists in state (requires loading state first)
        // Move this logic to after loadProject, but here allow binding.
        btnRegenerate.onclick = () => this.handleRegenerate();

        // Add Text Button (Top of Sidebar)
        this.renderSidebarTools();
        this.renderTemplates();
    }

    async handleRegenerate() {
        if (!this.state.article_id) {
            alert('No article linked to this project.');
            return;
        }

        if (!confirm('Are you sure you want to regenerate the video? This will overwrite your current changes.')) {
            return;
        }

        // Show loading
        const loader = document.getElementById('loader');
        if (loader) {
            loader.classList.remove('hidden');
            loader.innerHTML = '<div class="text-white text-center"><div class="animate-spin rounded-full h-12 w-12 border-b-2 border-white mx-auto mb-4"></div><p>Regenerating Video from Article...</p><p class="text-xs text-gray-400 mt-2">This may take a minute.</p></div>';
        }

        try {
            // Call generate endpoint
            const res = await fetch(`/articles/${this.state.article_id}/video/generate?force=true`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                    'Accept': 'application/json'
                }
            });

            const data = await res.json();

            // It might return 'video_path' immediately OR 'status': processing
            // The existing controller returns JSON with progress if processing.

            if (data.status === 'processing') {
                this.pollRegeneration(this.state.article_id);
            } else if (data.success || data.video_path) {
                // Done immediately?
                window.location.reload();
            } else if (data.error) {
                alert('Error: ' + data.error);
                window.location.reload();
            }

        } catch (e) {
            console.error(e);
            alert('Failed to start regeneration');
            window.location.reload();
        }
    }

    async pollRegeneration(articleId) {
        // Poll every 3s
        // We need the request ID, but the controller doesn't return it in the initial JSON?
        // Wait, ArticleVideoController renderProgress returns: 
        // { 'status': 'processing', 'progress': ..., 'stage': ... }
        // BUT it doesn't seem to return the requestId in the JSON response?
        // Let's check ArticleVideoController.php again.

        // Controller line 260: return response()->json([ 'status' => 'processing', ... ]);
        // It misses the Request ID! We need to fix the controller to return 'request_id' too.
        // Or we can poll the article status endpoint? But that needs reqId.

        // Quick fix: The user has to wait.
        // Actually, if we don't have ID, we can't poll efficiently.
        // But wait, the controller logic creates a request. 
        // If I can't poll specific ID, maybe I can just retry the generate call?
        // If I call generate again, it finds the existing active request and returns progress.
        // So polling /generate is actually valid for this controller design!

        const poll = async () => {
            await new Promise(r => setTimeout(r, 3000));
            try {
                const res = await fetch(`/articles/${articleId}/video/generate?force=true`, { // force=true might restart? No, logic checks existing first.
                    // Wait, if I pass force=true, does it bypass existing request check?
                    // Controller: 
                    // $existingRequest = AiRequest::where(...)->first();
                    // if ($existingRequest) { return renderProgress... }
                    // So it CHECKS existing request BEFORE checking translation->video_path?
                    // No, checking code...
                    // 1. Check video_path (bypassed if force)
                    // 2. Check existing active request.
                    // So if I call with force=true again, it WILL find the existing request and return progress.
                    // YES.
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                        'Accept': 'application/json'
                    }
                });
                const data = await res.json();

                if (data.success || data.video_path) {
                    window.location.reload();
                } else if (data.status === 'processing') {
                    // Update loader text if possible
                    poll();
                } else {
                    // Error or done
                    window.location.reload();
                }
            } catch (e) {
                console.error(e);
                poll(); // retry
            }
        };
        poll();
    }



    renderTemplates() {
        // Find or create template section
        // Find or create template section
        // We look for the ASSETS header or the container it is in
        let sidebar = document.querySelector('aside .p-4.border-b');

        // If not found, try to find the specific ASSETS input or label
        if (!sidebar) {
            const labels = Array.from(document.querySelectorAll('aside label, aside h3, aside span'));
            const assetLabel = labels.find(el => el.innerText && el.innerText.includes('ASSETS'));
            if (assetLabel) {
                // Go up to the container
                sidebar = assetLabel.closest('.border-b') || assetLabel.parentElement.parentElement;
            }
        }

        if (!sidebar) sidebar = document.querySelector('aside > div > div'); // Fallback to first section
        if (!sidebar) {
            // Fallback to just aside or finding the assets container
            sidebar = document.querySelector('aside');
            // Try to find the section after the asset input
            const assetsFunc = Array.from(sidebar.querySelectorAll('div')).find(el => el.textContent.includes('ASSETS'));
            if (assetsFunc) sidebar = assetsFunc.parentElement;
        }

        if (!sidebar) {
            console.error('Sidebar not found for templates');
            return;
        }

        if (sidebar.querySelector('#templates-list')) return;

        const container = document.createElement('div');
        container.id = 'templates-list';
        container.className = 'mt-4 border-t border-gray-700 pt-4';

        const header = document.createElement('h3');
        header.className = 'text-xs font-semibold text-gray-400 uppercase tracking-wider mb-2';
        header.innerText = 'Templates';
        container.appendChild(header);

        const grid = document.createElement('div');
        grid.className = 'grid grid-cols-2 gap-2';

        const templates = [
            { label: 'Quote', icon: '❝', type: 'html', data: { diagram_type: 'quote', content: 'Life is good.', author: 'Anonymous' } },
            { label: 'Title', icon: 'TITLE', type: 'html', data: { diagram_type: 'title', title: 'The Future', subtitle: 'Is Now' } },
            { label: 'Chart', icon: '📊', type: 'html', data: { diagram_type: 'chart', title: 'Growth', value: '80%' } },
            { label: 'Social', icon: '❤️', type: 'html', data: { diagram_type: 'social', author: 'User Name', handle: 'username', content: 'This is a tweet.' } },
            { label: 'Code', icon: '</>', type: 'html', data: { diagram_type: 'code', code: 'print("Hello")' } },
            { label: 'Quiz', icon: '❓', type: 'html', data: { diagram_type: 'quiz', question: '2+2?', answer: '4' } },
            { label: 'News', icon: '📰', type: 'html', data: { diagram_type: 'newsroom', topic: 'BREAKING NEWS', headline: 'Main Headline Here', ticker_text: 'Live updates...', subtitle: 'Reporting live' } },
            { label: 'Docu', icon: '🎥', type: 'html', data: { diagram_type: 'documentary', title: 'The Event', text_html: 'A cinematic description of the event.' } },
            { label: 'Top List', icon: '🏆', type: 'html', data: { diagram_type: 'top_list', list_title: 'Top 5 Things', list_items_html: '<div class="list-item"><div class="rank-badge">1</div><div class="item-text">Item One</div></div>' } }
        ];

        templates.forEach(t => {
            const btn = document.createElement('button');
            btn.className = 'bg-gray-700 hover:bg-gray-600 text-xs py-2 rounded text-white flex flex-col items-center gap-1 cursor-grab';
            btn.innerHTML = `<span class="text-lg leading-none">${t.icon}</span><span>${t.label}</span>`;

            // Enable Drag
            btn.draggable = true;
            btn.ondragstart = (e) => {
                // Pass template data similarly to assets
                // We add a flag isTemplate to distinguish or just rely on type/data
                e.dataTransfer.setData('application/json', JSON.stringify({
                    type: t.type,
                    label: t.label,
                    text: t.label,
                    data: t.data,
                    src: '' // Empty for templates
                }));
            };

            btn.onclick = () => this.addTemplateClip(t);
            grid.appendChild(btn);
        });

        container.appendChild(grid);
        sidebar.appendChild(container);
    }

    renderSidebarTools() {
        const sidebar = document.querySelector('aside .p-4.border-b');
        // Clear existing tools if re-rendering (simple check)
        if (sidebar.querySelector('#btn-add-text')) return;

        const toolsDiv = document.createElement('div');
        toolsDiv.className = 'flex gap-2 mt-2';

        const btnAddText = document.createElement('button');
        btnAddText.id = 'btn-add-text';
        btnAddText.className = 'flex-1 bg-indigo-600 hover:bg-indigo-500 text-xs py-1 rounded text-white';
        btnAddText.innerText = '+ Text';
        btnAddText.onclick = () => this.addTextClip();
        toolsDiv.appendChild(btnAddText);

        sidebar.appendChild(toolsDiv);


        // TTS Section (Bottom of Sidebar)
        const assetContainer = document.querySelector('aside');
        const ttsDiv = document.createElement('div');
        ttsDiv.className = 'p-4 border-t border-gray-700';
        ttsDiv.innerHTML = `
            <h3 class="text-xs font-semibold text-gray-400 uppercase tracking-wider mb-2">Text to Speech</h3>
            <textarea id="tts-input" class="w-full bg-gray-900 border border-gray-700 rounded p-2 text-xs text-white mb-2" rows="3" placeholder="Enter text..."></textarea>
            <button id="btn-generate-tts" class="w-full bg-green-700 hover:bg-green-600 text-xs py-1 rounded text-white">Generate Audio</button>
            <div id="tts-status" class="text-xs text-gray-500 mt-1 hidden">Generating...</div>
        `;
        // Insert before the upload section (last child)
        assetContainer.insertBefore(ttsDiv, assetContainer.lastElementChild);

        document.getElementById('btn-generate-tts').onclick = () => this.generateTTS();
    }

    addTemplateClip(template) {
        const newClip = {
            id: 'clip_' + Date.now(),
            type: template.type,
            src: '', // Empty means pending generation
            start: this.state.currentTime,
            duration: 5,
            text: template.label,
            data: { ...template.data } // Copy data
        };

        if (!this.state.tracks.video) this.state.tracks.video = [];
        this.state.tracks.video.push(newClip);

        this.timeline.render();
        this.selectClip(newClip);
    }

    addTextClip() {
        const newClip = {
            id: 'clip_' + Date.now(),
            type: 'overlay',
            src: '',
            start: this.state.currentTime,
            duration: 5,
            text: 'New Text Layer'
        };

        if (!this.state.tracks.overlay) this.state.tracks.overlay = [];
        this.state.tracks.overlay.push(newClip);

        this.timeline.render();
        this.selectClip(newClip);
    }

    async generateTTS() {
        const input = document.getElementById('tts-input');
        const text = input.value.trim();
        if (!text) return alert('Please enter text');

        const status = document.getElementById('tts-status');
        const btn = document.getElementById('btn-generate-tts');

        btn.disabled = true;
        status.innerText = 'Initializing...';
        status.classList.remove('hidden');

        try {
            // 1. Start Generation
            const res = await fetch(this.config.routes.tts_gen, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': this.config.csrfToken },
                body: JSON.stringify({ text })
            });
            const data = await res.json();

            if (data.error) throw new Error(data.error);

            const reqId = data.requestId;

            // 2. Poll
            const poll = setInterval(async () => {
                const sRes = await fetch(this.config.routes.tts_status.replace(':id', reqId));
                const sData = await sRes.json();

                if (sData.status === 'completed') {
                    clearInterval(poll);
                    status.innerText = 'Done!';
                    btn.disabled = false;

                    // Add to assets
                    if (sData.url) {
                        this.addAsset(sData.url, 'audio');
                    } else {
                        status.innerText = 'Completed (No URL)';
                    }
                } else if (sData.status === 'failed') {
                    clearInterval(poll);
                    status.innerText = 'Failed';
                    btn.disabled = false;
                } else {
                    status.innerText = 'Generating... ' + (sData.progress || 0) + '%';
                }
            }, 2000);

        } catch (e) {
            console.error(e);
            status.innerText = 'Error';
            btn.disabled = false;
        }
    }

    addAsset(src, type) {
        // Add to list UI
        const list = document.getElementById('assets-list');
        const el = document.createElement('div');
        el.className = 'p-2 bg-gray-700 rounded mb-2 text-xs truncate cursor-pointer hover:bg-gray-600 border border-green-500'; // Highlight new
        el.innerText = 'TTS: ' + src.split('/').pop().substring(0, 10) + '...';
        el.draggable = true;
        el.ondragstart = (e) => {
            e.dataTransfer.setData('application/json', JSON.stringify({ src, type }));
        };
        list.prepend(el);
    }

    togglePlay() {
        this.state.isPlaying = !this.state.isPlaying;
        if (this.state.isPlaying) {
            this.lastFrameTime = performance.now();
        }
    }

    seek(time) {
        if (time < 0) time = 0;
        if (time > this.state.duration) time = this.state.duration;

        this.state.currentTime = time;
        this.updateUI();

        // If paused, we need to force render to show frame
        if (!this.state.isPlaying) {
            this.canvas.render();
        }
    }

    loop() {
        requestAnimationFrame(() => this.loop());

        if (this.state.isPlaying) {
            const now = performance.now();
            const dt = (now - this.lastFrameTime) / 1000;
            this.lastFrameTime = now;

            this.state.currentTime += dt;

            if (this.state.currentTime >= this.state.duration) {
                this.state.currentTime = 0; // Loop or stop
                // this.state.isPlaying = false; // Stop at end
            }

            this.updateUI();
        }
    }

    updateUI() {
        this.timeline.updateHead();
        this.canvas.render();

        const seekBar = document.getElementById('seek-bar');
        if (seekBar) {
            // Update max only if changed to avoid lag? 
            // Or just set it. 
            if (parseFloat(seekBar.max) !== this.state.duration) {
                seekBar.max = this.state.duration;
            }
            // Update value if not dragging... simple check: document.activeElement
            // But dragging 'input' range keeps it active.
            // If user is dragging we shouldn't overwrite?
            // Actually 'oninput' fires. If we overwrite value while dragging it glitches.
            // We can check if isPlaying. If playing, user likely not dragging furiously.
            // Or we check active element.
            if (document.activeElement !== seekBar) {
                seekBar.value = this.state.currentTime;
            }
        }

        // Update Time Display
        const fmt = (t) => {
            const m = Math.floor(t / 60).toString().padStart(2, '0');
            const s = Math.floor(t % 60).toString().padStart(2, '0');
            return `${m}:${s}`;
        };

        document.getElementById('time-display').innerText =
            `${fmt(this.state.currentTime)} / ${fmt(this.state.duration)}`;
    }

    async saveProject() {
        const btn = document.getElementById('btn-save');
        const originalText = btn.innerText;
        btn.innerText = 'Saving...';

        try {
            await fetch(this.config.routes.save, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': this.config.csrfToken
                },
                body: JSON.stringify({ state: this.state })
            });
            btn.innerText = 'Saved';
            setTimeout(() => btn.innerText = originalText, 2000);
        } catch (e) {
            console.error(e);
            btn.innerText = 'Error';
        }
    }

    async exportVideo() {
        if (!confirm('Start video rendering? This might take a while.')) return;

        // Auto save first
        await this.saveProject();

        const btn = document.getElementById('btn-export');
        const originalText = btn.innerText;
        btn.innerText = 'Rendering...';
        btn.disabled = true;

        try {
            const res = await fetch(this.config.routes.render, {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': this.config.csrfToken
                }
            });
            const data = await res.json();

            if (data.error) throw new Error(data.error);
            if (!data.requestId) throw new Error('No Request ID returned');

            const reqId = data.requestId;

            // Poll
            const poll = setInterval(async () => {
                try {
                    const sRes = await fetch(this.config.routes.render + '/status/' + reqId);
                    const sData = await sRes.json();

                    if (sData.status === 'completed') {
                        clearInterval(poll);
                        btn.innerText = 'Download Video';
                        btn.disabled = false;

                        if (sData.video_path) {
                            window.open(sData.video_path, '_blank');
                        } else {
                            alert('Render completed but no path returned?');
                        }

                        setTimeout(() => { btn.innerText = originalText; }, 5000);

                    } else if (sData.status === 'failed') {
                        clearInterval(poll);
                        btn.innerText = 'Failed';
                        btn.disabled = false;
                        alert('Render Failed: ' + (sData.error || 'Unknown'));
                    } else {
                        btn.innerText = 'Rendering... ' + (sData.progress || 0) + '%';
                    }
                } catch (pe) {
                    console.error('Poll error', pe);
                }
            }, 3000);

        } catch (e) {
            console.error(e);
            alert('Export failed: ' + e.message);
            btn.innerText = 'Error';
            btn.disabled = false;
        }
    }

    selectClip(clip) {
        this.state.selectedClip = clip;

        // Highlight in UI (Timeline)
        // A simple way is to re-render or toggle class. For optimization, just class.
        document.querySelectorAll('.timeline-track div').forEach(el => el.classList.remove('ring-2', 'ring-white'));
        // Find element? We'd need ID mapping, but for now full render update is safer MVP
        // or we rely on the click initiating from the element itself, so we can pass 'el' if we wanted.
        // Let's just update properties panel.

        this.populateProperties();

        // Show panel
        document.getElementById('properties-panel').classList.remove('hidden');
    }

    deleteSelectedClip() {
        if (!this.state.selectedClip) return;

        // Remove from tracks
        Object.keys(this.state.tracks).forEach(key => {
            this.state.tracks[key] = this.state.tracks[key].filter(c => c !== this.state.selectedClip);
        });

        this.state.selectedClip = null;
        document.getElementById('properties-panel').classList.add('hidden');
        this.timeline.render();
        this.timeline.recalcDuration();
    }

    populateProperties() {
        const panel = document.getElementById('properties-content');
        panel.innerHTML = '';

        const clip = this.state.selectedClip;
        if (!clip) return;

        const addField = (label, value, onChange, type = 'text') => {
            const div = document.createElement('div');
            div.className = 'flex flex-col gap-1';
            div.innerHTML = `<label class="text-xs text-gray-400">${label}</label>`;
            const input = document.createElement('input');
            input.type = type;
            input.className = 'bg-gray-700 border border-gray-600 rounded px-2 py-1 text-xs text-white';
            input.value = value;
            input.onchange = (e) => onChange(e.target.value);
            div.appendChild(input);
            panel.appendChild(div);
        };

        addField('Start (s)', clip.start, (v) => {
            clip.start = parseFloat(v);
            this.timeline.render();
        }, 'number');

        addField('Duration (s)', clip.duration, (v) => {
            clip.duration = parseFloat(v);
            this.timeline.render();
            this.timeline.recalcDuration();
        }, 'number');

        if (clip.text !== undefined) {
            addField('Text', clip.text, (v) => {
                clip.text = v;
                this.timeline.render(); // update text on clip
                this.canvas.render(); // update overlay
            });
        }

        // HTML Clip Data fields
        if (clip.data) {
            const keys = Object.keys(clip.data);
            if (keys.length > 0) {
                const dataHeader = document.createElement('h4');
                dataHeader.className = 'text-xs font-bold text-gray-300 mt-2 mb-1 uppercase';
                dataHeader.innerText = 'Template Variables';
                panel.appendChild(dataHeader);

                keys.forEach(key => {
                    // Simple heuristic for label
                    const label = key.replace(/_/g, ' ').replace(/\b\w/g, l => l.toUpperCase());
                    addField(label, clip.data[key], (v) => {
                        clip.data[key] = v;
                        // TODO: Call backend to regenerate HTML or use postMessage
                        // For now, visual feedback that it changed in state
                        console.log('Updated data:', key, v);
                    });
                });
            }
        }

        if (clip.volume !== undefined) {
            addField('Volume (0-1)', clip.volume, (v) => {
                clip.volume = parseFloat(v);
                // Update audio element if playing
                // (Canvas syncAudio handles it on next frame)
            }, 'number');
        }

        // Delete Button
        const delBtn = document.createElement('button');
        delBtn.className = 'mt-4 w-full bg-red-600 hover:bg-red-500 text-white py-1 rounded text-xs';
        delBtn.innerText = 'Delete Clip';
        delBtn.onclick = () => this.deleteSelectedClip();
        panel.appendChild(delBtn);

        // Regenerate Button (Only for HTML/Image visual clips)
        if (clip.type === 'html' || clip.type === 'image' || clip.type === 'video') {
            const regenBtn = document.createElement('button');
            regenBtn.id = 'btn-regen-clip';

            const isNew = !clip.src;
            const btnColor = isNew ? 'bg-blue-600 hover:bg-blue-500' : 'bg-orange-600 hover:bg-orange-500';
            const label = isNew ? 'Generate Visual' : 'Regenerate Visual';

            regenBtn.className = `mt-2 w-full ${btnColor} text-white py-1 rounded text-xs flex items-center justify-center gap-2`;
            regenBtn.innerHTML = `
                <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"></path></svg>
                ${label}
            `;
            regenBtn.onclick = () => this.regenerateSelectedClip();
            panel.appendChild(regenBtn);
        }
    }

    async regenerateSelectedClip() {
        if (!this.state.selectedClip) return;
        if (!confirm('Regenerate this clip? Current visual will be replaced.')) return;

        const clip = this.state.selectedClip;
        const btn = document.getElementById('btn-regen-clip');
        const originalText = btn.innerHTML;
        btn.disabled = true;
        btn.innerHTML = 'Generating...';

        try {
            // 1. Submit Request
            const res = await fetch(this.config.routes.clip_gen, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': this.config.csrfToken
                },
                body: JSON.stringify({
                    clip: clip,
                    sessionId: this.config.sessionId
                })
            });

            const data = await res.json();
            if (data.error) throw new Error(data.error);

            const reqId = data.requestId;

            // 2. Poll Status
            const poll = setInterval(async () => {
                try {
                    const sRes = await fetch(this.config.routes.clip_status.replace(':id', reqId));
                    const sData = await sRes.json();

                    if (sData.status === 'completed') {
                        clearInterval(poll);
                        btn.innerHTML = 'Done!';
                        btn.disabled = false;
                        setTimeout(() => btn.innerHTML = originalText, 2000);

                        // Update Clip
                        if (sData.clip) {
                            // Update properties
                            Object.assign(clip, sData.clip);

                            // Force Re-render
                            this.timeline.render();
                            this.canvas.render();
                            this.populateProperties(); // Refresh props to show new data

                            // Visual indication on timeline?
                            // Maybe flash it?
                        }

                    } else if (sData.status === 'failed') {
                        clearInterval(poll);
                        btn.innerHTML = 'Failed';
                        btn.disabled = false;
                        alert('Generation failed: ' + (sData.error || 'Unknown error'));
                    }
                } catch (pe) {
                    console.error('Poll error', pe);
                }
            }, 2000);

        } catch (e) {
            console.error(e);
            btn.innerHTML = 'Error';
            btn.disabled = false;
            alert(e.message);
        }
    }
}

// Init
window.addEventListener('DOMContentLoaded', () => {
    if (window.VideoEditorConfig) {
        window.editor = new VideoEditor();
    }
});
