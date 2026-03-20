
export const TEMPLATES = {
    basic_qa: {
        nodes: [
            { id: 'node_1', type: 'trigger', label: 'Webhook Start', x: 100, y: 150, data: { webhook_url: '/hooks/receive/1' } },
            { id: 'node_2', type: 'action', label: 'AI Generation', x: 400, y: 150, data: { model: 'gemma3:latest' } },
            { id: 'node_3', type: 'action', label: 'Response', x: 700, y: 150, data: {} }
        ],
        connections: [
            { from: 'node_1', to: 'node_2' },
            { from: 'node_2', to: 'node_3' }
        ]
    },
    support_triage: {
        nodes: [
            { id: 'node_1', type: 'trigger', label: 'New Ticket (Webhook)', x: 100, y: 200, data: { webhook_url: '/hooks/receive/triage' } },
            { id: 'node_2', type: 'action', label: 'AI Classification', x: 400, y: 100, data: { model: 'gemma3:latest' } },
            { id: 'node_3', type: 'action', label: 'Database (Store)', x: 700, y: 100, data: {} },
            { id: 'node_4', type: 'action', label: 'Send Email', x: 700, y: 300, data: { email_to: 'support@company.com', email_subject: 'New Ticket Alert' } }
        ],
        connections: [
            { from: 'node_1', to: 'node_2' },
            { from: 'node_2', to: 'node_3' },
            { from: 'node_1', to: 'node_4' }
        ]
    },
    scheduled_summary: {
        nodes: [
            { id: 'node_1', type: 'trigger', label: 'Schedule (8:00 AM)', x: 100, y: 150, data: { schedule: '0 8 * * *' } },
            { id: 'node_2', type: 'action', label: 'Web Search', x: 400, y: 150, data: { search_query: 'Latest industry news' } },
            { id: 'node_3', type: 'action', label: 'AI Summarizer', x: 700, y: 150, data: { model: 'qwen3:0.6b' } },
            { id: 'node_4', type: 'action', label: 'Email Report', x: 1000, y: 150, data: { email_to: 'me@example.com', email_subject: 'Daily Digest' } }
        ],
        connections: [
            { from: 'node_1', to: 'node_2' },
            { from: 'node_2', to: 'node_3' },
            { from: 'node_3', to: 'node_4' }
        ]
    },
    news_automator: {
        nodes: [
            { id: 'node_1', type: 'trigger', label: 'Schedule (Every 6h)', x: 50, y: 200, data: { schedule: '0 */6 * * *' } },
            { id: 'node_2', type: 'action', label: 'Web Search', x: 300, y: 200, data: { search_query: 'AI Technology Trends' } },
            { id: 'node_3', type: 'action', label: 'URL Scraper', x: 550, y: 200, data: {} },
            { id: 'node_4', type: 'action', label: 'AI Writer', x: 800, y: 200, data: { model: 'gemma3:latest' } },
            { id: 'node_5', type: 'action', label: 'Create Article', x: 1050, y: 200, data: { article_status: 'draft' } }
        ],
        connections: [
            { from: 'node_1', to: 'node_2' },
            { from: 'node_2', to: 'node_3' },
            { from: 'node_3', to: 'node_4' },
            { from: 'node_4', to: 'node_5' }
        ]
    }
};
