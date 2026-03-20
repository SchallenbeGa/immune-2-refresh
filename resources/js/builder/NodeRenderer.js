
export class NodeRenderer {
    static render(node) {
        const el = document.createElement('div');
        el.className = 'agent-node';
        el.id = node.id;
        el.style.left = node.x + 'px';
        el.style.top = node.y + 'px';

        // Add data-type for easier querying if needed
        el.dataset.type = node.type;

        let outputPortsHTML = '';
        if (node.label.toLowerCase().includes('switch')) {
            let rules = [];
            try {
                if (node.data && node.data.switch_rules) {
                    rules = JSON.parse(node.data.switch_rules);
                    if (!Array.isArray(rules)) rules = [];
                }
            } catch (e) { }

            const totalPorts = rules.length + 1;
            for (let i = 0; i < rules.length; i++) {
                const leftPerc = ((i + 1) * 100) / (totalPorts + 1);
                outputPortsHTML += `<div class="node-port output" data-port="${i}" title="Branch ${i}" style="left: ${leftPerc}%;"></div>`;
            }
            const fallbackPerc = (totalPorts * 100) / (totalPorts + 1);
            outputPortsHTML += `<div class="node-port output fallback-port" data-port="${rules.length}" title="Fallback" style="left: ${fallbackPerc}%; border-style: dashed;"></div>`;
        } else {
            outputPortsHTML = `<div class="node-port output" data-port="0" title="Output: ${this.getPortInfo(node.label).out}"></div>`;
        }

        el.innerHTML = `
            <div class="agent-node-header">
                <span class="node-label-text">${node.label}</span>
                <i class="bi bi-${this.getIconForLabel(node.label, node.type)}"></i>
            </div>
            <div class="agent-node-body">
                <div class="text-muted small">ID: ${node.id}</div>
            </div>
            ${node.type !== 'trigger' ? `<div class="node-port input" title="Input: ${this.getPortInfo(node.label).in}"></div>` : ''}
            ${outputPortsHTML}
        `;

        return el;
    }

    static getIconForLabel(label, type) {
        const l = label.toLowerCase();
        if (l.includes('search')) return 'search';
        if (l.includes('scrap')) return 'cloud-download';
        if (l.includes('article')) return 'file-earmark-text';
        if (l.includes('email')) return 'envelope';
        if (l.includes('database')) return 'database';
        if (l.includes('schedule')) return 'clock';
        if (l.includes('ai') || l.includes('gpt')) return 'stars';
        if (l.includes('webhook')) return 'lightning-charge';
        if (l.includes('switch')) return 'diagram-2';
        return type === 'trigger' ? 'lightning' : 'gear';
    }

    static getPortInfo(label) {
        const l = label.toLowerCase();
        if (l.includes('ai') || l.includes('gpt')) return { in: 'String (Prompt)', out: 'String (Text)' };
        if (l.includes('search')) return { in: 'String (Query)', out: 'List<Result> (JSON)' };
        if (l.includes('scrap')) return { in: 'String (URL)', out: 'String (Content)' };
        if (l.includes('email')) return { in: 'Object (Data)', out: 'Boolean (Success)' };
        if (l.includes('article')) return { in: 'String (Content)', out: 'Object (Article)' };
        if (l.includes('webhook')) return { in: 'None', out: 'Object (Payload)' };
        if (l.includes('schedule')) return { in: 'None', out: 'String (Timestamp)' };
        if (l.includes('switch')) return { in: 'Any', out: 'Any (Routed)' };
        return { in: 'Any', out: 'Any' };
    }
}
