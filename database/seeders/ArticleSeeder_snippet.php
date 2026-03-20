private function getApiReferenceBlocks(string $lang = 'en'): array
{
return match ($lang) {
'fr' => $this->getApiReferenceBlocksFr(),
'es' => $this->getApiReferenceBlocksEs(),
'de' => $this->getApiReferenceBlocksDe(),
'it' => $this->getApiReferenceBlocksIt(),
default => $this->getApiReferenceBlocksEn(),
};
}

private function getApiReferenceBlocksFr(): array
{
// TODO: Translate to French
return $this->getApiReferenceBlocksEn();
}

private function getApiReferenceBlocksEs(): array
{
// TODO: Translate to Spanish
return $this->getApiReferenceBlocksEn();
}

private function getApiReferenceBlocksDe(): array
{
// TODO: Translate to German
return $this->getApiReferenceBlocksEn();
}

private function getApiReferenceBlocksIt(): array
{
// TODO: Translate to Italian
return $this->getApiReferenceBlocksEn();
}

private function getApiReferenceBlocksEn(): array
{
return [
['type' => BlockType::Header->value, 'content' => 'API v2 Reference', 'badge' => 'Developers'],
['type' => BlockType::Subheading->value, 'content' => 'Everything you need to integrate our AI stack. No lawyers
required.'],
['type' => BlockType::Paragraph->value, 'content' => "Welcome to the V2 API. It connects your application to our
Generative AI engine. It's RESTful, uses JSON, and doesn't complain when you ask it the same question 50 times."],

// Section: Authentication
[
'type' => BlockType::Section->value,
'content' => [
['type' => BlockType::H2->value, 'content' => 'Authentication'],
['type' => BlockType::Paragraph->value, 'content' => "We use Bearer tokens. Send yours in the `Authorization` header. If
you lose it, we can't recover it (our security guy, Dave, is very strict)."],
['type' => BlockType::Code->value, 'content' => "Authorization: Bearer sk-live-59f..."],
['type' => BlockType::Alert->value, 'content' => "Never share your secret key on client-side code. If we see it on
GitHub, we will revoke it and send you a sad email.", 'title' => 'Security Warning', 'type' => 'warning']
]
],

// Section: Rate Limits
[
'type' => BlockType::Section->value,
'content' => [
['type' => BlockType::H2->value, 'content' => 'Rate Limits & Quotas'],
['type' => BlockType::Paragraph->value, 'content' => "We use a Token Bucket algorithm. You get 60 requests per minute.
If you exceed this, you'll get a `429 Too Many Requests` response, which is server-speak for 'calm down'."],
[
'type' => BlockType::Columns->value,
'columns' => [
[
'width' => 'col-md-7',
'content' => [
['type' => BlockType::Image->value, 'url' => $this->getTokenBucketSvg(), 'alt' => 'Token Bucket Algorithm', 'caption' =>
'Fig 1: Your rate limit visualised']
]
],
[
'width' => 'col-md-5',
'content' => [
['type' => BlockType::Widgets->value, 'widgets' => [
[
'title' => 'Standard Tier',
'description' => 'Requests per minute: <strong>60</strong>',
'type' => 'gauge',
'value' => 60,
'max' => 1000,
'label' => 'RPM Limit',
'color' => '#f59e0b',
'slot' => 'Free Plan'
]
]]
]
]
]
]
]
],

// Section: Endpoints
[
'type' => BlockType::Section->value,
'content' => [
['type' => BlockType::H2->value, 'content' => 'Core Endpoints'],

['type' => BlockType::H3->value, 'content' => 'POST /v2/completions'],
['type' => BlockType::Paragraph->value, 'content' => "The bread and butter. Send a prompt, get text back."],
['type' => BlockType::Code->value, 'content' => "curl https://api.immune.app/v2/completions \\\n -H \"Content-Type:
application/json\" \\\n -H \"Authorization: Bearer \$TOKEN\" \\\n -d '{\"model\": \"gpt-4\", \"prompt\": \"Hello
world\"}'"],

['type' => BlockType::H3->value, 'content' => 'POST /v2/images/generations'],
['type' => BlockType::Paragraph->value, 'content' => "Make art instantly. Or memes. Mostly memes."],
['type' => BlockType::Table->value, 'headers' => ['Parameter', 'Type', 'Description'], 'rows' => [
['prompt', 'string', 'A text description of the desired image.'],
['n', 'integer', 'Number of images to generate (1-10).'],
['size', 'string', 'The size of the generated images (e.g., 1024x1024).']
]]
]
],

// Section: Webhooks
[
'type' => BlockType::Section->value,
'content' => [
['type' => BlockType::H2->value, 'content' => 'Webhooks'],
['type' => BlockType::Paragraph->value, 'content' => "Don't poll us. We'll call you. Configure webhooks to receive
real-time updates for long-running jobs like video rendering or model fine-tuning."],
[
'type' => BlockType::Columns->value,
'columns' => [
[
'width' => 'col-md-12',
'content' => [
['type' => BlockType::Image->value, 'url' => $this->getWebhookLifecycleSvg(), 'alt' => 'Webhook Delivery Lifecycle',
'caption' => 'Fig 2: Event Delivery System']
]
]
]
]
]
],

// Section: Errors
['type' => BlockType::H2->value, 'content' => 'Errors'],
['type' => BlockType::Paragraph->value, 'content' => "When things go wrong, we try to be helpful."],
['type' => BlockType::Table->value, 'headers' => ['Code', 'Meaning', 'What to do'], 'rows' => [
['400', 'Bad Request', 'Check your JSON syntax.'],
['401', 'Unauthorized', 'Check your API Key.'],
['418', 'I\'m a teapot', 'Make some tea.'],
['500', 'Server Error', 'Our fault. We are probably panicking.']
]],
];
}

private function getTokenBucketSvg(): string
{
$svg = <<<SVG <svg width="600" height="300" viewBox="0 0 600 300" xmlns="http://www.w3.org/2000/svg">
    <style>
        .bucket {
            fill: #fff;
            stroke: #3b82f6;
            stroke-width: 3;
        }

        .token {
            fill: #fbbf24;
            stroke: #d97706;
            stroke-width: 1;
        }

        .pipe {
            fill: none;
            stroke: #94a3b8;
            stroke-width: 8;
        }

        .text {
            font-family: sans-serif;
            fill: #1e293b;
            font-size: 14px;
        }

        .drop {
            fill: #3b82f6;
        }
    </style>
    <rect width="100%" height="100%" fill="#f8fafc" rx="12" />

    <!-- Bucket -->
    <path d="M 200 100 L 220 250 L 380 250 L 400 100 Z" class="bucket" />
    <ellipse cx="300" cy="100" rx="100" ry="20" class="bucket" fill="#eff6ff" />

    <!-- Tokens -->
    <circle cx="280" cy="220" r="15" class="token" />
    <circle cx="320" cy="220" r="15" class="token" />
    <circle cx="300" cy="190" r="15" class="token" />
    <circle cx="260" cy="190" r="15" class="token" />
    <circle cx="340" cy="190" r="15" class="token" />
    <circle cx="280" cy="160" r="15" class="token" />
    <circle cx="320" cy="160" r="15" class="token" />

    <!-- Incoming Pipe -->
    <path d="M 300 0 L 300 60" class="pipe" />
    <circle cx="300" cy="40" r="8" class="drop" />

    <!-- Labels -->
    <text x="300" y="280" text-anchor="middle" class="text">Bucket Capacity (Burst)</text>
    <text x="450" y="50" class="text" fill="#64748b">Refill Rate (RPS)</text>
    <path d="M 440 50 L 320 40" stroke="#64748b" stroke-width="1" stroke-dasharray="4" />
    </svg>
    SVG;
    return 'data:image/svg+xml;base64,' . base64_encode($svg);
    }

    private function getWebhookLifecycleSvg(): string
    {
    $svg = <<<SVG <svg width="600" height="200" viewBox="0 0 600 200" xmlns="http://www.w3.org/2000/svg">
        <style>
            .box {
                fill: #fff;
                stroke: #64748b;
                stroke-width: 2;
                rx: 6;
            }

            .arrow {
                stroke: #3b82f6;
                stroke-width: 2;
                fill: none;
                marker-end: url(#arrow-wh);
            }

            .text {
                font-family: monospace;
                font-size: 12px;
                text-anchor: middle;
            }
        </style>
        <defs>
            <marker id="arrow-wh" markerWidth="10" markerHeight="7" refX="9" refY="3.5" orient="auto">
                <polygon points="0 0, 10 3.5, 0 7" fill="#3b82f6" />
            </marker>
        </defs>
        <rect width="100%" height="100%" fill="#f1f5f9" rx="12" />

        <!-- Step 1 -->
        <rect x="50" y="80" width="100" height="40" class="box" />
        <text x="100" y="105" class="text">Job Done</text>

        <!-- Arrow -->
        <path d="M 150 100 L 200 100" class="arrow" />

        <!-- Step 2 -->
        <rect x="200" y="80" width="120" height="40" class="box" style="stroke: #f59e0b" />
        <text x="260" y="105" class="text">Queue Event</text>

        <!-- Arrow -->
        <path d="M 320 100 L 370 100" class="arrow" />

        <!-- Step 3 -->
        <rect x="370" y="80" width="100" height="40" class="box" style="stroke: #22c55e" />
        <text x="420" y="105" class="text">POST Request</text>

        <!-- Arrow -->
        <path d="M 470 100 L 520 100" class="arrow" />

        <!-- Step 4 -->
        <rect x="520" y="70" width="60" height="60" fill="none" stroke="#3b82f6" stroke-width="2" rx="4" />
        <text x="550" y="105" class="text">Your App</text>
        </svg>
        SVG;
        return 'data:image/svg+xml;base64,' . base64_encode($svg);
        }