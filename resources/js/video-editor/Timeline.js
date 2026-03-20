
export class Timeline {
    constructor(editor) {
        this.editor = editor;
        this.container = document.getElementById('timeline-tracks');
        this.ruler = document.getElementById('timeline-ruler');
        this.zoom = 10; // pixels per second
        this.tracks = ['video', 'audio', 'overlay', 'music'];

        // Drag state
        this.draggingClip = null;
        this.dragStartX = 0;
        this.clipStart = 0;
    }

    render() {
        this.container.innerHTML = '';
        this.renderRuler();

        this.tracks.forEach(type => {
            const trackEl = document.createElement('div');
            trackEl.className = 'timeline-track relative border-b border-gray-700 h-20 bg-gray-800';
            trackEl.dataset.type = type;

            // Drop zone
            trackEl.ondragover = (e) => e.preventDefault();
            trackEl.ondrop = (e) => this.handleDrop(e, type);

            // Render Clips
            const clips = this.editor.state.tracks[type] || [];
            clips.forEach(clip => {
                const clipEl = document.createElement('div');
                clipEl.className = `absolute h-16 top-2 rounded overflow-hidden text-xs p-1 cursor-grab shadow border border-opacity-50 select-none`;

                // Color coding
                if (type === 'video') clipEl.classList.add('bg-blue-900', 'border-blue-500');
                if (type === 'audio') clipEl.classList.add('bg-green-900', 'border-green-500');
                if (type === 'overlay') clipEl.classList.add('bg-purple-900', 'border-purple-500');
                if (type === 'music') clipEl.classList.add('bg-pink-900', 'border-pink-500');

                // Position
                clipEl.style.left = (clip.start * this.zoom) + 'px';
                clipEl.style.width = (clip.duration * this.zoom) + 'px';

                // Content
                clipEl.innerHTML = `<span class="block truncate">${clip.text || clip.src.split('/').pop()}</span>`;

                // Events
                clipEl.onmousedown = (e) => this.startDrag(e, clip, clipEl);

                trackEl.appendChild(clipEl);
            });

            this.container.appendChild(trackEl);
        });

        // Playhead
        this.createHead();
    }

    renderRuler() {
        // Simple ticks
        const duration = Math.max(this.editor.state.duration, 60); // Min 1 min view
        const width = duration * this.zoom;
        this.ruler.style.width = width + 'px';
        this.container.style.width = width + 'px'; // Expand container

        this.ruler.innerHTML = '';
        for (let i = 0; i < duration; i += 5) {
            const tick = document.createElement('div');
            tick.className = 'absolute top-0 bottom-0 border-l border-gray-600 text-[10px] pl-1 text-gray-500';
            tick.style.left = (i * this.zoom) + 'px';
            tick.innerText = i + 's';
            this.ruler.appendChild(tick);
        }
    }

    createHead() {
        this.head = document.createElement('div');
        this.head.className = 'absolute top-0 bottom-0 w-0.5 bg-red-500 z-50 pointer-events-none';
        this.head.style.height = '100%';
        this.container.appendChild(this.head);
        this.updateHead();
    }

    updateHead() {
        if (this.head) {
            this.head.style.left = (this.editor.state.currentTime * this.zoom) + 'px';

            // Scroll into view if needed
            // this.head.scrollIntoView({behavior: "auto", block: "center", inline: "center"});
        }
    }

    startDrag(e, clip, el) {
        e.stopPropagation();
        this.draggingClip = clip;
        this.dragStartX = e.clientX;
        this.clipStart = clip.start;
        this.clipDuration = clip.duration;

        // Check if edge drag
        const rect = el.getBoundingClientRect();
        const edgeThreshold = 10;
        const isRightEdge = (e.clientX - rect.left) > (rect.width - edgeThreshold);
        this.isResizing = isRightEdge;

        // Select clip on click
        this.editor.selectClip(clip);

        const onMove = (e) => {
            const dx = e.clientX - this.dragStartX;
            const dt = dx / this.zoom;

            if (this.isResizing) {
                // Resize
                let newDur = this.clipDuration + dt;
                if (newDur < 0.5) newDur = 0.5; // Min duration
                clip.duration = newDur;
                el.style.width = (newDur * this.zoom) + 'px';
            } else {
                // Move
                let newStart = this.clipStart + dt;
                if (newStart < 0) newStart = 0;
                clip.start = newStart;
                el.style.left = (newStart * this.zoom) + 'px';
            }
        };

        const onUp = () => {
            document.removeEventListener('mousemove', onMove);
            document.removeEventListener('mouseup', onUp);
            this.draggingClip = null;
            this.isResizing = false;

            // Update Total Duration & UI
            this.recalcDuration();
            this.editor.populateProperties(); // Update if selection changed props
        };

        document.addEventListener('mousemove', onMove);
        document.addEventListener('mouseup', onUp);
    }

    recalcDuration() {
        let max = 0;
        Object.values(this.editor.state.tracks).flat().forEach(c => {
            const end = c.start + c.duration;
            if (end > max) max = end;
        });
        this.editor.state.duration = Math.max(max, 10);
        this.renderRuler(); // Resize
    }

    handleDrop(e, type) {
        e.preventDefault();
        const data = e.dataTransfer.getData('application/json');
        if (!data) return;

        const asset = JSON.parse(data);
        const rect = e.currentTarget.getBoundingClientRect();
        const x = e.clientX - rect.left + this.container.scrollLeft;
        const time = x / this.zoom;

        // Create new clip
        // Create new clip
        const newClip = {
            id: 'clip_' + Date.now(),
            type: asset.type || 'image', // Inherit type if available
            src: asset.src || '',
            start: time,
            duration: 5, // Default
            text: asset.text || (type === 'overlay' ? 'New Text' : ''),
            volume: 1.0,
            data: asset.data ? { ...asset.data } : undefined
        };

        if (asset.src && asset.src.includes('.mp4')) newClip.type = 'video';
        if (type === 'audio' || type === 'music') newClip.type = 'audio';
        if (type === 'overlay') newClip.type = 'overlay';

        if (!this.editor.state.tracks[type]) this.editor.state.tracks[type] = [];
        this.editor.state.tracks[type].push(newClip);

        this.render();
        this.recalcDuration();
    }
}
