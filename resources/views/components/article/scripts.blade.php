<script>
(function() {
    function initArticleWidgets(root = document.body) {
        // 1. Initialize Tips
        const tips = root.querySelectorAll('.js-article-tip:not([data-initialized])');
        tips.forEach(tip => {
            tip.setAttribute('data-initialized', 'true');
            tip.addEventListener('click', () => {
                const expanded = tip.getAttribute('aria-expanded') === 'true';
                tip.setAttribute('aria-expanded', String(!expanded));
            });
            tip.addEventListener('keypress', (e) => {
                if (e.key === 'Enter' || e.key === ' ') tip.click();
            });
        });

        // 2. Initialize Gauges
        const gauges = root.querySelectorAll('.js-article-gauge:not([data-initialized])');
        gauges.forEach(gauge => {
            gauge.setAttribute('data-initialized', 'true');
            const arc = gauge.querySelector('.js-gauge-arc');
            const text = gauge.querySelector('.js-gauge-text');
            const value = parseFloat(gauge.dataset.value);
            const max = parseFloat(gauge.dataset.max);

            if (!arc || !text) return;

            // Simple animation
            setTimeout(() => {
                const pct = Math.min(1, value / max);
                const total = 500; // path length
                const show = Math.round(total * pct);
                arc.style.transition = 'stroke-dasharray 1s ease-out';
                arc.setAttribute('stroke-dasharray', `${show} ${total-show}`);
                text.textContent = Math.round(pct * 100) + '%';
            }, 500);
        });

        // 3. Initialize Charts
        const charts = root.querySelectorAll('.js-article-chart:not([data-initialized])');
        charts.forEach(chart => {
            chart.setAttribute('data-initialized', 'true');
            const dataJSON = chart.dataset.json;
            if (!dataJSON) return;

            try {
                const data = JSON.parse(dataJSON);
                const color = chart.dataset.color || '#ff6b35';
                if (data.length > 0) {
                    drawChart(chart, data, color);
                }
            } catch (e) {
                console.error("Failed to parse chart data", e);
            }
        });
    }

    function drawChart(svg, data, color) {
        const w = 600, h = 200, pad = 36;
        const svgNS = "http://www.w3.org/2000/svg";

        // Background lines
        for (let g = 0; g <= 4; g++) {
            const y = pad + (h - 2 * pad) * (g / 4);
            const line = document.createElementNS(svgNS, "line");
            line.setAttribute("x1", pad);
            line.setAttribute("x2", w - pad);
            line.setAttribute("y1", y);
            line.setAttribute("y2", y);
            line.setAttribute("stroke", "rgba(255,255,255,0.03)");
            line.setAttribute("stroke-width", "1");
            svg.appendChild(line);
        }

        // Calculate scales
        const xs = data.map(d => d[0]);
        const ys = data.map(d => d[1]);
        const minX = Math.min(...xs),
            maxX = Math.max(...xs);
        const minY = Math.min(...ys),
            maxY = Math.max(...ys);
        const rangeX = maxX - minX || 1;
        const rangeY = maxY - minY || 1; // avoid div by zero

        // Path
        const path = document.createElementNS(svgNS, "path");
        let d = "";
        data.forEach((pt, i) => {
            const x = pad + (w - 2 * pad) * ((pt[0] - minX) / rangeX);
            const y = pad + (h - 2 * pad) * (1 - (pt[1] - minY) / rangeY); // invert Y
            d += (i === 0 ? `M ${x} ${y}` : ` L ${x} ${y}`);
        });

        path.setAttribute("d", d);
        path.setAttribute("fill", "none");
        path.setAttribute("stroke", color);
        path.setAttribute("stroke-width", "2");
        svg.appendChild(path);

        // Dots & Tooltips
        data.forEach((pt) => {
            const x = pad + (w - 2 * pad) * ((pt[0] - minX) / rangeX);
            const y = pad + (h - 2 * pad) * (1 - (pt[1] - minY) / rangeY);

            const c = document.createElementNS(svgNS, "circle");
            c.setAttribute("cx", x);
            c.setAttribute("cy", y);
            c.setAttribute("r", 4);
            c.setAttribute("fill", "#fff");
            c.setAttribute("opacity", "0.8");

            // Simple title for tooltip
            const title = document.createElementNS(svgNS, "title");
            title.textContent = `X: ${pt[0]}, Y: ${pt[1]}`;
            c.appendChild(title);

            svg.appendChild(c);
        });
    }

    // Initial load
    initArticleWidgets();

    // Watch for dynamic changes (Visual Editor support)
    const observer = new MutationObserver((mutations) => {
        mutations.forEach((mutation) => {
            mutation.addedNodes.forEach((node) => {
                if (node.nodeType === 1) { // ELEMENT_NODE
                    initArticleWidgets(node);
                    // Also check if the node itself is a widget container or contains widgets
                    if (node.querySelectorAll) {
                        initArticleWidgets(node);
                    }
                }
            });
        });
    });

    observer.observe(document.body, {
        childList: true,
        subtree: true
    });
})();
</script>