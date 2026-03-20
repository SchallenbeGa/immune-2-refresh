
export class Storyboard {
    constructor(editor) {
        this.editor = editor;
        this.container = document.getElementById('storyboard-grid');
    }

    render() {
        this.container.innerHTML = '';
        const scenes = this.getScenes();

        if (scenes.length === 0) {
            this.container.innerHTML = '<div class="text-gray-500 text-center col-span-3 mt-10">No scenes found. Add clips to timeline first.</div>';
            return;
        }

        scenes.forEach((scene, index) => {
            const card = this.createSceneCard(scene, index);
            this.container.appendChild(card);
        });
    }

    getScenes() {
        // Group Overlapping Video + Audio clips into "Scenes"
        // Assumption: Video clips are the source of truth for scenes.
        const scenes = [];
        const videoClips = (this.editor.state.tracks.video || []).sort((a, b) => a.start - b.start);

        videoClips.forEach(vClip => {
            // Find overlapping audio/narration
            const audioClip = (this.editor.state.tracks.audio || []).find(a =>
                a.start < (vClip.start + vClip.duration) && (a.start + a.duration) > vClip.start
            );

            scenes.push({
                id: `scene_${vClip.id}`,
                video: vClip,
                audio: audioClip
            });
        });

        return scenes;
    }

