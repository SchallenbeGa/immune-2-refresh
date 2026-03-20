<style>
    /* Scoped generic styles (aw- prefix for Article Widget) */
    :root {
        --aw-accent: #ff6b35;
        --aw-accent-2: #ffb86b;
    }

    .aw-root {
        font-family: Inter, system-ui, -apple-system, Segoe UI, Roboto, "Helvetica Neue", Arial;
        padding: 0
    }

    .aw-wrapper {
        max-width: 900px;
        margin: 0 auto;
        padding: 18px;
        border-radius: 8px
    }

    .aw-sub {
        font-size: 13px;
        margin-bottom: 10px
    }

    .aw-badge {
        background: linear-gradient(90deg, var(--aw-accent), var(--aw-accent-2));
        padding: 6px 10px;
        border-radius: 999px;
        font-weight: 600;
        color: #08121a;
        font-size: 12px
    }

    .aw-body h2 {
        margin-top: 20px;
        margin-bottom: 8px;
        color: var(--aw-accent-2)
    }

    .aw-body p {
        line-height: 1.6;
    }

    .aw-body ul {
        padding-left: 20px
    }

    .aw-body blockquote {
        border-left: 3px solid rgba(255, 107, 53, 0.18);
        padding-left: 12px;
        font-style: italic
    }

    .aw-widgets {
        display: flex;
        gap: 16px;
        margin-top: 18px;
        flex-wrap: wrap
    }

    .aw-card {
        background: rgba(255, 255, 255, 0.02);
        padding: 12px;
        border-radius: 10px;
        flex: 1;
        min-width: 220px
    }

    .aw-gauge {
        display: flex;
        align-items: center;
        gap: 12px
    }

    .aw-gauge svg {
        width: 130px;
        height: 72px
    }

    .aw-chart {
        width: 100%;
        height: 160px;
        display: block
    }

    .aw-tip {
        background: rgba(255, 255, 255, 0.02);
        padding: 10px;
        border-radius: 8px;
        cursor: pointer;
        border: 1px solid rgba(255, 255, 255, 0.02)
    }

    .aw-tip[aria-expanded="true"] {
        outline: 2px solid rgba(255, 107, 53, 0.12)
    }

    .aw-tip .aw-tip-body {
        max-height: 0;
        overflow: hidden;
        transition: max-height .28s ease
    }

    .aw-tip[aria-expanded="true"] .aw-tip-body {
        max-height: 420px;
        padding-top: 8px
    }

    .aw-footnote {
        font-size: 12px;
        margin-top: 12px
    }

    @media (max-width:720px) {
        .aw-widgets {
            flex-direction: column
        }
    }

    @media print {
        .aw-tip {
            display: none
        }
    }
</style>