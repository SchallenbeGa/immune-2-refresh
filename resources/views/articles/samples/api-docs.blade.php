<x-article.layout>
    <header style="display:flex;align-items:center;gap:12px;margin-bottom:8px;">
        <h2 style="margin:0">API v2 Reference <span class="aw-badge" style="margin-left:8px;font-size:11px">Docs</span>
        </h2>
    </header>

    <section class="aw-body">
        <div class="aw-sub">Documentation for the Immune System external API.</div>

        <h2>Authentication</h2>
        <p>
            All API requests must include a Bearer Token in the authorization header.
            <code>Authorization: Bearer &lt;token&gt;</code>
        </p>

        <div class="aw-widgets" aria-hidden="false">
            <div class="aw-card" role="region" aria-label="Rate Limits">
                <strong>Rate Limits</strong>
                <p style="margin:6px 0 0;">Quota Usage: <strong>850 / 1000</strong></p>

                <!-- Usage gauge -->
                <x-blocks.gauge value="850" max="1000" label="Quota Used" color="#eab308">
                    Resets in 14 minutes
                </x-blocks.gauge>
            </div>

            <div class="aw-card" role="region" aria-label="Latency">
                <strong>Avg Response Time (ms)</strong>
                <!-- Data: [Req, ms] -->
                <x-blocks.chart :data="[[1, 45], [10, 48], [20, 52], [30, 120], [40, 50], [50, 49]]" label="Latency"
                    color="#6366f1" />
                <div style="font-size:12px;margin-top:6px;">Spike detected at request #30
                    (Cold Start).</div>
            </div>
        </div>

        <h2>Endpoints</h2>

        <h3>GET /articles</h3>
        <p>Retrieves a paginated list of articles.</p>
        <ul>
            <li><strong>page</strong>: (int) Page number</li>
            <li><strong>limit</strong>: (int) Items per page (max 100)</li>
        </ul>

        <h3>POST /articles/check</h3>
        <p>Validates article content against community guidelines.</p>

        <x-article.tip title="Deprecation Notice">
            The v1 endpoint <code>/api/legacy/posts</code> will be sunset on Dec 31st. Please migrate to v2 immediately
            to avoid service interruption.
        </x-article.tip>

        <h2>Error Codes</h2>
        <table style="width:100%;text-align:left;border-collapse:collapse;margin-top:12px;font-size:14px;">
            <thead>
                <tr style="border-bottom:1px solid rgba(255,255,255,0.1)">
                    <th style="padding:8px">Code</th>
                    <th style="padding:8px">Description</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td style="padding:8px">401</td>
                    <td style="padding:8px">Unauthorized - Invalid Token</td>
                </tr>
                <tr>
                    <td style="padding:8px">429</td>
                    <td style="padding:8px">Too Many Requests</td>
                </tr>
                <tr>
                    <td style="padding:8px">500</td>
                    <td style="padding:8px">Internal Server Error</td>
                </tr>
            </tbody>
        </table>

        <div class="aw-footnote">API Documentation Sample.</div>
    </section>
</x-article.layout>