    createSceneCard(scene, index) {
        const vClip = scene.video;
        const aClip = scene.audio;

        const card = document.createElement('div');
        card.className = 'group bg-gray-800 rounded-xl overflow-hidden border border-gray-700 shadow-lg hover:shadow-2xl hover:border-blue-500/50 transition-all duration-300 flex flex-col relative';

        // 1. Header
        const header = document.createElement('div');
        header.className = 'bg-gradient-to-r from-gray-900 to-gray-800 px-4 py-3 flex justify-between items-center border-b border-gray-800';

        const titleType = vClip.data ? (vClip.data.diagram_type || 'Custom') : vClip.type;
        header.innerHTML = `
            <div class="flex items-center gap-2">
                <span class="flex items-center justify-center w-6 h-6 rounded-full bg-blue-900/50 text-blue-200 text-xs font-bold border border-blue-500/30">${index + 1}</span>
                <span class="font-semibold text-sm text-gray-200 tracking-tight">Scene ${index + 1}</span>
            </div>
            <div class="flex items-center gap-2">
                 <button class="bg-blue-600 hover:bg-blue-500 text-white rounded-full p-1 transition-transform hover:scale-110 active:scale-95 shadow-lg shadow-blue-500/30 group-hover/play:animate-pulse" title="Play Scene" data-play-btn>
                    <svg class="w-3 h-3 translate-x-0.5" fill="currentColor" viewBox="0 0 24 24"><path d="M8 5v14l11-7z"></path></svg>
                 </button>
                <span class="text-[10px] font-mono bg-gray-700 px-2 py-0.5 rounded text-gray-400 uppercase tracking-wider border border-gray-600">${titleType}</span>
            </div>
        `;

        // Add event listener for play button separately to avoid inline mess
        const playBtn = header.querySelector('[data-play-btn]');
        playBtn.onclick = (e) => {
            e.stopPropagation();
            this.editor.state.currentTime = vClip.start;
            // Switch to Preview mode to see it playing?
            // Actually, user might want to stay in storyboard and just hear/see it? 
            // Better UX: Switch to Preview and Play.
            document.getElementById('view-preview').click();
            if (!this.editor.state.isPlaying) this.editor.togglePlay();
        };

        card.appendChild(header);

        // 2. Preview Area (Grid Layout with Content)
        const contentGrid = document.createElement('div');
        contentGrid.className = 'flex flex-row h-full';

        // Left: Visual Preview
        const previewWrapper = document.createElement('div');
        previewWrapper.className = 'w-1/3 min-w-[120px] bg-black relative border-r border-gray-700 aspect-[9/16]';

        if (vClip.type === 'html') {
            if (!vClip.src || vClip.src === 'null') {
                previewWrapper.innerHTML = `
                    <div class="absolute inset-0 flex items-center justify-center bg-gray-900 text-gray-500 text-[10px] text-center p-2">
                        <span>Preview Unavailable<br>(Source Missing)</span>
                    </div>
                 `;
            } else {
                const iframe = document.createElement('iframe');
                iframe.src = vClip.src;
                iframe.className = 'absolute inset-0 w-full h-full border-0 pointer-events-none scale-[0.6] origin-top-left';
                iframe.style.width = '166%';
                iframe.style.height = '166%';
                previewWrapper.appendChild(iframe);
            }
        } else if (vClip.type === 'video') {
            const video = document.createElement('video');
            video.src = vClip.src;
            video.className = 'absolute inset-0 w-full h-full object-cover';
            video.muted = true;
            video.onmouseover = () => video.play();
            video.onmouseout = () => { video.pause(); video.currentTime = 0; };
            previewWrapper.appendChild(video);
        } else {
            const img = document.createElement('img');
            img.src = vClip.src;
            img.className = 'absolute inset-0 w-full h-full object-cover';
            previewWrapper.appendChild(img);
        }

        // Duration Badge
        const durBadge = document.createElement('div');
        durBadge.className = 'absolute bottom-2 right-2 bg-black/70 text-white text-[10px] px-1.5 rounded backdrop-blur-sm';
        durBadge.innerText = vClip.duration + 's';
        previewWrapper.appendChild(durBadge);

        contentGrid.appendChild(previewWrapper);

        // Right: Edit Form
        const form = document.createElement('div');
        form.className = 'flex-1 p-4 flex flex-col gap-3 min-w-0'; // min-w-0 for truncate

        // Edit Data Fields
        if (vClip.data && Object.keys(vClip.data).length > 0) {
            Object.keys(vClip.data).forEach(key => {
                if (key === 'diagram_type') return; // Skip internal type

                const group = document.createElement('div');
                const label = document.createElement('label');
                label.className = 'block text-[10px] uppercase text-blue-400 font-bold mb-1 tracking-wider';
                label.innerText = key.replace(/_/g, ' ');

                const isObject = typeof vClip.data[key] === 'object' && vClip.data[key] !== null;
                const displayValue = isObject ? JSON.stringify(vClip.data[key], null, 2) : (vClip.data[key] || '');

                const input = document.createElement('textarea');
                input.className = 'w-full bg-gray-900/50 border border-gray-700 rounded p-2 text-sm text-gray-200 focus:border-blue-500 focus:bg-gray-900 focus:ring-1 focus:ring-blue-500/50 outline-none transition-all resize-none font-mono'; // added font-mono for json readability
                input.rows = key === 'content' || key === 'key_point' || isObject ? 4 : 2;
                input.value = displayValue;
                input.placeholder = 'Enter ' + key + '...';

                input.onchange = (e) => {
                    let val = e.target.value;
                    if (isObject) {
                        try {
                            val = JSON.parse(val);
                        } catch (err) {
                            console.warn('Failed to parse JSON for ' + key, err);
                            // Optional: Alert user or show error state
                        }
                    }
                    vClip.data[key] = val;
                    // Try refreshing iframe if possible
                    if (previewWrapper.firstChild && previewWrapper.firstChild.tagName === 'IFRAME') {
                        previewWrapper.firstChild.src = previewWrapper.firstChild.src;
                    }
                };

                group.appendChild(label);
                group.appendChild(input);
                form.appendChild(group);
            });
        } else {
            // Fallback for non-data clips (text property)
            if (vClip.text !== undefined) {
                const group = document.createElement('div');
                group.innerHTML = '<label class="block text-[10px] uppercase text-blue-400 font-bold mb-1 tracking-wider">Overlay Text</label>';
                const input = document.createElement('input');
                input.className = 'w-full bg-gray-900/50 border border-gray-700 rounded p-2 text-sm text-gray-200 focus:border-blue-500 outline-none transition-all';
                input.value = vClip.text;
                input.placeholder = 'Type overlay text...';
                input.onchange = (e) => { vClip.text = e.target.value; };
                group.appendChild(input);
                form.appendChild(group);
            }
        }

        // Audio Info
        if (aClip) {
            const audioGroup = document.createElement('div');
            audioGroup.className = 'mt-auto pt-3 border-t border-gray-700/50 flex items-start gap-3';
            audioGroup.innerHTML = `
                <div class="mt-0.5 text-green-500">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.536 8.464a5 5 0 010 7.072m2.828-9.9a9 9 0 010 12.728M5.586 15H4a1 1 0 01-1-1v-4a1 1 0 011-1h1.586l4.707-4.707C10.923 3.663 12 4.109 12 5v14c0 .89-1.077 1.337-1.707.707L5.586 15z"></path></svg>
                </div>
                <div class="flex-1 min-w-0">
                     <div class="text-[10px] font-bold text-gray-500 uppercase">Audio Track</div>
                     <p class="text-xs text-gray-300 italic truncate" title="${aClip.text || ''}">
                        "${aClip.text || aClip.src.split('/').pop()}"
                    </p>
                </div>
            `;
            form.appendChild(audioGroup);
        }

        contentGrid.appendChild(form);
        card.appendChild(contentGrid);

        // Actions Footer
        const footer = document.createElement('div');
        footer.className = 'bg-gray-900/50 px-4 py-2 flex justify-between items-center border-t border-gray-800';

        // Time range
        footer.innerHTML = `
            <div class="text-[10px] text-gray-600 font-mono">
                ${vClip.start.toFixed(1)}s - ${(vClip.start + vClip.duration).toFixed(1)}s
            </div>
        `;

        const deleteBtn = document.createElement('button');
        deleteBtn.className = 'text-red-500 hover:text-red-400 text-xs font-bold flex items-center gap-1 opacity-60 hover:opacity-100 transition-opacity';
        deleteBtn.innerHTML = `
            <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
            <span>DELETE</span>
        `;
        deleteBtn.onclick = () => {
            if (confirm('Delete this scene?')) {
                // Remove logic
                this.editor.state.tracks.video = this.editor.state.tracks.video.filter(c => c.id !== vClip.id);
                if (aClip) this.editor.state.tracks.audio = this.editor.state.tracks.audio.filter(c => c.id !== aClip.id);
                this.editor.timeline.render();
                this.render();
            }
        };
        footer.appendChild(deleteBtn);
        card.appendChild(footer);

        return card;
    }
}

