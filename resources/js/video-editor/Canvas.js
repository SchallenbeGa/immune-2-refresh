
export class Canvas {
    constructor(editor) {
        this.editor = editor;
        this.stage = document.getElementById('preview-stage');

        // Cache video elements to avoid reloading
        this.videoElements = {};
        this.audioElements = {};
    }

    render() {
        const time = this.editor.state.currentTime;

        // Clear stage? No, diffing is better but clearing is safer for MVP
        // Actually, we should keep elements that are still active and update them
        // remove ones that are not.

        const activeClips = this.getActiveClips(time);

        // 1. RENDER VIDEO / IMAGE
        const visual = activeClips.video; // Assume one visual layer for now
        this.renderVisual(visual, time);

        // 2. RENDER OVERLAY
        const overlays = activeClips.overlay;
        this.renderOverlays(overlays);

        // 3. AUDIO (Non-visual)
        this.syncAudio(activeClips.audio.concat(activeClips.music), time);
    }

    getActiveClips(time) {
        const res = { video: null, audio: [], overlay: [], music: [] };

        const tracks = this.editor.state.tracks || {};

        // Video
        const videoTracks = tracks.video || [];
        const vClips = videoTracks.filter(c => time >= c.start && time < c.start + c.duration);
        if (vClips.length > 0) res.video = vClips[vClips.length - 1];

        // Overlay
        const overlayTracks = tracks.overlay || [];
        res.overlay = overlayTracks.filter(c => time >= c.start && time < c.start + c.duration);

        // Audio
        const audioTracks = tracks.audio || [];
        res.audio = audioTracks.filter(c => time >= c.start && time < c.start + c.duration);

        // Music
        const musicTracks = tracks.music || [];
        res.music = musicTracks.filter(c => time >= c.start && time < c.start + c.duration);

        return res;
    }

    renderVisual(clip, time) {
        console.log('renderVisual', time, clip);
        const id = 'main-visual';
        let el = document.getElementById(id);

        if (!clip) {
            if (el) el.style.display = 'none';
            if (el && el.tagName === 'VIDEO') el.pause();
            return;
        }

        console.log('Rendering Clip Type:', clip.type);

        if (clip.type === 'video') {
            // Need a video element
            if (!el || el.tagName !== 'VIDEO') {
                if (el) el.remove();
                el = document.createElement('video');
                el.id = id;
                el.className = 'absolute inset-0 w-full h-full object-cover';
                el.muted = true; // Audio handled separately
                this.stage.appendChild(el);
            }

            if (el.src !== clip.src && !el.src.endsWith(clip.src)) {
                el.src = clip.src;
                el.load();
            }

            // Sync
            const offset = time - clip.start;
            if (Math.abs(el.currentTime - offset) > 0.5) {
                el.currentTime = offset;
            }

            if (this.editor.state.isPlaying) {
                if (el.paused) el.play().catch(e => { });
            } else {
                if (!el.paused) el.pause();
            }

            el.style.display = 'block';
            el.style.zIndex = '1';

        } else if (clip.type === 'html') {
            // HTML Clip (Iframe)
            if (!clip.src) {
                // Placeholder
                if (!el || el.id !== 'visual-placeholder') {
                    if (el) el.remove();
                    el = document.createElement('div');
                    el.id = 'visual-placeholder';
                    el.className = 'absolute inset-0 w-full h-full bg-gray-800 flex items-center justify-center border-2 border-dashed border-gray-600 text-gray-500';
                    el.innerText = 'Pending Generation';
                    this.stage.appendChild(el);
                }
            } else {
                if (!el || el.tagName !== 'IFRAME') {
                    if (el) el.remove();
                    el = document.createElement('iframe');
                    el.id = id;
                    el.className = 'absolute inset-0 w-full h-full border-0 pointer-events-none';
                    el.style.pointerEvents = 'auto'; // allow interaction if needed
                    this.stage.appendChild(el);
                }

                if (el.src !== clip.src && !el.src.endsWith(clip.src)) {
                    el.src = clip.src;
                }

                // POST MESSAGE SYNC
                // Send time to iframe for GSAP sync
                try {
                    if (el.contentWindow) {
                        const offset = time - clip.start;
                        el.contentWindow.postMessage({ type: 'seek', time: offset }, '*');

                        if (this.editor.state.isPlaying) {
                            el.contentWindow.postMessage({ type: 'play' }, '*');
                        } else {
                            el.contentWindow.postMessage({ type: 'pause' }, '*');
                        }
                    }
                } catch (e) { }
            }

            el.style.display = 'flex'; // for placeholder div
            if (el.tagName === 'IFRAME') el.style.display = 'block';
            el.style.zIndex = '1';

        } else {
            // Image
            if (!el || el.tagName !== 'IMG') {
                if (el) el.remove();
                el = document.createElement('img');
                el.id = id;
                el.className = 'absolute inset-0 w-full h-full object-cover';
                this.stage.appendChild(el);
            }

            if (el.src !== clip.src && !el.src.endsWith(clip.src)) {
                el.src = clip.src;
            }
            el.style.display = 'block';
            el.style.zIndex = '0';
        }
    }

    renderOverlays(clips) {
        // Clear old overlays
        const container = document.getElementById('overlays-container') || this.createOverlayContainer();
        container.innerHTML = '';

        clips.forEach(clip => {
            const el = document.createElement('div');
            el.className = 'absolute inset-0 flex items-center justify-center pointer-events-none'; // Container is pass-through

            // Text element is interactive
            const textEl = document.createElement('h2');
            textEl.className = 'text-white font-bold text-center px-4 cursor-pointer pointer-events-auto hover:scale-105 transition-transform hover:ring-2 hover:ring-blue-500 rounded';
            textEl.style.fontSize = '2em';
            textEl.style.textShadow = '2px 2px 4px rgba(0,0,0,0.8)';
            textEl.innerText = clip.text;

            textEl.onclick = (e) => {
                e.stopPropagation();
                this.editor.selectClip(clip);
            };

            el.appendChild(textEl);
            container.appendChild(el);
        });
    }

    createOverlayContainer() {
        const div = document.createElement('div');
        div.id = 'overlays-container';
        div.className = 'absolute inset-0 z-10 pointer-events-none';
        this.stage.appendChild(div);
        return div;
    }

    syncAudio(clips, time) {
        // Stop audio that shouldn't be playing
        const activeIds = clips.map(c => c.id);
        Object.keys(this.audioElements).forEach(id => {
            if (!activeIds.includes(id)) {
                this.audioElements[id].pause();
            }
        });

        clips.forEach(clip => {
            let audio = this.audioElements[clip.id];
            if (!audio) {
                audio = new Audio(clip.src);
                audio.volume = clip.volume || 1.0;
                this.audioElements[clip.id] = audio;
            }

            const offset = time - clip.start;

            if (this.editor.state.isPlaying) {
                // Sync check
                if (Math.abs(audio.currentTime - offset) > 0.3) {
                    audio.currentTime = offset;
                }
                if (audio.paused) audio.play().catch(e => { });
            } else {
                if (!audio.paused) audio.pause();
                audio.currentTime = offset;
            }
        });
    }
}
