@extends('layouts.app')

@section('title', 'Evolution Experiment Dashboard')

@push('styles')
    <style>
        .evolution-dashboard {
            background: linear-gradient(135deg, #1a1a2e 0%, #16213e 100%);
            min-height: 100vh;
            padding: 2rem;
            color: #eee;
        }

        .dashboard-header {
            text-align: center;
            margin-bottom: 2rem;
        }

        .dashboard-header h1 {
            font-size: 2.5rem;
            background: linear-gradient(90deg, #8be9fd, #50fa7b);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            margin-bottom: 0.5rem;
        }

        .controls {
            display: flex;
            gap: 1rem;
            justify-content: center;
            margin-bottom: 2rem;
        }

        .controls button {
            padding: 0.75rem 1.5rem;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-weight: bold;
            transition: all 0.3s ease;
        }

        .btn-primary {
            background: linear-gradient(90deg, #50fa7b, #8be9fd);
            color: #1a1a2e;
        }

        .btn-secondary {
            background: #333;
            color: #fff;
        }

        .btn-danger {
            background: #ff5555;
            color: #fff;
        }

        .agents-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(350px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2rem;
        }

        .agent-card {
            background: rgba(255, 255, 255, 0.05);
            border-radius: 16px;
            padding: 1.5rem;
            border: 1px solid rgba(255, 255, 255, 0.1);
        }

        .agent-card h2 {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            margin-bottom: 1rem;
            color: #8be9fd;
        }

        .agent-card .emoji {
            font-size: 2rem;
        }

        .stat-group {
            margin-bottom: 1rem;
        }

        .stat-group h3 {
            font-size: 0.9rem;
            color: #888;
            margin-bottom: 0.5rem;
            text-transform: uppercase;
        }

        .stat-bar {
            display: flex;
            align-items: center;
            margin-bottom: 0.5rem;
        }

        .stat-bar label {
            width: 100px;
            font-size: 0.85rem;
            color: #aaa;
        }

        .stat-bar .bar {
            flex: 1;
            height: 12px;
            background: rgba(255, 255, 255, 0.1);
            border-radius: 6px;
            overflow: hidden;
            margin: 0 0.5rem;
        }

        .stat-bar .bar-fill {
            height: 100%;
            transition: width 0.5s ease;
        }

        .stat-bar .value {
            width: 40px;
            text-align: right;
            font-size: 0.85rem;
            color: #50fa7b;
        }

        /* Stat colors */
        .bar-energy .bar-fill {
            background: linear-gradient(90deg, #ff5555, #ffb86c);
        }

        .bar-hunger .bar-fill {
            background: linear-gradient(90deg, #50fa7b, #8be9fd);
        }

        .bar-social .bar-fill {
            background: linear-gradient(90deg, #bd93f9, #ff79c6);
        }

        .bar-happiness .bar-fill {
            background: linear-gradient(90deg, #f1fa8c, #50fa7b);
        }

        .bar-stress .bar-fill {
            background: linear-gradient(90deg, #ff5555, #ff79c6);
        }

        .bar-curiosity .bar-fill {
            background: linear-gradient(90deg, #8be9fd, #bd93f9);
        }

        .dna-traits {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 0.5rem;
        }

        .dna-trait {
            background: rgba(139, 233, 253, 0.1);
            padding: 0.5rem;
            border-radius: 8px;
            font-size: 0.85rem;
        }

        .dna-trait span {
            color: #8be9fd;
            font-weight: bold;
        }

        .timeline-section {
            background: rgba(255, 255, 255, 0.03);
            border-radius: 16px;
            padding: 1.5rem;
            border: 1px solid rgba(255, 255, 255, 0.1);
        }

        .timeline-section h2 {
            color: #50fa7b;
            margin-bottom: 1rem;
        }

        .timeline-events {
            max-height: 300px;
            overflow-y: auto;
        }

        .event {
            padding: 0.75rem;
            background: rgba(255, 255, 255, 0.02);
            border-radius: 8px;
            margin-bottom: 0.5rem;
            font-size: 0.85rem;
            border-left: 3px solid #8be9fd;
        }

        .event.mood_shift {
            border-left-color: #ff79c6;
        }

        .event.dna_mutation {
            border-left-color: #50fa7b;
        }

        .event.interaction {
            border-left-color: #bd93f9;
        }

        .event-time {
            color: #666;
            font-size: 0.75rem;
        }

        .event-type {
            color: #8be9fd;
            font-weight: bold;
            text-transform: uppercase;
            font-size: 0.7rem;
        }

        .action-badge {
            display: inline-block;
            padding: 0.25rem 0.5rem;
            background: rgba(80, 250, 123, 0.2);
            color: #50fa7b;
            border-radius: 4px;
            font-size: 0.75rem;
            font-weight: bold;
            text-transform: uppercase;
            margin-top: 0.5rem;
        }

        .refresh-indicator {
            text-align: center;
            color: #666;
            font-size: 0.8rem;
            margin-top: 1rem;
        }
    </style>
@endpush

@section('content')
    <div class="evolution-dashboard">
        <div class="dashboard-header">
            <h1>🧬 Evolution Experiment Dashboard</h1>
            <p>Observe agent evolution in real-time</p>
        </div>

        <div class="controls">
            <button class="btn-primary" onclick="triggerTick()">⏱️ Run Evolution Tick</button>
            <button class="btn-secondary" onclick="refreshData()">🔄 Refresh Data</button>
            <button class="btn-secondary" id="autoRefreshBtn" onclick="toggleAutoRefresh()">▶️ Auto Refresh</button>
        </div>

        <div class="agents-grid" id="agentsGrid">
            <p style="text-align: center; color: #888;">Loading agents...</p>
        </div>

        <div class="timeline-section">
            <h2>📜 Combined Event Timeline</h2>
            <div class="timeline-events" id="combinedTimeline">
                <p style="color: #888;">Loading events...</p>
            </div>
        </div>

        <div class="refresh-indicator" id="refreshIndicator">
            Last updated: never
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        let autoRefreshInterval = null;

        async function refreshData() {
            try {
                const response = await fetch('/api/scene/evolution/report');
                const data = await response.json();

                if (data.success) {
                    renderAgents(data.report);
                    renderCombinedTimeline(data.report);
                    document.getElementById('refreshIndicator').textContent =
                        'Last updated: ' + new Date().toLocaleTimeString();
                }
            } catch (err) {
                console.error('Failed to refresh:', err);
            }
        }

        function renderAgents(report) {
            const grid = document.getElementById('agentsGrid');
            const emojis = { bear: '🐻', deer: '🦌', raccoon: '🦝' };

            let html = '';
            for (const [type, agent] of Object.entries(report)) {
                html += `
                <div class="agent-card">
                    <h2><span class="emoji">${emojis[type] || '🐾'}</span> ${agent.name}</h2>

                    <div class="stat-group">
                        <h3>Stats</h3>
                        ${renderStatBar('Energy', agent.stats?.energy || 0, 'energy')}
                        ${renderStatBar('Hunger', agent.stats?.hunger || 0, 'hunger')}
                        ${renderStatBar('Social', agent.stats?.social || 0, 'social')}
                        <div style="color: #888; font-size: 0.8rem;">Age: ${agent.stats?.age || 0} ticks</div>
                    </div>

                    <div class="stat-group">
                        <h3>Mood</h3>
                        ${renderStatBar('Happiness', agent.mood?.happiness || 50, 'happiness')}
                        ${renderStatBar('Stress', agent.mood?.stress || 20, 'stress')}
                        ${renderStatBar('Curiosity', agent.mood?.curiosity || 50, 'curiosity')}
                    </div>

                    <div class="stat-group">
                        <h3>DNA Traits</h3>
                        <div class="dna-traits">
                            <div class="dna-trait">Speed: <span>${(agent.dna?.speed || 1).toFixed(2)}</span></div>
                            <div class="dna-trait">Social: <span>${(agent.dna?.sociability || 0.5).toFixed(2)}</span></div>
                            <div class="dna-trait">Size: <span>${(agent.dna?.size || 1).toFixed(2)}</span></div>
                            <div class="dna-trait">Aggression: <span>${(agent.dna?.aggression || 0.3).toFixed(2)}</span></div>
                        </div>
                    </div>

                    <div class="action-badge">Currently: ${agent.stats?.current_action || 'idle'}</div>
                </div>
            `;
            }

            grid.innerHTML = html;
        }

        function renderStatBar(label, value, type) {
            return `
            <div class="stat-bar bar-${type}">
                <label>${label}</label>
                <div class="bar"><div class="bar-fill" style="width: ${value}%"></div></div>
                <span class="value">${Math.round(value)}</span>
            </div>
        `;
        }

        function renderCombinedTimeline(report) {
            const timeline = document.getElementById('combinedTimeline');

            // Collect all events from all agents
            let allEvents = [];
            for (const [type, agent] of Object.entries(report)) {
                const events = agent.recent_events || [];
                events.forEach(e => {
                    allEvents.push({ ...e, agent: agent.name, agentType: type });
                });
            }

            // Sort by timestamp descending
            allEvents.sort((a, b) => new Date(b.timestamp) - new Date(a.timestamp));

            if (allEvents.length === 0) {
                timeline.innerHTML = '<p style="color: #888;">No events recorded yet. Run some evolution ticks!</p>';
                return;
            }

            let html = '';
            allEvents.slice(0, 50).forEach(event => {
                const time = new Date(event.timestamp).toLocaleTimeString();
                const dataStr = JSON.stringify(event.data || {}).slice(0, 100);

                html += `
                <div class="event ${event.event}">
                    <span class="event-type">${event.event}</span>
                    <span class="event-time"> - ${event.agent} (tick ${event.tick}) at ${time}</span>
                    <div style="color: #aaa; font-size: 0.8rem;">${dataStr}</div>
                </div>
            `;
            });

            timeline.innerHTML = html;
        }

        async function triggerTick() {
            try {
                const response = await fetch('/api/scene/tick', { method: 'POST' });
                const data = await response.json();
                console.log('Tick result:', data);
                refreshData();
            } catch (err) {
                console.error('Failed to trigger tick:', err);
            }
        }

        function toggleAutoRefresh() {
            const btn = document.getElementById('autoRefreshBtn');

            if (autoRefreshInterval) {
                clearInterval(autoRefreshInterval);
                autoRefreshInterval = null;
                btn.textContent = '▶️ Auto Refresh';
            } else {
                autoRefreshInterval = setInterval(refreshData, 5000);
                btn.textContent = '⏸️ Stop Auto';
            }
        }

        // Initial load
        refreshData();
    </script>
@endpush