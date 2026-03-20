// src/sidepanel/sidepanel.js

document.addEventListener('DOMContentLoaded', () => {
    // UI Elements
    const chatHistory = document.getElementById('chat-history');
    const chatInput = document.getElementById('chat-input');
    const sendBtn = document.getElementById('send-btn');
    const modelSelect = document.getElementById('model-select');
    const statusDiv = document.getElementById('status') || document.getElementById('auth-status'); // Fallback if #status doesn't exist

    // New UI Elements
    const connStatusDot = document.getElementById('connection-status');
    const authStatusDate = document.getElementById('auth-status');
    const loginBtn = document.getElementById('login-btn');

    // We reuse the analyze/chat tabs for "Manual" vs "Agent" mode potentially, 
    // but for now let's just use the chat view as the main interface.
    document.getElementById('chat-view').classList.remove('hidden');
    document.getElementById('analysis-view').classList.add('hidden'); // Hide analyze view for now

    // State
    const state = {
        model: 'llama3', // Default, should be loaded from storage
        goal: null,
        memory: [],
        visitedUrls: [], // Track visited URLs to prevent interactions loops
        interactionHistory: [], // Track click interactions for loop detection
        history: [], // Chat history for Ollama context
        isAgentRunning: false,
        stepCount: 0,
        maxBurstSteps: 10, // Steps per autonomous burst before pausing for user
        forcingFinish: false,
        isAuthenticated: false,
        plan: null,          // Array of plan steps
        planApproved: false, // Whether the plan was approved
        currentPlanStep: -1  // Index of currently executing step
    };

    let port = null;

    init();

    function init() {
        checkAuthStatus();
        checkOllamaStatus();
        setupEventListeners();
        loadSettings();

        // Listen for WS updates
        chrome.runtime.onMessage.addListener((msg) => {
            if (msg.action === 'wsStatus') {
                updateWsStatus(msg.status);
            }
        });
    }

    async function checkAuthStatus() {
        authStatusDate.textContent = 'Checking Auth...';
        const response = await chrome.runtime.sendMessage({ action: 'checkAuth' });
        if (response && response.isAuthenticated) {
            state.isAuthenticated = true;
            authStatusDate.textContent = `Logged in as ${response.user.name}`;
            loginBtn.classList.add('hidden');
            // Trigger WS connection if not already
        } else {
            state.isAuthenticated = false;
            authStatusDate.textContent = 'Not Logged In';
            loginBtn.classList.remove('hidden');
        }
    }

    function updateWsStatus(status) {
        if (status === 'connected') {
            connStatusDot.className = 'status-dot connected';
            connStatusDot.title = 'WebSocket Connected';
        } else if (status === 'disconnected') {
            connStatusDot.className = 'status-dot disconnected';
            connStatusDot.title = 'WebSocket Disconnected';
        } else if (status === 'error') {
            connStatusDot.className = 'status-dot error';
            connStatusDot.title = 'WebSocket Error';
        }
    }

    async function checkOllamaStatus() {
        statusDiv.textContent = 'Connecting...';
        try {
            const response = await chrome.runtime.sendMessage({ action: 'checkOllama' });
            if (response.status === 'ok') {
                statusDiv.textContent = 'Ollama Connected';
                statusDiv.style.color = 'var(--success-color)';
                populateModels(response.data.models);
            } else {
                throw new Error(response.error);
            }
        } catch (error) {
            statusDiv.textContent = 'Ollama Disconnected';
            statusDiv.style.color = 'var(--error-color)';
        }
    }

    function populateModels(models) {
        modelSelect.innerHTML = '<option value="" disabled selected>Select Model</option>';
        models.forEach(m => {
            const option = document.createElement('option');
            option.value = m.name;
            option.textContent = m.name;
            modelSelect.appendChild(option);
        });

        chrome.storage.local.get(['selectedModel'], (result) => {
            if (result.selectedModel) {
                modelSelect.value = result.selectedModel;
                state.model = result.selectedModel;
            } else if (models.length > 0) {
                modelSelect.value = models[0].name;
                state.model = models[0].name;
            }
        });
    }

    function loadSettings() {
        // Load persistent state
        chrome.storage.local.get(['agentState'], (result) => {
            if (result.agentState && result.agentState.isAgentRunning) {
                // Restore state
                state.model = result.agentState.model || state.model;
                state.goal = result.agentState.goal;
                state.memory = result.agentState.memory || [];
                state.visitedUrls = result.agentState.visitedUrls || [];
                state.interactionHistory = result.agentState.interactionHistory || [];
                state.history = result.agentState.history || [];
                state.isAgentRunning = result.agentState.isAgentRunning;
                state.stepCount = result.agentState.stepCount || 0;

                // Re-populate chat
                chatHistory.innerHTML = ''; // Clear existing
                state.history.forEach(msg => {
                    if (msg.role !== 'system') { // Optionally hide system prompts? keeping them for now
                        addMessage(msg.role, msg.content);
                    }
                });

                addMessage('system', '🔄 Mission Resumed from Storage.');

                // Resume execution if it was pending? 
                // Careful: we don't want to auto-trigger loop on load without user action potentially.
                // But "Autonomous" implies it should continue. 
                // For safety, let's just restore state and let user type "continue" or we prompt them.
                // Actually, if isAgentRunning is true, we should probably kick it back off?
                // For now, let's just wait for user input or show status.
                // Better: set isAgentRunning to false on load to force manual resume?
                // Let's keep it simple: Restore context, but pause execution.
                state.isAgentRunning = false;
                addMessage('system', '⏸️ Mission paused. Type "continue" to resume.');
            }
        });
    }

    function saveState() {
        chrome.storage.local.set({ agentState: state });
    }

    function setupEventListeners() {
        // Tab Switching
        const tabs = {
            'tab-analyze': 'analysis-view',
            'tab-chat': 'chat-view',
            'tab-saved': 'saved-view',
            'tab-settings': 'settings-view'
        };

        Object.keys(tabs).forEach(tabId => {
            document.getElementById(tabId).addEventListener('click', () => {
                // Update Tab UI
                document.querySelectorAll('.tab-btn').forEach(btn => btn.classList.remove('active'));
                document.getElementById(tabId).classList.add('active');

                // Update View UI
                document.getElementById('analysis-view').classList.add('hidden');
                document.getElementById('chat-view').classList.add('hidden');
                document.getElementById('saved-view').classList.add('hidden');
                document.getElementById('settings-view').classList.add('hidden');
                document.getElementById(tabs[tabId]).classList.remove('hidden');

                // Load saved content when switching to that tab
                if (tabId === 'tab-saved' && state.isAuthenticated) {
                    loadSavedContent();
                }
            });
        });

        modelSelect.addEventListener('change', (e) => {
            state.model = e.target.value;
            chrome.storage.local.set({ selectedModel: state.model });
        });

        const stopBtn = document.getElementById('stop-btn');

        if (loginBtn) {
            loginBtn.addEventListener('click', async () => {
                await chrome.runtime.sendMessage({ action: 'login' });
                // Re-check auth after a delay or wait for user to return
                setTimeout(checkAuthStatus, 2000);
            });
        }

        sendBtn.addEventListener('click', handleUserMessage);

        stopBtn.addEventListener('click', () => {
            if (state.isAgentRunning) {
                state.isAgentRunning = false;
                state.forcingFinish = true; // converting stop to forceful finish or just hard stop?
                // User probably wants hard stop or reset.
                // Let's reuse the 'stop' command logic:
                state.isAgentRunning = false;
                // We don't necessarily want to clear memory (reset), just stop execution.
                addMessage('system', '🛑 Mission Stopped by User.');
                saveState();
            } else {
                // If not running, maybe it acts as Reset?
                state.memory = [];
                state.visitedUrls = [];
                state.interactionHistory = [];
                state.history = [];
                state.goal = null;
                state.plan = null;
                state.planApproved = false;
                state.currentPlanStep = -1;
                chrome.storage.local.remove('agentState');
                // Remove plan UI if present
                const planEl = document.getElementById('active-plan');
                if (planEl) planEl.remove();
                addMessage('system', '🧹 State Cleared (Reset).');
            }
        });

        chatInput.addEventListener('keydown', (e) => {
            if (e.key === 'Enter' && !e.shiftKey) {
                e.preventDefault();
                handleUserMessage();
            }
        });
    }

    async function handleUserMessage() {
        const text = chatInput.value.trim();
        if (!text || !state.model) return;

        addMessage('user', text);
        chatInput.value = '';

        if (text.toLowerCase() === 'reset' || text.toLowerCase() === 'stop') {
            state.isAgentRunning = false;
            state.memory = [];
            state.visitedUrls = [];
            state.interactionHistory = [];
            state.history = [];
            state.goal = null;
            state.plan = null;
            state.planApproved = false;
            state.currentPlanStep = -1;
            chrome.storage.local.remove('agentState');
            const planEl = document.getElementById('active-plan');
            if (planEl) planEl.remove();
            addMessage('system', '🛑 Mission Reset.');
            return;
        }

        if (!state.isAgentRunning && !state.goal) {
            // Start a new mission
            startMission(text);
        } else {
            // Provide user input to running or paused agent
            state.stepCount = 0; // Reset burst counter on user input
            state.forcingFinish = false;
            state.isAgentRunning = true;
            state.history.push({ role: 'user', content: text });
            saveState();
            runAgentStep("User Input: " + text);
        }
    }

    function startMission(goal) {
        // First classify: is this an actionable goal or just chat?
        classifyIntent(goal);
    }

    async function classifyIntent(text) {
        const classifyPrompt = [
            {
                role: 'system', content: `You are an intent classifier. Given user input, determine if it requires BROWSER ACTIONS (searching, navigating, reading websites, clicking, data extraction) or is just CONVERSATION (greetings, questions, casual chat, asking about capabilities).

Reply with EXACTLY one word:
- "ACTION" if the input is a task that needs browser interaction (e.g., "find apartments", "search for cheap flights", "go to amazon and find...")
- "CHAT" if it's conversational (e.g., "hello", "salut", "what can you do?", "thanks", "how are you?")` },
            { role: 'user', content: text }
        ];

        const thinkingDiv = addMessage('assistant', '💭...');
        let response = '';

        try {
            const port = chrome.runtime.connect({ name: 'chat_stream' });
            port.postMessage({
                action: 'start_chat',
                model: state.model,
                messages: classifyPrompt
            });

            port.onMessage.addListener((msg) => {
                if (msg.done) {
                    port.disconnect();
                    thinkingDiv.remove();
                    const intent = response.trim().toUpperCase();
                    if (intent.includes('ACTION')) {
                        launchPlanningFlow(text);
                    } else {
                        handleSimpleChat(text);
                    }
                    return;
                }
                if (msg.error) {
                    thinkingDiv.remove();
                    // Default to chat on error
                    handleSimpleChat(text);
                    return;
                }
                if (msg.message?.content) {
                    response += msg.message.content;
                }
            });
        } catch (e) {
            thinkingDiv.remove();
            handleSimpleChat(text);
        }
    }

    async function handleSimpleChat(text) {
        const chatPrompt = [
            { role: 'system', content: `You are a helpful browser assistant. Respond naturally and concisely. If the user greets you, greet them back. If they ask what you can do, explain you can search the web, read pages, extract data, and perform browser actions. Keep responses short (1-3 sentences).` },
            { role: 'user', content: text }
        ];

        const assistantDiv = addMessage('assistant', '...');
        let fullResponse = '';

        try {
            const port = chrome.runtime.connect({ name: 'chat_stream' });
            port.postMessage({
                action: 'start_chat',
                model: state.model,
                messages: chatPrompt
            });

            port.onMessage.addListener((msg) => {
                if (msg.done) {
                    port.disconnect();
                    assistantDiv.textContent = fullResponse || 'No response.';
                    return;
                }
                if (msg.error) {
                    assistantDiv.textContent = '❌ ' + msg.error;
                    return;
                }
                if (msg.message?.content) {
                    fullResponse += msg.message.content;
                    assistantDiv.textContent = fullResponse;
                    chatHistory.scrollTop = chatHistory.scrollHeight;
                }
            });
        } catch (e) {
            assistantDiv.textContent = '❌ Chat error.';
        }
    }

    function launchPlanningFlow(goal) {
        state.goal = goal;
        state.memory = [];
        state.visitedUrls = [];
        state.interactionHistory = [];
        state.history = [];
        state.isAgentRunning = false;
        state.stepCount = 0;
        state.forcingFinish = false;
        state.plan = null;
        state.planApproved = false;
        state.currentPlanStep = -1;

        addMessage('system', `📋 Generating plan for: "${goal}"...`);
        generatePlan(goal);
    }

    async function generatePlan(goal) {
        const planPrompt = [
            {
                role: 'system', content: `You are a planning assistant. Given a user's goal, generate a step-by-step execution plan for an autonomous browser agent.

The agent can: NAVIGATE to URLs, READ pages, CLICK elements, TYPE into inputs, SAVE facts, and FINISH with a summary.

Output ONLY a valid JSON array (no markdown, no explanation). Each step must have:
- "step": step number
- "action": one of NAVIGATE, READ, CLICK, TYPE, SAVE, FINISH
- "detail": what to do
- "reason": why this step is needed

Keep plans concise (3-8 steps). Be specific about URLs when possible.` },
            { role: 'user', content: `Goal: "${goal}"` }
        ];

        const thinkingDiv = addMessage('assistant', '🤔 Thinking...');
        let fullResponse = '';

        try {
            const port = chrome.runtime.connect({ name: 'chat_stream' });
            port.postMessage({
                action: 'start_chat',
                model: state.model,
                messages: planPrompt
            });

            port.onMessage.addListener((msg) => {
                if (msg.done) {
                    port.disconnect();
                    thinkingDiv.remove();
                    parsePlanResponse(fullResponse, goal);
                    return;
                }
                if (msg.error) {
                    thinkingDiv.textContent = '❌ Plan generation failed: ' + msg.error;
                    return;
                }
                if (msg.message?.content) {
                    fullResponse += msg.message.content;
                    thinkingDiv.textContent = '🤔 Planning... ' + fullResponse.substring(0, 60) + '...';
                }
            });
        } catch (e) {
            thinkingDiv.textContent = '❌ Failed to generate plan.';
            console.error('Plan generation error:', e);
        }
    }

    function parsePlanResponse(response, goal) {
        // Try to extract JSON from the response
        let plan = null;
        try {
            // Try direct parse first
            plan = JSON.parse(response.trim());
        } catch {
            // Try to find JSON array in the response
            const jsonMatch = response.match(/\[\s*\{[\s\S]*\}\s*\]/);
            if (jsonMatch) {
                try {
                    plan = JSON.parse(jsonMatch[0]);
                } catch { /* ignore */ }
            }
        }

        if (!plan || !Array.isArray(plan) || plan.length === 0) {
            addMessage('system', '⚠️ Could not parse plan. Starting direct execution...');
            launchDirectMission(goal);
            return;
        }

        state.plan = plan;
        saveState();
        showPlan(plan, goal);
    }

    function showPlan(plan, goal) {
        const container = document.createElement('div');
        container.className = 'plan-container';
        container.id = 'active-plan';

        const header = document.createElement('h4');
        header.textContent = '📋 Execution Plan (click to edit)';
        container.appendChild(header);

        const stepsList = document.createElement('ul');
        stepsList.className = 'plan-steps';

        plan.forEach((s, i) => {
            stepsList.appendChild(createStepElement(s, i));
        });
        container.appendChild(stepsList);

        // Add step button
        const addBtn = document.createElement('button');
        addBtn.className = 'add-step-btn';
        addBtn.textContent = '+ Add Step';
        addBtn.addEventListener('click', () => {
            const newStep = {
                step: stepsList.children.length + 1,
                action: 'NAVIGATE',
                detail: 'Describe what to do...',
                reason: ''
            };
            stepsList.appendChild(createStepElement(newStep, stepsList.children.length));
            renumberSteps(stepsList);
        });
        container.appendChild(addBtn);

        // Actions
        const actions = document.createElement('div');
        actions.className = 'plan-actions';
        actions.innerHTML = `
            <button class="regenerate-btn">🔄 Regenerate</button>
            <button class="approve-btn">✅ Approve & Run</button>
        `;
        container.appendChild(actions);

        chatHistory.appendChild(container);
        chatHistory.scrollTop = chatHistory.scrollHeight;

        // Approve: read back edited plan from the DOM
        actions.querySelector('.approve-btn').addEventListener('click', () => {
            state.plan = readPlanFromDOM(stepsList);
            state.planApproved = true;
            // Lock the plan: remove edit controls
            container.querySelectorAll('.step-delete, .step-action-select').forEach(el => el.remove());
            container.querySelectorAll('[contenteditable]').forEach(el => el.contentEditable = 'false');
            addBtn.remove();
            actions.remove();
            addMessage('system', '🚀 Plan approved! Executing...');
            executePlan(goal);
        });

        actions.querySelector('.regenerate-btn').addEventListener('click', () => {
            container.remove();
            addMessage('system', '🔄 Regenerating plan...');
            generatePlan(goal);
        });
    }

    function createStepElement(step, index) {
        const li = document.createElement('li');
        li.className = 'plan-step pending';
        li.dataset.step = index;

        const icon = document.createElement('span');
        icon.className = 'step-icon';
        icon.textContent = '⬜';
        li.appendChild(icon);

        const body = document.createElement('div');
        body.className = 'step-body';

        // Action selector dropdown
        const actionSelect = document.createElement('select');
        actionSelect.className = 'step-action-select';
        const actions = ['NAVIGATE', 'READ', 'CLICK', 'TYPE', 'SAVE', 'FINISH'];
        actions.forEach(a => {
            const opt = document.createElement('option');
            opt.value = a;
            opt.textContent = a;
            if (a === step.action) opt.selected = true;
            actionSelect.appendChild(opt);
        });
        body.appendChild(actionSelect);

        // Editable detail
        const detail = document.createElement('span');
        detail.className = 'step-detail-edit';
        detail.contentEditable = 'true';
        detail.textContent = step.detail || 'Describe...';
        detail.addEventListener('focus', () => {
            if (detail.textContent === 'Describe...') detail.textContent = '';
        });
        body.appendChild(detail);

        // Reason (smaller, also editable)
        if (step.reason) {
            const reason = document.createElement('div');
            reason.className = 'step-detail';
            reason.contentEditable = 'true';
            reason.textContent = step.reason;
            body.appendChild(reason);
        }

        li.appendChild(body);

        // Delete button
        const delBtn = document.createElement('button');
        delBtn.className = 'step-delete';
        delBtn.textContent = '✕';
        delBtn.addEventListener('click', () => {
            li.remove();
            renumberSteps(li.parentElement || document.querySelector('.plan-steps'));
        });
        li.appendChild(delBtn);

        return li;
    }

    function renumberSteps(stepsList) {
        if (!stepsList) return;
        [...stepsList.children].forEach((li, i) => {
            li.dataset.step = i;
        });
    }

    function readPlanFromDOM(stepsList) {
        return [...stepsList.children].map((li, i) => {
            const action = li.querySelector('.step-action-select')?.value || 'NAVIGATE';
            const detail = li.querySelector('.step-detail-edit')?.textContent?.trim() || '';
            const reason = li.querySelector('.step-detail')?.textContent?.trim() || '';
            return { step: i + 1, action, detail, reason };
        });
    }

    function updatePlanStepUI(stepIndex, status) {
        const planEl = document.getElementById('active-plan');
        if (!planEl) return;
        const stepEl = planEl.querySelector(`[data-step="${stepIndex}"]`);
        if (!stepEl) return;

        stepEl.className = `plan-step ${status}`;
        const iconEl = stepEl.querySelector('.step-icon');
        if (status === 'completed') iconEl.textContent = '✅';
        else if (status === 'active') iconEl.textContent = '🔄';
        else if (status === 'failed') iconEl.textContent = '❌';
        else iconEl.textContent = '⬜';
    }

    async function executePlan(goal) {
        // Build the system prompt with the plan context
        const planSummary = state.plan.map(s => `${s.step}. [${s.action}] ${s.detail}`).join('\n');

        const systemPrompt = `You are an Autonomous Research Agent (v2).
Your goal is: "${goal}"

You have an APPROVED PLAN to follow:
${planSummary}

You have access to the following TOOLS. You must output the tool command EXACTLY as shown.
1. [[NAVIGATE: <url>]]: Navigate the browser to a new URL.
2. [[READ]]: Read the current page content and interactive elements.
3. [[CLICK: <id>]]: Click an interactive element by its data-agent-id (e.g. el-5).
4. [[TYPE: <id>, <text>]]: Type text into an input field by its ID.
5. [[READ_ELEMENT: <selector_or_id>]]: Read specific content of an element.
6. [[SAVE: <fact>]]: Save information to memory.
7. [[THINK: <thought>]]: Internal reasoning (does NOT count as an action).
8. [[FINISH: <answer>]]: Provide the final answer. Use this when done.
9. [[ASK: <question>]]: Ask the user ONLY if the goal itself is ambiguous. NEVER ask about page content.

CRITICAL RULES:
- You are FULLY AUTONOMOUS. NEVER ask the user to describe pages, click things, or verify content.
- Cookie popups are auto-dismissed. If you still see cookie-related elements, just [[CLICK]] the accept button and move on.
- If a page has overlays/popups blocking content, [[CLICK]] the close/dismiss/accept button.
- Follow your PLAN step by step. Output ONE tool call per turn.
- ALWAYS [[READ]] after [[NAVIGATE]] to see what's on the page.
- [[TYPE]] automatically presses ENTER to submit.
- [[SAVE]] specific facts: "Found [Name] for [Price] at [Link]".
- If a step fails, skip it and continue with the next step. Do NOT get stuck.
- Do NOT repeat URLs or clicks. Check the visited list.
- When done with all steps, use [[FINISH]] with a comprehensive answer.
        `;

        state.history = [{ role: 'system', content: systemPrompt }];
        state.isAgentRunning = true;
        state.currentPlanStep = 0;
        updatePlanStepUI(0, 'active');
        saveState();

        runAgentStep();
    }

    // Fallback: start mission without plan (if plan parsing failed)
    function launchDirectMission(goal) {
        state.isAgentRunning = true;

        const systemPrompt = `You are an Autonomous Research Agent (v2).
Your goal is: "${goal}"

You have access to the following TOOLS. You must output the tool command EXACTLY as shown.
1. [[NAVIGATE: <url>]]: Navigate the browser to a new URL.
2. [[READ]]: Read the current page content and interactive elements.
3. [[CLICK: <id>]]: Click an interactive element by its data-agent-id (e.g. el-5).
4. [[TYPE: <id>, <text>]]: Type text into an input field by its ID.
5. [[READ_ELEMENT: <selector_or_id>]]: Read specific content of an element.
6. [[SAVE: <fact>]]: Save information to memory.
7. [[THINK: <thought>]]: Internal reasoning.
8. [[FINISH: <answer>]]: Provide the final answer.
9. [[ASK: <question>]]: Ask the user ONLY if the goal itself is ambiguous. NEVER ask about page content.

CRITICAL RULES:
- You are FULLY AUTONOMOUS. NEVER ask the user to describe pages or verify content.
- Cookie popups are auto-dismissed. If one persists, [[CLICK]] the accept button yourself.
- If overlays block content, [[CLICK]] close/dismiss buttons.
- Output ONE tool call per turn. ALWAYS [[READ]] after [[NAVIGATE]].
- [[TYPE]] auto-submits via ENTER. Max 30 steps.
- [[SAVE]] specifics. If a step fails, skip and continue. Don't get stuck.
- Before [[FINISH]], ensure you have collected rich data.
        `;

        state.history.push({ role: 'system', content: systemPrompt });
        saveState();
        runAgentStep();
    }

    async function runAgentStep(additionalContext = null) {
        // Burst limit: pause after N autonomous steps and ask user
        if (state.stepCount >= state.maxBurstSteps) {
            state.isAgentRunning = false;
            addMessage('system', `⏸️ Completed ${state.maxBurstSteps} autonomous steps. Here\'s what I have so far:\n- ${state.memory.length} facts saved\n- ${state.visitedUrls.length} pages visited\n\nType **continue** to keep going, or give me new instructions.`);
            saveState();
            return;
        }

        state.stepCount++;
        saveState();

        const assistantDiv = addMessage('assistant', 'Thinking...');

        // Context construction
        let context = `Autonomous step: ${state.stepCount}/${state.maxBurstSteps} (burst limit)\n`;
        if (state.memory.length > 0) {
            context += `\nMEMORY:\n- ${state.memory.join('\n- ')}\n`;
        }
        if (state.visitedUrls.length > 0) {
            context += `\nVISITED URLs:\n- ${state.visitedUrls.join('\n- ')}\n`;
        }
        if (additionalContext) {
            context += `\nCONTEXT: ${additionalContext}\n`;
        }

        let finalPrompt = context + "\nWhat is your next move? Output ONE tool command.";

        // Warn near the burst limit
        if (state.stepCount >= state.maxBurstSteps - 1) {
            finalPrompt += "\n⚠️ You are about to reach your step budget. If you have enough data, use [[FINISH]] now. Otherwise, [[SAVE]] your progress — you will be able to continue after a user check-in.";
        }

        // We append a temporary "status" message to the history for this turn
        const messages = [
            ...state.history,
            { role: 'user', content: finalPrompt }
        ];

        let fullResponse = '';

        try {
            port = chrome.runtime.connect({ name: 'chat_stream' });
            port.postMessage({
                action: 'start_chat',
                model: state.model,
                messages: messages
            });

            port.onMessage.addListener(async (msg) => {
                if (msg.done) {
                    port.disconnect();
                    // Process the full response
                    state.history.push({ role: 'assistant', content: fullResponse });
                    await processAgentResponse(fullResponse, assistantDiv);
                    return;
                }
                if (msg.error) {
                    assistantDiv.textContent = 'Error: ' + msg.error;
                    return;
                }
                if (msg.message && msg.message.content) {
                    if (fullResponse === '') assistantDiv.textContent = '';
                    fullResponse += msg.message.content;
                    assistantDiv.textContent = fullResponse;
                    chatHistory.scrollTop = chatHistory.scrollHeight;
                }
            });

        } catch (e) {
            console.error(e);
            assistantDiv.textContent = 'Error starting chat.';
        }
    }

    async function processAgentResponse(response, messageDiv) {
        // Parse Tool
        const navigateMatch = response.match(/\[\[NAVIGATE:\s*(.+?)\]\]/);
        const readMatch = response.match(/\[\[READ\]\]/);
        const saveMatch = response.match(/\[\[SAVE:\s*(.+?)\]\]/s);
        const finishMatch = response.match(/\[\[FINISH:\s*(.+?)\]\]/s);
        const clickMatch = response.match(/\[\[CLICK:\s*(.+?)\]\]/);
        const typeMatch = response.match(/\[\[TYPE:\s*(.+?),\s*(.+?)\]\]/);
        const askMatch = response.match(/\[\[ASK:\s*(.+?)\]\]/s);
        const readElementMatch = response.match(/\[\[READ_ELEMENT:\s*(.+?)\]\]/);

        // Advance plan step tracking
        if (state.plan && state.currentPlanStep >= 0) {
            updatePlanStepUI(state.currentPlanStep, 'completed');
            state.currentPlanStep++;
            if (state.currentPlanStep < state.plan.length) {
                updatePlanStepUI(state.currentPlanStep, 'active');
            }
        }

        // Prioritize commands
        if (finishMatch) {
            const answer = finishMatch[1];
            addMessage('system', `🎉 MISSION COMPLETE:\n${answer}`);
            state.isAgentRunning = false;
            state.goal = null; // Allow new missions
            // Mark all remaining plan steps as completed
            if (state.plan) {
                for (let i = state.currentPlanStep; i < state.plan.length; i++) {
                    updatePlanStepUI(i, 'completed');
                }
            }
            saveState();
            return;
        }

        if (askMatch) {
            const question = askMatch[1].trim();
            addMessage('assistant', `❓ <b>Asking User:</b> ${question}`);
            saveState();
            // We STOP here and wait for user input (handleUserMessage will resume)
            return;
        }

        if (navigateMatch) {
            saveState();
            const url = navigateMatch[1].trim();

            // Loop prevention
            if (state.visitedUrls.includes(url)) {
                runAgentStep(`ERROR: You have already visited ${url}. Please pick a DIFFERENT URL or query.`);
                return;
            }

            messageDiv.innerHTML = `🌐 Navigating to <a href="${url}" target="_blank">${url}</a>...`;

            try {
                await performNavigation(url);
                state.visitedUrls.push(url); // Track visit
                // Auto-dismiss cookie popups after navigation
                try {
                    const [tab] = await chrome.tabs.query({ active: true, currentWindow: true });
                    if (tab) {
                        await chrome.tabs.sendMessage(tab.id, { action: 'dismissCookies' }).catch(() => { });
                    }
                } catch (_) { /* ignore — content script may not be ready */ }
                runAgentStep(`Successfully navigated to ${url}. You are now on the new page. Use [[READ]] to see content.`);
            } catch (e) {
                runAgentStep(`Error navigating to ${url}: ${e.message}`);
            }
            return;
        }

        if (clickMatch) {
            saveState();
            const id = clickMatch[1].trim();

            // Interaction Loop Check
            const currentUrl = state.visitedUrls[state.visitedUrls.length - 1] || 'start'; // Approximate current URL tracking
            // A better way is to check the tab's URL directly or assume the agent knows where it is.
            // But we can check if we clicked THIS id recently.

            const recentClicks = state.interactionHistory.slice(-3); // Check last 3 clicks
            const alreadyClicked = recentClicks.some(entry => entry.id === id);

            if (alreadyClicked) {
                runAgentStep(`ERROR: You just clicked element ${id}. Do NOT click it again immediately. Choose a different action or [[READ]] to check if the page changed.`);
                return;
            }

            messageDiv.innerHTML = `🖱️ Clicking element ${id}...`;
            try {
                const result = await performInteraction('click', id);
                state.interactionHistory.push({ id: id, timestamp: Date.now() });

                // Wait a bit for potential navigation/update
                await new Promise(r => setTimeout(r, 2000));
                runAgentStep(`Clicked ${id}. Result: ${result.message}. Check content with [[READ]].`);
            } catch (e) {
                runAgentStep(`Error clicking ${id}: ${e.message}`);
            }
            return;
        }

        if (typeMatch) {
            saveState();
            const id = typeMatch[1].trim();
            const text = typeMatch[2].trim().replace(/^"|"$/g, ''); // strip quotes
            messageDiv.innerHTML = `⌨️ Typing "${text}" into ${id}...`;
            try {
                const result = await performInteraction('type', id, text);
                runAgentStep(`Typed "${text}" into ${id}. Result: ${result.message}.`);
            } catch (e) {
                runAgentStep(`Error typing into ${id}: ${e.message}`);
            }
            return;
        }

        if (readMatch) {
            messageDiv.textContent = '📄 Reading page content...';
            try {
                const result = await performRead();
                let snippet = result.textContent.substring(0, 2000);
                let interactiveInfo = "";
                if (result.interactive && result.interactive.length > 0) {
                    interactiveInfo = "\n\nINTERACTIVE ELEMENTS:\n" + result.interactive.map(i =>
                        `- ID: ${i.id} | Type: ${i.tag} | Text: "${i.text}"`
                    ).join('\n');
                }

                runAgentStep(`Page Content (truncated):\n${snippet}${interactiveInfo}`);
            } catch (e) {
                runAgentStep(`Error reading page: ${e.message}. (Maybe try navigating again?)`);
            }
            return;
        }

        if (readElementMatch) {
            const selector = readElementMatch[1].trim();
            messageDiv.textContent = `🔍 Reading element ${selector}...`;
            try {
                const content = await performReadElement(selector);
                runAgentStep(`Element Content (${selector}):\n${content}`);
            } catch (e) {
                runAgentStep(`Error reading element ${selector}: ${e.message}`);
            }
            return;
        }

        if (saveMatch) {
            const fact = saveMatch[1].trim();
            state.memory.push(fact);
            messageDiv.textContent = `💾 Saved to memory: "${fact}"`;
            runAgentStep(`Fact saved. Memory size: ${state.memory.length}. Continue.`);
            return;
        }

        // If no tool matched, nudge the agent to use a tool
        if (!navigateMatch && !readMatch && !saveMatch && !finishMatch && !clickMatch && !typeMatch && !askMatch && !readElementMatch) {
            saveState();
            // Auto-continue: ask agent to actually use a tool
            if (state.isAgentRunning) {
                runAgentStep("You did not output a tool command. You MUST output exactly one tool command per turn (e.g. [[NAVIGATE: ...]], [[READ]], [[FINISH: ...]]). Try again.");
            }
        }
    }

    function performNavigation(url) {
        return new Promise((resolve, reject) => {
            chrome.tabs.query({ active: true, currentWindow: true }, (tabs) => {
                if (!tabs[0]) return reject(new Error('No active tab'));

                const tabId = tabs[0].id;
                chrome.tabs.update(tabId, { url: url });

                // Wait for load
                const listener = (tid, changeInfo) => {
                    if (tid === tabId && changeInfo.status === 'complete') {
                        chrome.tabs.onUpdated.removeListener(listener);
                        resolve();
                    }
                };
                chrome.tabs.onUpdated.addListener(listener);
            });
        });
    }

    async function performInteraction(type, id, value = null) {
        const [tab] = await chrome.tabs.query({ active: true, currentWindow: true });
        if (!tab) throw new Error("No tab");
        return await chrome.tabs.sendMessage(tab.id, { action: 'interact', type, id, value });
    }

    async function performReadElement(selector) {
        const [tab] = await chrome.tabs.query({ active: true, currentWindow: true });
        if (!tab) throw new Error("No tab");
        const res = await chrome.tabs.sendMessage(tab.id, { action: 'readElement', selector });
        return res.content;
    }

    async function performRead() {
        const [tab] = await chrome.tabs.query({ active: true, currentWindow: true });
        if (!tab) throw new Error("No tab");

        try {
            return await chrome.tabs.sendMessage(tab.id, { action: 'extractContent' });
        } catch (e) {
            // Inject if missing
            await chrome.scripting.executeScript({
                target: { tabId: tab.id },
                files: ['src/content.js']
            });
            await new Promise(r => setTimeout(r, 500));
            return await chrome.tabs.sendMessage(tab.id, { action: 'extractContent' });
        }
    }

    function addMessage(role, text) {
        const div = document.createElement('div');
        div.className = `message ${role}`;
        div.innerHTML = text.replace(/\n/g, '<br>');
        chatHistory.appendChild(div);
        chatHistory.scrollTop = chatHistory.scrollHeight;
        return div;
    }

    async function loadSavedContent() {
        const savedList = document.getElementById('saved-list');
        savedList.innerHTML = '<p class="help-text">Loading...</p>';

        try {
            const response = await chrome.runtime.sendMessage({ action: 'listSaved' });
            if (response.status === 'error') {
                savedList.innerHTML = `<p class="help-text">${response.error}</p>`;
                return;
            }

            const items = response.data?.data || [];
            if (items.length === 0) {
                savedList.innerHTML = '<p class="help-text">No saved content yet. Use "Save" on any page to save it here.</p>';
                return;
            }

            savedList.innerHTML = '';
            items.forEach(item => {
                const el = document.createElement('div');
                el.className = 'saved-item';
                const date = new Date(item.updated_at).toLocaleDateString();
                el.innerHTML = `
                    <div class="saved-item-header">
                        <a href="${item.url}" target="_blank" class="saved-title">${item.title || item.url}</a>
                        <button class="delete-btn" data-id="${item.id}" title="Delete">✕</button>
                    </div>
                    <div class="saved-url">${item.url}</div>
                    <div class="saved-date">${date}</div>
                `;
                el.querySelector('.delete-btn').addEventListener('click', async (e) => {
                    e.stopPropagation();
                    const id = e.target.dataset.id;
                    await chrome.runtime.sendMessage({ action: 'deleteSaved', id });
                    loadSavedContent(); // Refresh
                });
                savedList.appendChild(el);
            });
        } catch (e) {
            savedList.innerHTML = `<p class="help-text">Error: ${e.message}</p>`;
        }
    }
});
