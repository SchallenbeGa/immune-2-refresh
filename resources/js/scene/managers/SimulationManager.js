
import axios from 'axios';
import { Immune } from '../../immune/Core';

export class SimulationManager {
    constructor(game) {
        this.game = game;
        this.serverDurationSeconds = 0;
        this.initialStatsLoaded = false;

        // News Schedule
        this.newsScheduleHours = [8, 12, 18];
        this.lastNewsHour = -1;

        // Simulation Stats
        this.globalStats = {
            totalSteps: 0,
            interactions: 0,
            startTime: Date.now()
        };
        this.logs = [];

        // Timers
        this.setupTimers();
    }

    async fetchFlashcard() {
        try {
            const response = await axios.get('/api/flashcards/words?lang=en&target_lang=fr');
            const words = response.data.words;
            if (words && words.length > 0) {
                const randomWord = words[Math.floor(Math.random() * words.length)];

                // Show Question
                const logs = document.getElementById('scene-logs');
                if (logs) {
                    const qLine = document.createElement('div');
                    qLine.innerHTML = `<span style="color: #ffca28; font-weight:bold;">[FLASHCARD]</span> Translate: <b style="color:white;">${randomWord.word}</b>`;
                    logs.appendChild(qLine);
                    logs.scrollTop = logs.scrollHeight;

                    // Reveal Answer after delay
                    setTimeout(() => {
                        const aLine = document.createElement('div');
                        aLine.innerHTML = `<span style="color: #66bb6a; font-weight:bold;">[ANSWER]</span> ${randomWord.translation}`;
                        logs.appendChild(aLine);
                        logs.scrollTop = logs.scrollHeight;
                    }, 3000);
                }
            }
        } catch (e) {
            console.error("Failed to fetch flashcard:", e);
        }
    }

    logEvent(type, message) {
        const time = new Date().toLocaleTimeString();
        const log = `[${time}] [${type}] ${message}`;
        console.log(log);
        this.logs.push(log);

        // Show in UI
        const logsContainer = document.getElementById('scene-logs');
        if (logsContainer) {
            const line = document.createElement('div');
            let color = '#ffffff';
            if (type === 'SOCIAL') color = '#90caf9';
            if (type === 'STATS') color = '#a5d6a7';

            line.innerHTML = `<span style="color:${color}; font-weight:bold;">[${type}]</span> ${message}`;
            logsContainer.appendChild(line);
            logsContainer.scrollTop = logsContainer.scrollHeight;
        }

        // Update Stats
        if (type === 'SOCIAL') this.globalStats.interactions++;
    }

    fetchWebsites() {
        this.logEvent('SYSTEM', 'Fetching project status...');

        // Mock fetch for now as we build out the API
        setTimeout(() => {
            this.logEvent('SYSTEM', 'All systems operational.');
        }, 1500);
    }

    setupTimers() {
        // Local Duration Timer (update DOM every 1 second without API call)
        this.localStatsTimer = setInterval(() => {
            this.updateLocalDuration();
        }, 1000);

        // Evolution Heartbeat (Run simulation tick every 30 seconds)
        this.evolutionTimer = setInterval(() => {
            this.runEvolutionTick();
        }, 30000); // 30 seconds

        // Position Sync (Persist agent positions every 60 seconds)
        this.positionSyncTimer = setInterval(() => {
            this.syncAgentPositions();
        }, 60000); // 60 seconds

        // Scheduled News Triggers (Check every minute)
        this.newsSchedulerTimer = setInterval(() => {
            this.checkScheduledNews();
        }, 60000);

        // Also check immediately on load (delayed slightly)
        setTimeout(() => this.checkScheduledNews(), 5000);
    }

    // --- EVOLUTION ---
    async runEvolutionTick() {
        try {
            console.log('[EVOLUTION] Running simulation tick...');
            const response = await axios.post('/api/scene/evolution/tick');
            if (response.data.success) {
                // Update Experiment Stats (Global)
                if (response.data.stats) {
                    this.updateExperimentStats(response.data.stats);
                }

                // Update Agents (Mood, Stats, State)
                const agentsMap = this.game.entityManager.agents;
                for (const [name, result] of Object.entries(response.data.results)) {
                    if (name === 'autonomous_conversation') continue;

                    const agentKey = name.toLowerCase();
                    if (agentsMap[agentKey]) {
                        agentsMap[agentKey].stats = result.stats;
                        agentsMap[agentKey].mood = result.mood;

                        if (result.state) {
                            agentsMap[agentKey].state = result.state.current_action;

                            // Log significant events
                            if (result.state.current_action !== 'idle') {
                                this.game.ui.renderLogEntry({
                                    agentName: null, // System
                                    text: `<span style="color: #9c27b0;">[EVOLUTION]</span> ${name} is now ${result.state.current_action}`,
                                    timestamp: new Date()
                                }, document.getElementById('scene-logs'));
                            }
                        }
                    }
                }

                // Update visual stat bars
                this.game.entityManager.updateAgentStatBars();
            }
        } catch (e) {
            console.error('[EVOLUTION] Tick failed:', e);
        }
    }

