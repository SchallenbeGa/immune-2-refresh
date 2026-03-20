
import { Immune } from '@immune/Core';
import { Chat } from '@immune/ui/ChatManager';
import { GraphManager } from './builder/GraphManager.js';
import { SocketHandler } from './builder/SocketHandler.js';
import { TEMPLATES } from './builder/Templates.js';

document.addEventListener('DOMContentLoaded', () => {
    // --- Init Modules ---
    const graphManager = new GraphManager('agent-canvas-container', 'agent-nodes-layer', 'connections-layer');
    const socketHandler = new SocketHandler(graphManager);

    // --- References to State ---
    const state = graphManager.state;

    // --- elements ---
    const settingsPanel = document.getElementById('node-settings-content');
    const settingsPlaceholder = document.getElementById('node-settings-placeholder');
    const settingTitle = document.getElementById('setting-node-title');
    const settingLabel = document.getElementById('setting-node-label');
    const settingContinueOnError = document.getElementById('setting-continue-on-error');

    // --- New Settings Elements ---
    const settingModelGroup = document.getElementById('setting-model-group');
    const settingModel = document.getElementById('setting-node-model');
    const settingAiPrompt = document.getElementById('setting-node-ai-prompt');

    const settingScheduleGroup = document.getElementById('setting-schedule-group');
    const settingSchedule = document.getElementById('setting-node-schedule');

    const settingEmailGroup = document.getElementById('setting-email-group');
    const settingEmailProvider = document.getElementById('setting-node-email-provider');
    const settingEmailSmtpFields = document.getElementById('setting-email-smtp-fields');
    const settingEmailSmtpHost = document.getElementById('setting-node-email-smtp-host');
    const settingEmailSmtpPort = document.getElementById('setting-node-email-smtp-port');
    const settingEmailSmtpUser = document.getElementById('setting-node-email-smtp-user');
    const settingEmailSmtpPass = document.getElementById('setting-node-email-smtp-pass');

    const settingEmailTo = document.getElementById('setting-node-email-to');
    const settingEmailSubject = document.getElementById('setting-node-email-subject');

    const settingWebhookGroup = document.getElementById('setting-webhook-group');
    const settingWebhookUrl = document.getElementById('setting-node-webhook-url');

    const settingSearchGroup = document.getElementById('setting-search-group');
    const settingSearchQuery = document.getElementById('setting-node-search-query');
    const settingSearchTimeLimit = document.getElementById('setting-node-search-timelimit');
    const settingSearchRegion = document.getElementById('setting-node-search-region');
    const settingSearchMaxResults = document.getElementById('setting-node-search-max-results');
    const settingSearchSafeSearch = document.getElementById('setting-node-search-safesearch');

    const settingScraperGroup = document.getElementById('setting-scraper-group');
    const settingScraperUrl = document.getElementById('setting-node-scraper-url');
    const settingScraperUa = document.getElementById('setting-node-scraper-ua');
    const settingScraperTimeout = document.getElementById('setting-node-scraper-timeout');

    const settingArticleGroup = document.getElementById('setting-article-group');
    const settingArticleTitle = document.getElementById('setting-node-article-title');
    const settingArticleLocale = document.getElementById('setting-node-article-locale');
    const settingArticleStatus = document.getElementById('setting-node-article-status');

    // Translate Settings Elements
    const settingTranslateGroup = document.getElementById('setting-translate-group');
    const settingTranslateSourceLang = document.getElementById('setting-node-translate-source-lang');
    const settingTranslateTargetLangs = document.getElementById('setting-node-translate-target-langs');
    const settingTranslateTitle = document.getElementById('setting-node-translate-title');
    const settingTranslateArticleId = document.getElementById('setting-node-translate-article-id');

    // New Action Settings Elements
    const settingHttpGroup = document.getElementById('setting-http-group');
    const settingHttpMethod = document.getElementById('setting-node-http-method');
    const settingHttpUrl = document.getElementById('setting-node-http-url');
    const settingHttpHeaders = document.getElementById('setting-node-http-headers');
    const settingHttpBody = document.getElementById('setting-node-http-body');

    const settingDelayGroup = document.getElementById('setting-delay-group');
    const settingDelaySeconds = document.getElementById('setting-node-delay-seconds');

    const settingForLoopGroup = document.getElementById('setting-for-loop-group');
    const settingForLoopArray = document.getElementById('setting-node-for-loop-array');
    const settingForLoopItem = document.getElementById('setting-node-for-loop-item');

    const settingConditionalGroup = document.getElementById('setting-conditional-group');
    const settingConditionField = document.getElementById('setting-node-condition-field');
    const settingConditionOperator = document.getElementById('setting-node-condition-operator');
    const settingConditionValue = document.getElementById('setting-node-condition-value');

    const settingTransformGroup = document.getElementById('setting-transform-group');
    const settingTransformRules = document.getElementById('setting-node-transform-rules');

    const settingCodeGroup = document.getElementById('setting-code-group');
    const settingCodeLanguage = document.getElementById('setting-node-code-language');
    const settingCodeSnippet = document.getElementById('setting-node-code-snippet');

    const settingSwitchGroup = document.getElementById('setting-switch-group');
    const settingSwitchRules = document.getElementById('setting-node-switch-rules');



    // Database Action (Generic CRUD)
    const settingDbActionGroup = document.getElementById('setting-db-action-group');
    const settingDbTable = document.getElementById('setting-node-db-table');
    const settingDbOperation = document.getElementById('setting-node-db-operation');
    const settingDbWhere = document.getElementById('setting-node-db-where');
    const settingDbFields = document.getElementById('setting-node-db-fields');

    const settingWebhookPostGroup = document.getElementById('setting-webhookpost-group');
    const settingWebhookPostUrl = document.getElementById('setting-node-webhook-post-url');
    const settingWebhookPayload = document.getElementById('setting-node-webhook-payload');
    const settingWebhookPostHeaders = document.getElementById('setting-node-webhook-post-headers');

    const settingSlackGroup = document.getElementById('setting-slack-group');
    const settingSlackWebhook = document.getElementById('setting-node-slack-webhook');
    const settingSlackChannel = document.getElementById('setting-node-slack-channel');
    const settingSlackMessage = document.getElementById('setting-node-slack-message');

    const settingDiscordGroup = document.getElementById('setting-discord-group');
    const settingDiscordWebhook = document.getElementById('setting-node-discord-webhook');
    const settingDiscordUsername = document.getElementById('setting-node-discord-username');
    const settingDiscordMessage = document.getElementById('setting-node-discord-message');

    const settingJsonGroup = document.getElementById('setting-json-group');
    const settingJsonPath = document.getElementById('setting-node-json-path');

    const settingFilterGroup = document.getElementById('setting-filter-group');
    const settingFilterField = document.getElementById('setting-node-filter-field');
    const settingFilterOperator = document.getElementById('setting-node-filter-operator');
    const settingFilterValue = document.getElementById('setting-node-filter-value');

    const settingUtilityGroup = document.getElementById('setting-utility-group');
    const settingUtilityCommand = document.getElementById('setting-node-utility-command');

    const settingArtisanGroup = document.getElementById('setting-artisan-group');
    const settingArtisanCommand = document.getElementById('setting-node-artisan-command');
    const settingArtisanArgs = document.getElementById('setting-node-artisan-args');

    const btnDeleteNode = document.getElementById('delete-node-btn');

    // --- Init Logic ---
    const urlParams = new URLSearchParams(window.location.search);
    const templateParam = urlParams.get('template');

    if (templateParam && TEMPLATES[templateParam]) {
        setTimeout(() => {
            console.log('Auto-loading template:', templateParam);
            graphManager.loadTemplate(TEMPLATES[templateParam]);
            window.history.replaceState({}, document.title, window.location.pathname);
        }, 100);
    } else if (window.AGENT_INITIAL_STATE && window.AGENT_INITIAL_STATE.nodes && window.AGENT_INITIAL_STATE.nodes.length > 0) {
        setTimeout(() => {
            console.log('Loading saved state:', window.AGENT_INITIAL_STATE);
            graphManager.loadTemplate(window.AGENT_INITIAL_STATE);
        }, 100);
    }

    // --- Sidebar items ---
    document.querySelectorAll('.node-item').forEach(el => {
        el.addEventListener('dragstart', (e) => {
            e.dataTransfer.setData('type', el.dataset.type);
            e.dataTransfer.setData('label', el.dataset.label);
        });
    });

    // --- Callback Hooks ---
    graphManager.onNodeSelected = (node) => {
        settingsPlaceholder.classList.add('d-none');
        settingsPanel.classList.remove('d-none');
        settingTitle.innerText = node.label + ' Settings';
        settingLabel.value = node.label;

        // Ensure data object
        if (!node.data) node.data = {};

        // 0. Global Options
        if (settingContinueOnError) settingContinueOnError.checked = !!node.data.continue_on_error;

        // 1. AI Model
        const labelLower = node.label.toLowerCase();
        if (labelLower.includes('ai') || labelLower.includes('gpt') ||
            labelLower.includes('generation') || labelLower.includes('summarizer') ||
            labelLower.includes('writer')) {
            settingModelGroup.classList.remove('d-none');
            settingModel.value = node.data.model || 'gemma3:latest';
            if (settingAiPrompt) settingAiPrompt.value = node.data.system_prompt || '';
        } else {
            settingModelGroup.classList.add('d-none');
        }

        // 2. Schedule
        if (node.label.toLowerCase().includes('schedule')) {
            settingScheduleGroup.classList.remove('d-none');
            settingSchedule.value = node.data.schedule || '';
        } else {
            settingScheduleGroup.classList.add('d-none');
        }

        // 3. Email
        if (node.label.toLowerCase().includes('email')) {
            settingEmailGroup.classList.remove('d-none');
            settingEmailTo.value = node.data.email_to || '';
            settingEmailSubject.value = node.data.email_subject || '';

            if (settingEmailProvider) {
                const provider = node.data.email_provider || 'system';
                settingEmailProvider.value = provider;

                if (provider === 'smtp') {
                    settingEmailSmtpFields.classList.remove('d-none');
                    if (settingEmailSmtpHost) settingEmailSmtpHost.value = node.data.email_smtp_host || '';
                    if (settingEmailSmtpPort) settingEmailSmtpPort.value = node.data.email_smtp_port || '';
                    if (settingEmailSmtpUser) settingEmailSmtpUser.value = node.data.email_smtp_user || '';
                    if (settingEmailSmtpPass) settingEmailSmtpPass.value = node.data.email_smtp_pass || '';
                } else {
                    settingEmailSmtpFields.classList.add('d-none');
                }
            }
        } else {
            settingEmailGroup.classList.add('d-none');
        }

        // 4. Webhook
        if (node.label.toLowerCase().includes('webhook') || node.type === 'trigger' && !node.label.toLowerCase().includes('schedule')) {
            settingWebhookGroup.classList.remove('d-none');
            settingWebhookUrl.value = node.data.webhook_url || `https://api.immune.app/hooks/${window.AGENT_WEBSITE_ID}/${node.id}`;
        } else {
            settingWebhookGroup.classList.add('d-none');
        }

        // 5. Web Search
        if (node.label.toLowerCase().includes('search')) {
            settingSearchGroup.classList.remove('d-none');
            settingSearchQuery.value = node.data.search_query || '';
            if (settingSearchTimeLimit) settingSearchTimeLimit.value = node.data.search_timelimit || '';
            if (settingSearchRegion) settingSearchRegion.value = node.data.search_region || '';
            if (settingSearchMaxResults) settingSearchMaxResults.value = node.data.search_max_results || '10';
            if (settingSearchSafeSearch) settingSearchSafeSearch.value = node.data.search_safesearch || 'moderate';
        } else {
            settingSearchGroup.classList.add('d-none');
        }

        // 6. Scraper
        if (node.label.toLowerCase().includes('scrap')) {
            settingScraperGroup.classList.remove('d-none');
            settingScraperUrl.value = node.data.scraper_url || '';
            if (settingScraperUa) settingScraperUa.value = node.data.scraper_ua || 'default';
            if (settingScraperTimeout) settingScraperTimeout.value = node.data.scraper_timeout || '10';
        } else {
            settingScraperGroup.classList.add('d-none');
        }

        // 7. Article
        if (node.label.toLowerCase().includes('article')) {
            settingArticleGroup.classList.remove('d-none');
            settingArticleTitle.value = node.data.article_title || '';
            if (settingArticleLocale) settingArticleLocale.value = node.data.article_locale || 'en';
            settingArticleStatus.value = node.data.article_status || 'draft';
        } else {
            settingArticleGroup.classList.add('d-none');
        }

        // 8. HTTP
        if (node.label.toLowerCase().includes('http') && node.label.toLowerCase().includes('request')) {
            if (settingHttpGroup) {
                settingHttpGroup.classList.remove('d-none');
                if (settingHttpMethod) settingHttpMethod.value = node.data.http_method || 'GET';
                if (settingHttpUrl) settingHttpUrl.value = node.data.http_url || '';
                if (settingHttpHeaders) settingHttpHeaders.value = node.data.http_headers || '{}';
                if (settingHttpBody) settingHttpBody.value = node.data.http_body || '';
            }
        } else {
            if (settingHttpGroup) settingHttpGroup.classList.add('d-none');
        }

        // 9. Delay
        if (node.label.toLowerCase().includes('delay') || node.label.toLowerCase().includes('wait')) {
            if (settingDelayGroup) {
                settingDelayGroup.classList.remove('d-none');
                if (settingDelaySeconds) settingDelaySeconds.value = node.data.delay_seconds || '5';
            }
        } else {
            if (settingDelayGroup) settingDelayGroup.classList.add('d-none');
        }

        // For Loop
        if (node.label.toLowerCase().includes('for loop')) {
            if (settingForLoopGroup) {
                settingForLoopGroup.classList.remove('d-none');
                if (settingForLoopArray) settingForLoopArray.value = node.data.for_loop_array || '';
                if (settingForLoopItem) settingForLoopItem.value = node.data.for_loop_item || 'item';
            }
        } else {
            if (settingForLoopGroup) settingForLoopGroup.classList.add('d-none');
        }

        // 10. Conditional
        if (node.label.toLowerCase().includes('conditional') || node.label.toLowerCase().includes('if')) {
            if (settingConditionalGroup) {
                settingConditionalGroup.classList.remove('d-none');
                if (settingConditionField) settingConditionField.value = node.data.condition_field || '';
                if (settingConditionOperator) settingConditionOperator.value = node.data.condition_operator || '==';
                if (settingConditionValue) settingConditionValue.value = node.data.condition_value || '';
            }
        } else {
            if (settingConditionalGroup) settingConditionalGroup.classList.add('d-none');
        }

        // 11. Transform
        if (node.label.toLowerCase().includes('transform') || node.label.toLowerCase().includes('map')) {
            if (settingTransformGroup) {
                settingTransformGroup.classList.remove('d-none');
                if (settingTransformRules) settingTransformRules.value = node.data.transform_rules || '{}';
            }
        } else {
            if (settingTransformGroup) settingTransformGroup.classList.add('d-none');
        }

        // 12. Code
        const codeLabelLower = node.label.toLowerCase();
        if ((codeLabelLower.includes('code') && codeLabelLower.includes('execut')) || codeLabelLower.includes('python') || codeLabelLower.includes('javascript')) {
            if (settingCodeGroup) {
                settingCodeGroup.classList.remove('d-none');
                if (settingCodeLanguage) settingCodeLanguage.value = node.data.code_language || 'python';
                if (settingCodeSnippet) settingCodeSnippet.value = node.data.code_snippet || '';
            }
        } else {
            if (settingCodeGroup) settingCodeGroup.classList.add('d-none');
        }

        // 13. Switch
        if (node.label.toLowerCase().includes('switch')) {
            if (settingSwitchGroup) {
                settingSwitchGroup.classList.remove('d-none');
                if (settingSwitchRules) settingSwitchRules.value = node.data.switch_rules || '';
            }
        } else {
            if (settingSwitchGroup) settingSwitchGroup.classList.add('d-none');
        }        // 14. Webhook POST
        if (node.label.toLowerCase().includes('webhook') && node.label.toLowerCase().includes('post')) {
            if (settingWebhookPostGroup) {
                settingWebhookPostGroup.classList.remove('d-none');
                if (settingWebhookPostUrl) settingWebhookPostUrl.value = node.data.webhook_url || '';
                if (settingWebhookPayload) settingWebhookPayload.value = node.data.webhook_payload || '';
                if (settingWebhookPostHeaders) settingWebhookPostHeaders.value = node.data.webhook_headers || '{}';
            }
        } else {
            if (settingWebhookPostGroup) settingWebhookPostGroup.classList.add('d-none');
        }

        // 15. Slack
        if (node.label.toLowerCase().includes('slack')) {
            if (settingSlackGroup) {
                settingSlackGroup.classList.remove('d-none');
                if (settingSlackWebhook) settingSlackWebhook.value = node.data.slack_webhook || '';
                if (settingSlackChannel) settingSlackChannel.value = node.data.slack_channel || '';
                if (settingSlackMessage) settingSlackMessage.value = node.data.slack_message || '';
            }
        } else {
            if (settingSlackGroup) settingSlackGroup.classList.add('d-none');
        }

        // 16. Discord
        if (node.label.toLowerCase().includes('discord')) {
            if (settingDiscordGroup) {
                settingDiscordGroup.classList.remove('d-none');
                if (settingDiscordWebhook) settingDiscordWebhook.value = node.data.discord_webhook || '';
                if (settingDiscordUsername) settingDiscordUsername.value = node.data.discord_username || 'Workflow Bot';
                if (settingDiscordMessage) settingDiscordMessage.value = node.data.discord_message || '';
            }
        } else {
            if (settingDiscordGroup) settingDiscordGroup.classList.add('d-none');
        }

        // 17. JSON
        if (node.label.toLowerCase().includes('json') && node.label.toLowerCase().includes('parse')) {
            if (settingJsonGroup) {
                settingJsonGroup.classList.remove('d-none');
                if (settingJsonPath) settingJsonPath.value = node.data.json_path || '';
            }
        } else {
            if (settingJsonGroup) settingJsonGroup.classList.add('d-none');
        }

        // 18. Filter
        if (node.label.toLowerCase().includes('filter')) {
            if (settingFilterGroup) {
                settingFilterGroup.classList.remove('d-none');
                if (settingFilterField) settingFilterField.value = node.data.filter_field || '';
                if (settingFilterOperator) settingFilterOperator.value = node.data.filter_operator || 'contains';
                if (settingFilterValue) settingFilterValue.value = node.data.filter_value || '';
            }
        } else {
            if (settingFilterGroup) settingFilterGroup.classList.add('d-none');
        }

        // 19. Database Action (Generic CRUD)
        // Show if label contains 'database action' OR if node already has db_table/db_operation configured
        const labelLowerDb = node.label.toLowerCase();
        const hasDbConfig = node.data.db_table || node.data.db_operation;
        const isDbAction = (labelLowerDb.includes('database') && labelLowerDb.includes('action')) || hasDbConfig;

        if (isDbAction) {
            if (settingDbActionGroup) {
                settingDbActionGroup.classList.remove('d-none');
                if (settingDbTable) settingDbTable.value = node.data.db_table || 'articles';
                if (settingDbOperation) settingDbOperation.value = node.data.db_operation || 'create';
                if (settingDbWhere) settingDbWhere.value = node.data.db_where || '';
                if (settingDbFields) settingDbFields.value = node.data.db_fields || '{}';
            }
        } else {
            if (settingDbActionGroup) settingDbActionGroup.classList.add('d-none');
        }

        // 20. Utility Command
        if (node.label.toLowerCase().includes('utility')) {
            if (settingUtilityGroup) {
                settingUtilityGroup.classList.remove('d-none');
                if (settingUtilityCommand) settingUtilityCommand.value = node.data.utility_command || '';
            }
        } else {
            if (settingUtilityGroup) settingUtilityGroup.classList.add('d-none');
        }

        // 21. Artisan Command
        if (node.label.toLowerCase().includes('artisan')) {
            if (settingArtisanGroup) {
                settingArtisanGroup.classList.remove('d-none');
                if (settingArtisanCommand) settingArtisanCommand.value = node.data.artisan_command || '';
                if (settingArtisanArgs) settingArtisanArgs.value = node.data.artisan_args || '';
            }
        } else {
            if (settingArtisanGroup) settingArtisanGroup.classList.add('d-none');
        }

        // 22. Translate Content
        if (node.label.toLowerCase().includes('translate')) {
            if (settingTranslateGroup) {
                settingTranslateGroup.classList.remove('d-none');
                if (settingTranslateSourceLang) settingTranslateSourceLang.value = node.data.translate_source_lang || '';
                if (settingTranslateTargetLangs) settingTranslateTargetLangs.value = node.data.translate_target_langs || '';
                if (settingTranslateTitle) settingTranslateTitle.value = node.data.translate_title || '';
                if (settingTranslateArticleId) settingTranslateArticleId.value = node.data.translate_article_id || '';
            }
        } else {
            if (settingTranslateGroup) settingTranslateGroup.classList.add('d-none');
        }

        document.getElementById('settings-tab').click();
    };

    graphManager.onSelectionCleared = () => {
        settingsPanel.classList.add('d-none');
        settingsPlaceholder.classList.remove('d-none');
        document.getElementById('connection-settings-content')?.classList.add('d-none');
    };

    graphManager.onConnectionSelected = (conn, idx) => {
        settingsPlaceholder.classList.add('d-none');
        settingsPanel.classList.add('d-none');

        const connSettings = document.getElementById('connection-settings-content');
        if (connSettings) {
            connSettings.classList.remove('d-none');

            const fromNode = state.nodes.find(n => n.id === conn.from);
            const toNode = state.nodes.find(n => n.id === conn.to);
            const connTitle = document.getElementById('conn-settings-title');
            if (connTitle) connTitle.textContent = `${fromNode?.label || conn.from} → ${toNode?.label || conn.to}`;

            if (!conn.mapping) conn.mapping = { '*': 'prompt' };
            const sourceField = document.getElementById('conn-source-field');
            const targetField = document.getElementById('conn-target-field');
            if (sourceField && targetField) {
                const currentMapping = Object.entries(conn.mapping)[0] || ['*', 'prompt'];
                sourceField.value = currentMapping[0];
                targetField.value = currentMapping[1];
            }
        }
        document.getElementById('settings-tab').click();
    };

    // --- Settings Update Logic ---
    function updateNodeData(key, value) {
        if (state.selectedNodeId) {
            const node = state.nodes.find(n => n.id === state.selectedNodeId);
            if (node) {
                if (!node.data) node.data = {};
                node.data[key] = value;
            }
        }
    }

    // Bind settings events
    if (settingLabel) settingLabel.addEventListener('input', (e) => {
        if (state.selectedNodeId) {
            const node = state.nodes.find(n => n.id === state.selectedNodeId);
            if (node) {
                node.label = e.target.value;
                const el = document.getElementById(node.id);
                if (el) {
                    const labelSpan = el.querySelector('.node-label-text');
                    if (labelSpan) labelSpan.textContent = node.label;
                }
                settingTitle.innerText = node.label + ' Settings';
            }
        }
    });

    if (btnDeleteNode) {
        btnDeleteNode.addEventListener('click', () => {
            if (state.selectedNodeId) {
                if (confirm('Delete this node?')) {
                    graphManager.deleteNode(state.selectedNodeId);
                }
            }
        });
    }

    // Generic bindings
    if (settingContinueOnError) settingContinueOnError.addEventListener('change', (e) => updateNodeData('continue_on_error', e.target.checked));
    if (settingModel) settingModel.addEventListener('change', (e) => updateNodeData('model', e.target.value));
    if (settingAiPrompt) settingAiPrompt.addEventListener('input', (e) => updateNodeData('system_prompt', e.target.value));
    if (settingSchedule) settingSchedule.addEventListener('input', (e) => updateNodeData('schedule', e.target.value));
    if (settingEmailTo) settingEmailTo.addEventListener('input', (e) => updateNodeData('email_to', e.target.value));
    if (settingEmailSubject) settingEmailSubject.addEventListener('input', (e) => updateNodeData('email_subject', e.target.value));

    const settingWorkflowId = document.getElementById('setting-node-workflow-id');
    if (settingWorkflowId) settingWorkflowId.addEventListener('input', (e) => updateNodeData('workflow_id', e.target.value));

    if (settingEmailProvider) {
        settingEmailProvider.addEventListener('change', (e) => {
            const val = e.target.value;
            updateNodeData('email_provider', val);
            if (val === 'smtp') settingEmailSmtpFields.classList.remove('d-none');
            else settingEmailSmtpFields.classList.add('d-none');
        });
    }
    if (settingEmailSmtpHost) settingEmailSmtpHost.addEventListener('input', (e) => updateNodeData('email_smtp_host', e.target.value));
    if (settingEmailSmtpPort) settingEmailSmtpPort.addEventListener('input', (e) => updateNodeData('email_smtp_port', e.target.value));
    if (settingEmailSmtpUser) settingEmailSmtpUser.addEventListener('input', (e) => updateNodeData('email_smtp_user', e.target.value));
    if (settingEmailSmtpPass) settingEmailSmtpPass.addEventListener('input', (e) => updateNodeData('email_smtp_pass', e.target.value));
    if (settingSearchQuery) settingSearchQuery.addEventListener('input', (e) => updateNodeData('search_query', e.target.value));
    if (settingSearchTimeLimit) settingSearchTimeLimit.addEventListener('change', (e) => updateNodeData('search_timelimit', e.target.value));
    if (settingSearchRegion) settingSearchRegion.addEventListener('input', (e) => updateNodeData('search_region', e.target.value));
    if (settingSearchMaxResults) settingSearchMaxResults.addEventListener('input', (e) => updateNodeData('search_max_results', e.target.value));
    if (settingSearchSafeSearch) settingSearchSafeSearch.addEventListener('change', (e) => updateNodeData('search_safesearch', e.target.value));
    if (settingScraperUrl) settingScraperUrl.addEventListener('input', (e) => updateNodeData('scraper_url', e.target.value));
    if (settingScraperUa) settingScraperUa.addEventListener('change', (e) => updateNodeData('scraper_ua', e.target.value));
    if (settingScraperTimeout) settingScraperTimeout.addEventListener('input', (e) => updateNodeData('scraper_timeout', e.target.value));
    if (settingArticleTitle) settingArticleTitle.addEventListener('input', (e) => updateNodeData('article_title', e.target.value));
    if (settingArticleLocale) settingArticleLocale.addEventListener('input', (e) => updateNodeData('article_locale', e.target.value));
    if (settingArticleStatus) settingArticleStatus.addEventListener('change', (e) => updateNodeData('article_status', e.target.value));
    
    if (settingTranslateSourceLang) settingTranslateSourceLang.addEventListener('input', (e) => updateNodeData('translate_source_lang', e.target.value));
    if (settingTranslateTargetLangs) settingTranslateTargetLangs.addEventListener('input', (e) => updateNodeData('translate_target_langs', e.target.value));
    if (settingTranslateTitle) settingTranslateTitle.addEventListener('input', (e) => updateNodeData('translate_title', e.target.value));
    if (settingTranslateArticleId) settingTranslateArticleId.addEventListener('input', (e) => updateNodeData('translate_article_id', e.target.value));

    if (settingHttpMethod) settingHttpMethod.addEventListener('change', (e) => updateNodeData('http_method', e.target.value));
    if (settingHttpUrl) settingHttpUrl.addEventListener('input', (e) => updateNodeData('http_url', e.target.value));
    if (settingHttpHeaders) settingHttpHeaders.addEventListener('input', (e) => updateNodeData('http_headers', e.target.value));
    if (settingHttpBody) settingHttpBody.addEventListener('input', (e) => updateNodeData('http_body', e.target.value));
    if (settingDelaySeconds) settingDelaySeconds.addEventListener('input', (e) => updateNodeData('delay_seconds', e.target.value));
    if (settingForLoopArray) settingForLoopArray.addEventListener('input', (e) => updateNodeData('for_loop_array', e.target.value));
    if (settingForLoopItem) settingForLoopItem.addEventListener('input', (e) => updateNodeData('for_loop_item', e.target.value));
    if (settingConditionField) settingConditionField.addEventListener('input', (e) => updateNodeData('condition_field', e.target.value));
    if (settingConditionOperator) settingConditionOperator.addEventListener('change', (e) => updateNodeData('condition_operator', e.target.value));
    if (settingConditionValue) settingConditionValue.addEventListener('input', (e) => updateNodeData('condition_value', e.target.value));
    if (settingTransformRules) settingTransformRules.addEventListener('input', (e) => updateNodeData('transform_rules', e.target.value));
    if (settingCodeLanguage) settingCodeLanguage.addEventListener('change', (e) => updateNodeData('code_language', e.target.value));
    if (settingCodeSnippet) settingCodeSnippet.addEventListener('input', (e) => updateNodeData('code_snippet', e.target.value));

    if (settingSwitchRules) {
        settingSwitchRules.addEventListener('input', (e) => {
            updateNodeData('switch_rules', e.target.value);
            if (graphManager.state.selectedNodeId) {
                graphManager.reRenderNode(graphManager.state.selectedNodeId);
            }
        });
    }

    if (settingWebhookPostUrl) settingWebhookPostUrl.addEventListener('input', (e) => updateNodeData('webhook_url', e.target.value));
    if (settingWebhookPayload) settingWebhookPayload.addEventListener('input', (e) => updateNodeData('webhook_payload', e.target.value));
    if (settingWebhookPostHeaders) settingWebhookPostHeaders.addEventListener('input', (e) => updateNodeData('webhook_headers', e.target.value));
    if (settingSlackWebhook) settingSlackWebhook.addEventListener('input', (e) => updateNodeData('slack_webhook', e.target.value));
    if (settingSlackChannel) settingSlackChannel.addEventListener('input', (e) => updateNodeData('slack_channel', e.target.value));
    if (settingSlackMessage) settingSlackMessage.addEventListener('input', (e) => updateNodeData('slack_message', e.target.value));
    if (settingDiscordWebhook) settingDiscordWebhook.addEventListener('input', (e) => updateNodeData('discord_webhook', e.target.value));
    if (settingDiscordUsername) settingDiscordUsername.addEventListener('input', (e) => updateNodeData('discord_username', e.target.value));
    if (settingDiscordMessage) settingDiscordMessage.addEventListener('input', (e) => updateNodeData('discord_message', e.target.value));
    if (settingJsonPath) settingJsonPath.addEventListener('input', (e) => updateNodeData('json_path', e.target.value));
    if (settingFilterField) settingFilterField.addEventListener('input', (e) => updateNodeData('filter_field', e.target.value));
    if (settingFilterOperator) settingFilterOperator.addEventListener('change', (e) => updateNodeData('filter_operator', e.target.value));
    if (settingFilterValue) settingFilterValue.addEventListener('input', (e) => updateNodeData('filter_value', e.target.value));
    if (settingUtilityCommand) settingUtilityCommand.addEventListener('input', (e) => updateNodeData('utility_command', e.target.value));
    if (settingArtisanCommand) settingArtisanCommand.addEventListener('input', (e) => updateNodeData('artisan_command', e.target.value));
    if (settingArtisanArgs) settingArtisanArgs.addEventListener('input', (e) => updateNodeData('artisan_args', e.target.value));

    // Database Action (Generic CRUD) bindings
    if (settingDbTable) settingDbTable.addEventListener('change', (e) => updateNodeData('db_table', e.target.value));
    if (settingDbOperation) settingDbOperation.addEventListener('change', (e) => updateNodeData('db_operation', e.target.value));
    if (settingDbWhere) settingDbWhere.addEventListener('input', (e) => updateNodeData('db_where', e.target.value));
    if (settingDbFields) settingDbFields.addEventListener('input', (e) => updateNodeData('db_fields', e.target.value));

    // Connection settings
    const connSourceField = document.getElementById('conn-source-field');
    const connTargetField = document.getElementById('conn-target-field');
    const deleteConnectionBtn = document.getElementById('delete-connection-btn');

    function updateConnectionMapping() {
        if (state.selectedConnectionIdx !== null) {
            const conn = state.connections[state.selectedConnectionIdx];
            if (conn && connSourceField && connTargetField) {
                conn.mapping = {
                    [connSourceField.value]: connTargetField.value
                };
            }
        }
    }
    if (connSourceField) connSourceField.addEventListener('change', updateConnectionMapping);
    if (connTargetField) connTargetField.addEventListener('change', updateConnectionMapping);
    if (deleteConnectionBtn) {
        deleteConnectionBtn.addEventListener('click', () => {
            if (state.selectedConnectionIdx !== null) {
                graphManager.deleteConnection(state.selectedConnectionIdx);
            }
        });
    }

    // --- Template Buttons ---
    document.querySelectorAll('.template-trigger').forEach(el => {
        el.addEventListener('click', (e) => {
            e.preventDefault();
            const templateKey = el.dataset.template;
            if (TEMPLATES[templateKey]) {
                if (confirm('This will overwrite your current workflow. Continue?')) {
                    graphManager.loadTemplate(TEMPLATES[templateKey]);
                }
            }
        });
    });

    // --- Save Logic ---
    const btnSave = document.getElementById('btn-save-agent');
    const saveIndicator = document.getElementById('save-indicator');

    if (btnSave) {
        btnSave.addEventListener('click', async () => {
            btnSave.disabled = true;
            saveIndicator.classList.remove('d-none');

            const workflow = {
                nodes: graphManager.state.nodes,
                connections: graphManager.state.connections
            };

            try {
                const response = await fetch(window.AGENT_SAVE_URL, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
                    },
                    body: JSON.stringify({ workflow })
                });

                const res = await response.json();
                if (res.success) {
                    // alert('Agent saved successfully!');
                } else {
                    alert('Failed to save');
                }
            } catch (e) {
                console.error(e);
                alert('Error saving agent');
            } finally {
                btnSave.disabled = false;
                saveIndicator.classList.add('d-none');
            }
        });
    }

    // --- Run Logic ---
    let currentRunReqId = null;
    const btnRun = document.getElementById('btn-run-agent');
    const btnStop = document.getElementById('btn-stop-agent');

    if (btnStop) {
        btnStop.addEventListener('click', async () => {
            if (!currentRunReqId) return;
            const spinner = btnStop.querySelector('.stop-spinner');
            if (spinner) spinner.classList.remove('d-none');

            try {
                // Determine the base URL from AGENT_RUN_URL
                const stopUrl = window.AGENT_RUN_URL.split('/run')[0] + '/execution/' + currentRunReqId + '/stop';

                const response = await fetch(stopUrl, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
                    }
                });
                const res = await response.json();
                if (!res.success) {
                    console.error('Failed to stop execution:', res.error);
                }
            } catch (e) {
                console.error('Error stopping workflow request:', e);
            } finally {
                if (spinner) spinner.classList.add('d-none');
            }
        });
    }

    if (btnRun) {
        btnRun.addEventListener('click', async () => {
            if (confirm('Deploy and run this workflow now?')) {
                try {
                    // 1. Scan for variables
                    const variableRegex = /\{\{([a-zA-Z0-9_]+)\}\}/g; // Simple regex for {{var}}
                    const variables = new Set();
                    const nodeDataStrings = graphManager.state.nodes.map(n => JSON.stringify(n.data || {}));

                    nodeDataStrings.forEach(str => {
                        let match;
                        while ((match = variableRegex.exec(str)) !== null) {
                            variables.add(match[1]);
                        }
                    });

                    const definedItems = new Set(['video_path', 'article_content', 'results', 'item', 'urls', 'content']);
                    graphManager.state.nodes.forEach(n => {
                        const data = n.data || {};
                        if (data.for_loop_item) definedItems.add(data.for_loop_item);
                    });

                    // Prompt for inputs
                    const inputs = {};
                    for (const variable of variables) {
                        if (definedItems.has(variable)) continue;

                        const value = prompt(`Enter value for '${variable}' (leave blank to skip):`);
                        if (value === null) {
                            alert('Run cancelled.');
                            return;
                        }
                        if (value.trim() !== '') {
                            inputs[variable] = value;
                        }
                    }

                    const workflow = {
                        nodes: graphManager.state.nodes,
                        connections: graphManager.state.connections
                    };

                    // Clear statuses
                    document.querySelectorAll('.agent-node').forEach(el => {
                        el.classList.remove('status-pending', 'status-running', 'status-success', 'status-error');
                        const badge = el.querySelector('.node-status-badge');
                        if (badge) badge.remove();
                    });

                    btnRun.classList.add('is-running');
                    btnRun.classList.add('d-none');
                    if (btnStop) btnStop.classList.remove('d-none');

                    const response = await fetch(window.AGENT_RUN_URL, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
                        },
                        credentials: 'same-origin',
                        body: JSON.stringify({ workflow, inputs }) // Send inputs
                    });

                    if (!response.ok) {
                        throw new Error(`HTTP Error: ${response.status}`);
                    }

                    const res = await response.json();
                    if (res.success) {
                        currentRunReqId = res.req_id;
                        // Mark pending
                        graphManager.state.nodes.forEach(node => {
                            const el = document.getElementById(node.id);
                            if (el) el.classList.add('status-pending');
                        });

                        // Show UI
                        const liveSection = document.getElementById('live-execution-section');
                        const historySection = document.getElementById('execution-history-section');
                        if (liveSection) {
                            liveSection.classList.remove('d-none');
                            document.getElementById('current-node-label').textContent = 'Starting...';
                            document.getElementById('progress-count').textContent = `0/${state.nodes.length}`;
                            document.getElementById('progress-fill').style.width = '0%';
                            document.getElementById('execution-live-log').innerHTML = '';
                        }
                        if (historySection) historySection.classList.add('d-none');

                        // Switch tab
                        const monitorTab = document.getElementById('monitor-tab');
                        if (monitorTab) monitorTab.click();

                        // Start timer (simplistic version locally)
                        let startTime = Date.now();
                        let timerInterval = setInterval(() => {
                            const timerEl = document.getElementById('execution-timer');
                            if (!timerEl) return;
                            const elapsed = Math.floor((Date.now() - startTime) / 1000);
                            const mins = Math.floor(elapsed / 60).toString().padStart(2, '0');
                            const secs = (elapsed % 60).toString().padStart(2, '0');
                            timerEl.textContent = `${mins}:${secs}`;
                        }, 1000);

                        // Polling
                        socketHandler.startPolling(res.req_id, (finalStatus) => {
                            clearInterval(timerInterval);
                            btnRun.classList.remove('is-running', 'd-none');
                            if (btnStop) btnStop.classList.add('d-none');
                            currentRunReqId = null;

                            const progressFill = document.getElementById('progress-fill');
                            if (progressFill) {
                                progressFill.classList.remove('running');
                                if (finalStatus === 'completed' || finalStatus === 'success') {
                                    progressFill.style.width = '100%';
                                }
                            }

                            setTimeout(() => {
                                if (liveSection) liveSection.classList.add('d-none');
                                if (historySection) historySection.classList.remove('d-none');
                            }, 3000);
                        });

                    } else {
                        alert('Failed to queue execution: ' + (res.error || 'Unknown error'));
                        btnRun.classList.remove('is-running', 'd-none');
                        if (btnStop) btnStop.classList.add('d-none');
                    }
                } catch (e) {
                    console.error('Run workflow exception:', e);
                    alert('Error running workflow: ' + (e.message || e));
                    btnRun.classList.remove('is-running', 'd-none');
                    if (btnStop) btnStop.classList.add('d-none');
                }
            }
        });
    }

    // --- init AI Chat ---
    Immune.boot();
    Chat.init({
        input: '#user_query',
        sendBtn: '#sndCht',
        chatList: '#chat-list',
        scrollContainer: '#c_history',
        convId: '#conversation_id',
        reqId: '#req_id'
    });

    // --- Dynamic Workflow Generation ---
    Immune.bus.on('net:workflow_generated', (data) => {
        if (data.workflow) {
            console.log('Received generated workflow:', data.workflow);
            // Optional: Confirm with user before overwriting?
            // For now, auto-load as it's a direct response to a "create workflow" request
            graphManager.loadTemplate(data.workflow);

            // Show a toast or notification
            // If you have a toast system: Toast.success('Workflow generated!');
        }
    });
});
