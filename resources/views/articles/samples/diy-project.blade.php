<x-article.layout>
    <header style="display:flex;align-items:center;gap:12px;margin-bottom:8px;">
        <h2 style="margin:0">Building a Custom Mechanical Keyboard <span class="aw-badge"
                style="margin-left:8px;font-size:11px">DIY</span></h2>
    </header>

    <section class="aw-body">
        <div class="aw-sub">A guide to assembling your own thocky masterpiece from scratch.</div>

        <h2>Project Overview</h2>
        <p>
            Building a mechanical keyboard is more than just assembly; it's a journey into finding the perfect sound and
            feel.
            This guide covers the assembly of a 65% gasket-mounted board with linear switches.
        </p>

        <div class="aw-widgets" aria-hidden="false">
            <div class="aw-card" role="region" aria-label="Difficulty">
                <strong>Difficulty Check</strong>
                <p style="margin:6px 0 0;">Soldering Required: <strong>No (Hotswap)</strong></p>

                <!-- Difficulty gauge: 60% difficulty -->
                <x-blocks.gauge value="60" max="100" label="Complexity" color="#8b5cf6">
                    Moderate building skills needed
                </x-blocks.gauge>
            </div>

            <div class="aw-card" role="region" aria-label="Sound Profile">
                <strong>Sound Frequency Profile</strong>
                <!-- Data: [Hz, Amplitude] approximation -->
                <x-blocks.chart :data="[[200, 40], [400, 80], [800, 60], [1200, 30], [2000, 10]]" label="Sound Profile"
                    color="#ec4899" />
                <div style="font-size:12px;margin-top:6px;">Peak "thock" achieved around
                    400Hz with lubed switches.</div>
            </div>
        </div>

        <h2>Tools Needed</h2>
        <ul>
            <li>PH0 / PH1 Screwdriver</li>
            <li>Switch Puller & Keycap Puller</li>
            <li>Lubricant (Krytox 205g0) & Brush</li>
            <li>Tweezers (for stabilizer tuning)</li>
        </ul>

        <h2>Assembly Steps</h2>
        <ol>
            <li><strong>Check the PCB:</strong> Plug it in and test every socket with tweezers before assembly.</li>
            <li><strong>Lube Stabilizers:</strong> This is the most critical step for good sound. Do not skip.</li>
            <li><strong>Install Switches:</strong> Support the hotswap socket from behind if possible to avoid popping
                it off.</li>
            <li><strong>Keycaps followed by Sound Test:</strong> The moment of truth.</li>
        </ol>

        <x-article.tip title="Pro Tip: The Tape Mod">
            Apply 2-3 layers of painters tape to the back of the PCB. This acts as a low-pass filter, cutting out
            high-pitched clatter and deepening the sound profile significantly.
        </x-article.tip>

        <h2>Conclusion</h2>
        <p>
            Your first custom keyboard will ruin you for all generic office peripherals. Welcome to the rabbit hole.
        </p>

        <div class="aw-footnote">DIY Guide Sample.</div>
    </section>
</x-article.layout>