    // --- STATS ---
    async updateExperimentStats(passedStats = null) {
        try {
            let stats = passedStats;
            if (!stats) {
                const response = await axios.get('/api/scene/experiment/stats');
                if (response.data.success) {
                    stats = response.data.stats;
                }
            }

            if (stats) {
                // Initialize start time for local timer if not set
                if (stats.started_at && !this.initialStatsLoaded) {
                    this.initialStatsLoaded = true;
                }

                // DOM Elements
                const durationEl = document.getElementById('stat-duration');
                const ticksEl = document.getElementById('stat-ticks');
                const conversationsEl = document.getElementById('stat-conversations');
                const agentsEl = document.getElementById('stat-agents');
                const avgMoodEl = document.getElementById('stat-avg-mood');

                if (durationEl) durationEl.innerText = stats.duration_formatted; // Primary update

                // Update Local Duration helper to sync with server time
                this.serverDurationSeconds = stats.duration_seconds;

                if (ticksEl) ticksEl.innerText = stats.total_ticks;
                if (conversationsEl) conversationsEl.innerText = stats.total_conversations;
                if (agentsEl) agentsEl.innerText = stats.agent_count;

                if (avgMoodEl) {
                    const moodEmoji = stats.avg_mood > 70 ? '😊' : (stats.avg_mood > 40 ? '😐' : '😟');
                    avgMoodEl.innerText = `${stats.avg_mood}% ${moodEmoji}`;
                }
            }
        } catch (e) {
            console.error('[STATS] Update failed:', e);
        }
    }

    updateLocalDuration() {
        if (!this.initialStatsLoaded) return; // Wait for first sync

        if (this.serverDurationSeconds === undefined) return;

        // Increment purely visual duration counter every second
        this.serverDurationSeconds++;

        const h = Math.floor(this.serverDurationSeconds / 3600);
        const m = Math.floor((this.serverDurationSeconds % 3600) / 60);
        const s = this.serverDurationSeconds % 60;

        // Pad with leading zeros
        const hh = h.toString().padStart(2, '0');
        const mm = m.toString().padStart(2, '0');
        const ss = s.toString().padStart(2, '0');

        const formatted = `${hh}:${mm}:${ss}`;
        const el = document.getElementById('stat-duration');
        if (el) el.innerText = formatted;
    }

    // --- POSITIONS ---
    async syncAgentPositions() {
        const agentsMap = this.game.entityManager.agents;
        for (const [name, agent] of Object.entries(agentsMap)) {
            if (!agent.group || !agent.id) continue;

            const position = {
                x: agent.group.position.x,
                y: agent.group.position.y,
                z: agent.group.position.z,
            };

            try {
                await axios.patch(`/api/scene/agents/${agent.id}`, {
                    position: position,
                });
                console.log(`[SYNC] ${name} position saved`, position);
            } catch (e) {
                console.error(`[SYNC] Failed to save ${name} position:`, e);
            }
        }
    }

    // --- NEWS ---
    checkScheduledNews() {
        const now = new Date();
        const currentHour = now.getHours();
        const currentMinute = now.getMinutes();

        // Only trigger within the first 5 minutes of the hour
        if (currentMinute > 5) return;

        // Check if this is a scheduled hour and we haven't triggered it yet
        if (this.newsScheduleHours.includes(currentHour) && this.lastNewsHour !== currentHour) {
            this.lastNewsHour = currentHour;
            console.log(`[NEWS] Scheduled news time: ${currentHour}:00`);

            // Log to HUD
            this.game.ui.addSceneLog(null, '<span style="color: #ff9800;">[WORLD NEWS]</span> Breaking news incoming...');

            // Trigger the news workflow
            this.triggerNewsWorkflow();
        }
    }

    async triggerNewsWorkflow() {
        try {
            // Get the news workflow ID and content
            const response = await axios.post('/api/scene/news');
            if (response.data.success && response.data.workflow_id) {
                const workflowId = response.data.workflow_id;
                const news = response.data.news;
                console.log('[NEWS] Triggering news workflow:', workflowId, news);

                const newsQuery = news && news.content
                    ? `[NEWS] Breaking News: ${news.headline}. ${news.content}`
                    : '[NEWS] What is happening in the world today?';

                // Send via WebSocket to trigger the workflow
                Immune.net.send({
                    event: 'workflow_chat_request',
                    data: {
                        user_query: newsQuery,
                        conversation_id: this.game.conversationId || Date.now(),
                        req_id: Date.now().toString(),
                        user_id: window.AUTH_USER_ID || 'system',
                        api_token: document.querySelector('meta[name="api-token"]')?.content || window.AUTH_TOKEN || '',
                        model: 'gemma3:latest',
                        workflow_id: workflowId,
                        // Pass structured news data as input for the workflow to use directly
                        inputs: {
                            news_headline: news?.headline,
                            news_content: news?.content
                        }
                    }
                });
            }
        } catch (e) {
            console.error('[NEWS] Failed to trigger news workflow:', e);
        }
    }
}
