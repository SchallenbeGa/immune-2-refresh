<!-- Enhanced article fragment -->
<x-article.layout>
    <header style="display:flex;align-items:center;gap:12px;margin-bottom:8px;">
        <h2 style="margin:0">Fraud Detection Logic <span class="aw-badge"
                style="margin-left:8px;font-size:11px">Security</span></h2>
    </header>

    <section class="aw-body">
        <div class="aw-sub">Analyzing patterns to detect anomalies in transaction streams.</div>

        <h2>Overview</h2>
        <p>
            In modern fintech applications, detecting fraud in real-time is crucial. We use a combination of velocity
            checks, IP analysis, and behavioral patterns to flag suspicious activities.
            Below is a breakdown of how the system performs under load.
        </p>

        <div class="aw-widgets" aria-hidden="false">
            <div class="aw-card" role="region" aria-label="System Health">
                <strong>System Integrity</strong>
                <p style="margin:6px 0 0;">Current Threat Level: <strong>Low</strong></p>

                <!-- Threat gauge: Low is good (high integrity), so let's show integrity -->
                <x-blocks.gauge value="98" max="100" label="Integrity" color="#10b981">
                    System running optimally
                </x-blocks.gauge>
            </div>

            <div class="aw-card" role="region" aria-label="Detection Accuracy">
                <strong>Detection Accuracy (Last 24h)</strong>
                <!-- Data: [Hour, Accuracy%] -->
                <x-blocks.chart :data="[[0, 92], [4, 94], [8, 91], [12, 96], [16, 98], [20, 99], [24, 97]]"
                    label="Accuracy Chart" color="#3b82f6" />
                <div style="font-size:12px;margin-top:6px;">Model retraining occurs every 4
                    hours.</div>
            </div>
        </div>

        <h2>Key Indicators</h2>
        <ul>
            <li><strong>Velocity:</strong> Multiple high-value transactions in short succession.</li>
            <li><strong>Geolocation:</strong> Impossible travel speed between login locations.</li>
            <li><strong>Device Fingerprint:</strong> Mismatched user-agent or inconsistencies in TCP/IP stack.</li>
        </ul>

        <x-article.tip title="Implementation Detail">
            When implementing IP geolocation checks, always allow for a "grace period" or fuzzy matching for users near
            border regions or using mobile networks that rotate IPs frequently.
        </x-article.tip>

        <h2>Code Snippet</h2>
        <pre
            style="background:rgba(0,0,0,0.3);padding:12px;border-radius:6px;overflow-x:auto;font-size:13px;color:#cbd5e1"><code>
if ($transaction->velocity > $threshold) {
    RiskEngine::flag($transaction, Reason::VELOCITY);
}
    </code></pre>

        <h2>Conclusion</h2>
        <p>
            Building a robust fraud detection engine requires constant tuning. By visualizing key metrics like integrity
            and accuracy, we ensure the system remains effective against evolving threats.
        </p>

        <div class="aw-footnote">Generated via Article Factory.</div>
    </section>
</x-article.layout>