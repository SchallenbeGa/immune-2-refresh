<?php

namespace Database\Seeders;

use App\Domains\Publishing\Models\Article;
use App\Domains\Publishing\Models\ArticleTranslation;
use App\Domains\Publishing\Models\Tag;
use App\Enums\BlockType;
use App\Services\Canvas\CanvasBuilder;
use App\Services\ImportProgressTracker;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class ArticleSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Get progress tracker instance if available from session
        $jobId = session('import_job_id');
        $tracker = $jobId ? new ImportProgressTracker($jobId, 2, 'articles') : null;

        // 1. Tech & Dev Articles
        if ($tracker)
            $tracker->update(0, 'Creating AI article...');
        $this->createArticle(
            [
                'en' => 'The Future of Generative AI',
                'fr' => "L'avenir de l'IA générative",
                'es' => 'El futuro de la IA generativa',
                'de' => 'Die Zukunft der generativen KI',
                'it' => "Il futuro dell'IA generativa",
            ],
            [
                'en' => 'How AI models are reshaping software development and creative industries.',
                'fr' => "Comment les modèles d'IA redéfinissent le développement logiciel et les industries créatives.",
                'es' => 'Cómo los modelos de IA están transformando el desarrollo de software y las industrias creativas.',
                'de' => 'Wie KI-Modelle die Softwareentwicklung und Kreativbranchen verändern.',
                'it' => 'Come i modelli di IA stanno rimodellando lo sviluppo software e le industrie creative.',
            ],
            ['AI', 'Tech', 'Future', 'Software'],
            fn($lang) => $this->getGenerativeAIBlocks($lang)
        );

        // 2. How This Site Works
        if ($tracker)
            $tracker->update(1, 'Creating architecture article...');
        $this->createArticle(
            [
                'en' => 'Under the Hood: How This Site Works',
                'fr' => 'Sous le capot : Comment ce site fonctionne',
                'es' => 'Bajo el capó: Cómo funciona este sitio',
                'de' => 'Unter der Haube: Wie diese Seite funktioniert',
                'it' => 'Sotto il cofano: Come funziona questo sito',
            ],
            [
                'en' => 'A meta-analysis of the stack powering this very page.',
                'fr' => 'Une méta-analyse de la stack qui propulse cette page.',
                'es' => 'Un meta-análisis del stack que impulsa esta misma página.',
                'de' => 'Eine Meta-Analyse des Stacks, der diese Seite antreibt.',
                'it' => 'Una meta-analisi dello stack che alimenta questa pagina.',
            ],
            ['Meta', 'Architecture', 'Laravel', 'Under The Hood'],
            fn($lang) => $this->getWebsiteArchitectureBlocks($lang)
        );

        if ($tracker)
            $tracker->complete('Articles imported successfully!');
    }

    private function createArticle(array|string $titles, array|string $descriptions, array $tags, callable|array $blocksProvider): void
    {
        // Normalize to array if single string passed (though I updated all calls, this is for safety)
        $titles = is_array($titles) ? $titles : ['en' => $titles];
        $descriptions = is_array($descriptions) ? $descriptions : ['en' => $descriptions];

        /** @var \App\Domains\Publishing\Models\Article $article */
        $article = Article::factory()->create([
            'user_id' => 1,
            'is_public' => true,
        ]);

        foreach ($tags as $tagName) {
            $tag = Tag::firstOrCreate(['name' => $tagName]);
            $article->tags()->attach($tag->id);
        }

        foreach ($titles as $lang => $title) {
            $description = $descriptions[$lang] ?? $descriptions['en'] ?? '';

            // Resolve blocks
            $blocks = is_callable($blocksProvider) ? $blocksProvider($lang) : $blocksProvider;

            ArticleTranslation::create([
                'article_id' => $article->id,
                'lang' => $lang,
                'slug' => Str::slug($title . '-' . $lang),
                'title' => $title,
                'description' => $description,
                'body' => view('articles.builder', ['blocks' => $blocks])->render(),
                'content' => json_encode($blocks, JSON_UNESCAPED_UNICODE),
            ]);
        }
    }

    private function getGenerativeAIBlocks(string $lang = 'en'): array
    {
        return match ($lang) {
            'fr' => $this->getGenerativeAIBlocksFr(),
            'es' => $this->getGenerativeAIBlocksEs(),
            'de' => $this->getGenerativeAIBlocksDe(),
            'it' => $this->getGenerativeAIBlocksIt(),
            default => $this->getGenerativeAIBlocksEn(),
        };
    }

    private function getGenerativeAIBlocksEn(): array
    {
        return [
            [
                'type' => BlockType::STYLE->value,
                'scoped' => false,
                'content' => '/* Scoped generic styles (aw- prefix for Article Widget) */ :root { --aw-accent: #ff6b35; --aw-accent-2: #ffb86b; } .aw-root { font-family: Inter, system-ui, -apple-system, Segoe UI, Roboto, "Helvetica Neue", Arial; padding: 0 } .aw-wrapper { max-width: 900px; margin: 0 auto; padding: 18px; border-radius: 8px } .aw-sub { font-size: 13px; margin-bottom: 10px } .aw-badge { background: linear-gradient(90deg, var(--aw-accent), var(--aw-accent-2)); padding: 6px 10px; border-radius: 999px; font-weight: 600; color: #08121a; font-size: 12px } .aw-body h2 { margin-top: 20px; margin-bottom: 8px; color: var(--aw-accent-2) } .aw-body p { line-height: 1.6; } .aw-body ul { padding-left: 20px } .aw-body blockquote { border-left: 3px solid rgba(255, 107, 53, 0.18); padding-left: 12px; font-style: italic } .aw-widgets { display: flex; gap: 16px; margin-top: 18px; flex-wrap: wrap } .aw-card { background: rgba(255, 255, 255, 0.02); padding: 12px; border-radius: 10px; flex: 1; min-width: 220px } .aw-gauge { display: flex; align-items: center; gap: 12px } .aw-gauge svg { width: 130px; height: 72px } .aw-chart { width: 100%; height: 160px; display: block } .aw-tip { background: rgba(255, 255, 255, 0.02); padding: 10px; border-radius: 8px; cursor: pointer; border: 1px solid rgba(255, 255, 255, 0.02) } .aw-tip[aria-expanded="true"] { outline: 2px solid rgba(255, 107, 53, 0.12) } .aw-tip .aw-tip-body { max-height: 0; overflow: hidden; transition: max-height .28s ease } .aw-tip[aria-expanded="true"] .aw-tip-body { max-height: 420px; padding-top: 8px } .aw-footnote { font-size: 12px; margin-top: 12px } @media (max-width:720px) { .aw-widgets { flex-direction: column } } @media print { .aw-tip { display: none } }',
            ],
            ['type' => BlockType::Header->value, 'content' => 'The Future of Generative AI', 'badge' => 'Technology'],
            ['type' => BlockType::Subheading->value, 'content' => 'From simple chatbots to autonomous agents: How LLMs are rewriting the rules of software.'],

            ['type' => BlockType::PARAGRAPH->value, 'content' => "We are standing at the precipice of a new industrial revolution. It's not driven by steam or electricity, but by intelligence itself. Generative AI has graduated from being a curious novelty to a fundamental layer of the modern technology stack."],

            // Section: Evolution
            [
                'type' => BlockType::SECTION->value,
                'content' => [
                    ['type' => BlockType::H2->value, 'content' => 'The Acceleration of Intelligence'],
                    [
                        'type' => BlockType::COLUMNS->value,
                        'columns' => [
                            [
                                'width' => 'col-md-7',
                                'content' => [
                                    ['type' => BlockType::PARAGRAPH->value, 'content' => 'It started with rule-based systems (think: giant piles of `if/else` statements). Then Machine Learning crashed the party. Now, with Transformers, we\'ve basically taught looking-glass rocks how to write poetry.'],
                                    ['type' => BlockType::PARAGRAPH->value, 'content' => 'In three years, we went from GPT-2 (which struggled to write a grocery list) to GPT-4 (which passes the Bar Exam while composing sonnets). Speedrun mode: ON.'],
                                ],
                            ],
                            [
                                'width' => 'col-md-5',
                                'content' => [
                                    ['type' => 'design', 'height' => '400px', 'data' => $this->getTimelineCanvas()],
                                ],
                            ],
                        ],
                    ],
                ],
            ],
            // Section: Under the Hood - Transformers
            [
                'type' => BlockType::SECTION->value,
                'content' => [
                    ['type' => BlockType::H2->value, 'content' => 'Under the Hood: The "Magic" (It\'s Just Math)'],
                    ['type' => BlockType::PARAGRAPH->value, 'content' => 'Spoiler alert: It\'s not magic. It\'s linear algebra (don\'t run away!). At the heart of it is the **Transformer**, which is essentially a giant spreadsheet that learned to pay attention.'],
                    [
                        'type' => BlockType::COLUMNS->value,
                        'columns' => [
                            [
                                'width' => 'col-md-6',
                                'content' => [
                                    ['type' => BlockType::H3->value, 'content' => 'Self-Attention Explained'],
                                    ['type' => BlockType::PARAGRAPH->value, 'content' => 'When you see "bank", do you think money or river? The model uses **Self-Attention** to figure it out contextually. It\'s like the model highlights the important words in neon marker while ignoring the fluff.'],
                                    ['type' => BlockType::CODE->value, 'content' => "// Simplified Attention Calculation\n\$attention_score = softmax(\n    (\$query * \$key) / sqrt(\$dimension)\n);\n\$context = \$attention_score * \$value;"],
                                ],
                            ],
                            [
                                'width' => 'col-md-6',
                                'content' => [
                                    ['type' => 'design', 'height' => '450px', 'data' => $this->getAttentionMechanismCanvas()],
                                ],
                            ],
                        ],
                    ],
                ],
            ],

            // Section: RAG
            [
                'type' => BlockType::SECTION->value,
                'content' => [
                    ['type' => BlockType::H2->value, 'content' => 'The Goldfish Memory Problem & RAG'],
                    ['type' => BlockType::PARAGRAPH->value, 'content' => 'LLMs have the attention span of a goldfish (finite context window). To make them "know" your private data without retraining, we use **RAG**. Think of it as letting the AI cheat on the test by looking up answers in a textbook.'],
                    [
                        'type' => BlockType::COLUMNS->value,
                        'columns' => [
                            [
                                'width' => 'col-md-7',
                                'content' => [
                                    ['type' => 'design', 'height' => '350px', 'data' => $this->getRAGFlowCanvas()],
                                ],
                            ],
                            [
                                'width' => 'col-md-5',
                                'content' => [
                                    ['type' => BlockType::H3->value, 'content' => 'How RAG Works'],
                                    [
                                        'type' => BlockType::LIST ->value,
                                        'style' => 'ul',
                                        'items' => [
                                            '<strong>Embed:</strong> Convert documents into vector numbers.',
                                            '<strong>Store:</strong> Save vectors in a database (like Pinecone or pgvector).',
                                            '<strong>Retrieve:</strong> Find closest vectors to user query.',
                                            '<strong>Generate:</strong> Feed retrieved text + query to LLM.',
                                        ],
                                    ],
                                ],
                            ],
                        ],
                    ],
                ],
            ],
            // Section: Alignment (RLHF)
            [
                'type' => BlockType::SECTION->value,
                'content' => [
                    ['type' => BlockType::H2->value, 'content' => 'Taming the Beast: How Not to Create Skynet'],
                    ['type' => BlockType::PARAGRAPH->value, 'content' => 'A base LLM is a chaotic text-completion engine. Ask for a cake recipe? Great. Ask for a poison recipe? Also great. To fix this (and keep us safe), we use **RLHF**. It\'s basically sending the AI to obedience school.'],
                    [
                        'type' => BlockType::COLUMNS->value,
                        'columns' => [
                            [
                                'width' => 'col-md-6',
                                'content' => [
                                    ['type' => BlockType::H3->value, 'content' => 'The Alignment Cycle'],
                                    [
                                        'type' => BlockType::LIST ->value,
                                        'items' => [
                                            '<strong>SFT:</strong> Teach the model to chat (Supervised Fine-Tuning).',
                                            '<strong>Reward Model:</strong> Train a judge to rank good vs. bad answers.',
                                            '<strong>PPO:</strong> Use the judge to train the model via reinforcement learning.',
                                        ],
                                        'style' => 'ul',
                                    ],
                                    ['type' => BlockType::Tip->value, 'content' => 'We call this the "Alignment Tax". Sometimes making a model "safe" makes it boring. It\'s a tough balance.', 'title' => 'The Boring-ification Trade-off'],
                                ],
                            ],
                            [
                                'width' => 'col-md-6',
                                'content' => [
                                    ['type' => 'design', 'height' => '500px', 'data' => $this->getRLHFProcessCanvas()],
                                ],
                            ],
                        ],
                    ],
                ],
            ],

            // Section: Multimodal
            [
                'type' => BlockType::SECTION->value,
                'content' => [
                    ['type' => BlockType::H2->value, 'content' => 'Beyond Text: Eyes, Ears, and... Toes?'],
                    ['type' => BlockType::PARAGRAPH->value, 'content' => 'How does GPT-4 "see"? It doesn\'t use eyeballs. It chops images into "patches" (imagine cutting a photo into puzzle pieces), turns them into numbers, and reads them like a book.'],
                    [
                        'type' => BlockType::COLUMNS->value,
                        'columns' => [
                            [
                                'width' => 'col-md-7',
                                'content' => [
                                    ['type' => 'design', 'height' => '400px', 'data' => $this->getVisionTransformerCanvas()],
                                ],
                            ],
                            [
                                'width' => 'col-md-5',
                                'content' => [
                                    ['type' => BlockType::H3->value, 'content' => 'The Vision Transformer (ViT)'],
                                    ['type' => BlockType::PARAGRAPH->value, 'content' => 'It projects image patches into the same vector space as text. So, "A cat on a mat" isn\'t just words—it\'s a mathematical concept that links the furry pixels to the text description.'],
                                ],
                            ],
                        ],
                    ],
                ],
            ],

            // Section: Industry Impact Stats
            [
                'type' => BlockType::SECTION->value,
                'content' => [
                    ['type' => BlockType::H2->value, 'content' => 'Industry Impact by the Numbers'],
                    [
                        'type' => BlockType::Widgets->value,
                        'widgets' => [
                            [
                                'title' => 'Code Generation',
                                'description' => 'New code written by AI by 2026: <strong>40%</strong>',
                                'type' => 'gauge',
                                'value' => 40,
                                'max' => 100,
                                'label' => 'Market Shift',
                                'color' => '#8b5cf6',
                                'slot' => 'Gartner Prediction',
                            ],
                            [
                                'title' => 'Enterprise Adoption',
                                'type' => 'chart',
                                'data' => [[2021, 5], [2022, 18], [2023, 45], [2024, 72]],
                                'label' => '% Companies Using GenAI',
                                'color' => '#3b82f6',
                                'footer' => 'Rapid adoption across Fortune 500 companies.',
                            ],
                        ],
                    ],
                ],
            ],

            // Section: Technical Deep Dive
            ['type' => BlockType::H2->value, 'content' => 'Agents: When AI Talks to Itself'],
            ['type' => BlockType::PARAGRAPH->value, 'content' => 'The coolest new trend? **Flow Engineering**. Instead of one prompt, we build loops where AI agents plan, execute, and critique their own work. It\'s like giving the AI a manager... that is also the AI.'],

            ['type' => BlockType::CODE->value, 'content' => "class AutonomousAgent:\n    def run(self, objective):\n        plan = self.planner.create_plan(objective)\n        while not plan.is_complete():\n            action = self.executor.next_step(plan)\n            result = action.execute()\n            self.critic.evaluate(result)\n            if result.success:\n                plan.mark_step_done()\n            else:\n                plan.adapt(result.error)"],

            ['type' => BlockType::Tip->value, 'title' => 'Developer Insight', 'content' => 'Agents are inherently less predictable than traditional software. Implementing robust "guardrails" and verification steps is crucial for production reliability.'],

            // Section: Architecture Visual
            [
                'type' => BlockType::SECTION->value,
                'content' => [
                    [
                        'type' => BlockType::COLUMNS->value,
                        'columns' => [
                            [
                                'width' => 'col-md-5',
                                'content' => [
                                    ['type' => 'design', 'height' => '500px', 'data' => $this->getAgenticLoopCanvas()],
                                ],
                            ],
                            [
                                'width' => 'col-md-7',
                                'content' => [
                                    ['type' => BlockType::H3->value, 'content' => 'The Anatomy of an Agent'],
                                    [
                                        'type' => BlockType::LIST ->value,
                                        'style' => 'ul',
                                        'items' => [
                                            '<strong>Memory:</strong> Short-term context and long-term vector retrieval.',
                                            '<strong>Tools:</strong> Access to APIs, databases, and the web.',
                                            '<strong>Planning:</strong> Breaking down complex goals into sub-tasks (Chain of Thought).',
                                            '<strong>Action:</strong> Executing code or calling external services.',
                                        ],
                                    ],
                                    ['type' => BlockType::PARAGRAPH->value, 'content' => 'This architecture allows AI to tackle tasks that require reasoning over time, rather than just immediate next-token prediction.'],
                                ],
                            ],
                        ],
                    ],
                ],
            ],

            // Section: Comparison
            ['type' => BlockType::H2->value, 'content' => 'Leading Frontier Models'],
            [
                'type' => BlockType::TABLE->value,
                'headers' => ['Model', 'Provider', 'Context Window', 'Best For'],
                'rows' => [
                    ['GPT-4o', 'OpenAI', '128k', 'Reasoning, General Knowledge'],
                    ['Claude 3.5 Sonnet', 'Anthropic', '200k', 'Coding, Nuance, Creative Writing'],
                    ['Gemini 1.5 Pro', 'Google', '1M+', 'Massive Retrieval, Long Documents'],
                    ['Llama 3 70B', 'Meta', '8k', 'Open Source, Local Hosting'],
                ],
            ],
            // Section: Ethics
            ['type' => BlockType::H2->value, 'content' => 'The Human Element'],
            ['type' => BlockType::Blockquote->value, 'content' => '"The risk is not that AI will destroy us, but that we will lose the uniquely human capacity for struggle and growth if we outsource everything to machines."', 'citation' => 'Dr. Elena S., AI Ethics Researcher'],

            ['type' => BlockType::PARAGRAPH->value, 'content' => 'As we integrate these tools, we must remain vigilant about bias, copyright, and the displacement of junior roles in the workforce. The goal must be augmentation, not replacement.'],

            ['type' => BlockType::Footnote->value, 'content' => 'Data updated as of Q4 2024. Sources: TechCrunch, Gartner, OpenSource Reports.'],
        ];
    }

    private function getGenerativeAIBlocksFr(): array
    {
        return [
            [
                'type' => BlockType::STYLE->value,
                'scoped' => false,
                'content' => '/* Scoped generic styles (aw- prefix for Article Widget) */ :root { --aw-accent: #ff6b35; --aw-accent-2: #ffb86b; } .aw-root { font-family: Inter, system-ui, -apple-system, Segoe UI, Roboto, "Helvetica Neue", Arial; padding: 0 } .aw-wrapper { max-width: 900px; margin: 0 auto; padding: 18px; border-radius: 8px } .aw-sub { font-size: 13px; margin-bottom: 10px } .aw-badge { background: linear-gradient(90deg, var(--aw-accent), var(--aw-accent-2)); padding: 6px 10px; border-radius: 999px; font-weight: 600; color: #08121a; font-size: 12px } .aw-body h2 { margin-top: 20px; margin-bottom: 8px; color: var(--aw-accent-2) } .aw-body p { line-height: 1.6; } .aw-body ul { padding-left: 20px } .aw-body blockquote { border-left: 3px solid rgba(255, 107, 53, 0.18); padding-left: 12px; font-style: italic } .aw-widgets { display: flex; gap: 16px; margin-top: 18px; flex-wrap: wrap } .aw-card { background: rgba(255, 255, 255, 0.02); padding: 12px; border-radius: 10px; flex: 1; min-width: 220px } .aw-gauge { display: flex; align-items: center; gap: 12px } .aw-gauge svg { width: 130px; height: 72px } .aw-chart { width: 100%; height: 160px; display: block } .aw-tip { background: rgba(255, 255, 255, 0.02); padding: 10px; border-radius: 8px; cursor: pointer; border: 1px solid rgba(255, 255, 255, 0.02) } .aw-tip[aria-expanded="true"] { outline: 2px solid rgba(255, 107, 53, 0.12) } .aw-tip .aw-tip-body { max-height: 0; overflow: hidden; transition: max-height .28s ease } .aw-tip[aria-expanded="true"] .aw-tip-body { max-height: 420px; padding-top: 8px } .aw-footnote { font-size: 12px; margin-top: 12px } @media (max-width:720px) { .aw-widgets { flex-direction: column } } @media print { .aw-tip { display: none } }',
            ],
            ['type' => BlockType::Header->value, 'content' => "L'avenir de l'IA générative", 'badge' => 'Technologie'],
            ['type' => BlockType::Subheading->value, 'content' => 'Des simples chatbots aux agents autonomes : comment les LLM réécrivent les règles du logiciel.'],

            ['type' => BlockType::PARAGRAPH->value, 'content' => "Nous sommes au bord d'une nouvelle révolution industrielle. Elle n'est pas propulsée par la vapeur ou l'électricité, mais par l'intelligence elle-même. L'IA générative est passée du statut de curiosité à une couche fondamentale de la pile technologique moderne."],

            // Section: Evolution
            [
                'type' => BlockType::SECTION->value,
                'content' => [
                    ['type' => BlockType::H2->value, 'content' => "L'accélération de l'intelligence"],
                    [
                        'type' => BlockType::COLUMNS->value,
                        'columns' => [
                            [
                                'width' => 'col-md-7',
                                'content' => [
                                    ['type' => BlockType::PARAGRAPH->value, 'content' => "Tout a commencé avec des systèmes basés sur des règles (pensez : des montagnes de `if/else`). Puis le Machine Learning s'est invité à la fête. Aujourd'hui, avec les Transformers, nous avons essentiellement appris à des cailloux magiques à écrire de la poésie."],
                                    ['type' => BlockType::PARAGRAPH->value, 'content' => "En trois ans, nous sommes passés de GPT-2 (qui peinait à faire une liste de courses) à GPT-4 (qui réussit l'examen du barreau tout en composant des sonnets). Mode Speedrun : ACTIVÉ."],
                                ],
                            ],
                            [
                                'width' => 'col-md-5',
                                'content' => [
                                    ['type' => 'design', 'height' => '400px', 'data' => $this->getTimelineCanvas()],
                                ],
                            ],
                        ],
                    ],
                ],
            ],
            // Section: Under the Hood - Transformers
            [
                'type' => BlockType::SECTION->value,
                'content' => [
                    ['type' => BlockType::H2->value, 'content' => "Sous le capot : La 'Magie' (C'est juste des maths)"],
                    ['type' => BlockType::PARAGRAPH->value, 'content' => "Spoiler : ce n'est pas de la magie. C'est de l'algèbre linéaire (ne fuyez pas !). Au cœur du système se trouve le **Transformer**, qui est essentiellement un tableau Excel géant qui a appris à être attentif."],
                    [
                        'type' => BlockType::COLUMNS->value,
                        'columns' => [
                            [
                                'width' => 'col-md-6',
                                'content' => [
                                    ['type' => BlockType::H3->value, 'content' => "L'Auto-Attention expliquée"],
                                    ['type' => BlockType::PARAGRAPH->value, 'content' => "Quand vous voyez le mot 'avocat', pensez-vous au fruit ou au métier ? Le modèle utilise l'**Auto-Attention** pour le deviner selon le contexte. C'est comme s'il surlignait les mots importants au néon tout en ignorant le bruit."],
                                    ['type' => BlockType::CODE->value, 'content' => "// Calcul d'attention simplifié\n\$attention_score = softmax(\n    (\$query * \$key) / sqrt(\$dimension)\n);\n\$context = \$attention_score * \$value;"],
                                ],
                            ],
                            [
                                'width' => 'col-md-6',
                                'content' => [
                                    ['type' => 'design', 'height' => '450px', 'data' => $this->getAttentionMechanismCanvas()],
                                ],
                            ],
                        ],
                    ],
                ],
            ],

            // Section: RAG
            [
                'type' => BlockType::SECTION->value,
                'content' => [
                    ['type' => BlockType::H2->value, 'content' => 'Le problème de la mémoire de poisson rouge & RAG'],
                    ['type' => BlockType::PARAGRAPH->value, 'content' => "Les LLM ont la capacité d'attention d'un poisson rouge (fenêtre de contexte finie). Pour qu'ils 'connaissent' vos données privées sans réentraînement, on utilise le **RAG**. Imaginez simplement que l'IA a le droit de tricher à l'examen en regardant dans le manuel."],
                    [
                        'type' => BlockType::COLUMNS->value,
                        'columns' => [
                            [
                                'width' => 'col-md-7',
                                'content' => [
                                    ['type' => 'design', 'height' => '350px', 'data' => $this->getRAGFlowCanvas()],
                                ],
                            ],
                            [
                                'width' => 'col-md-5',
                                'content' => [
                                    ['type' => BlockType::H3->value, 'content' => 'Comment marche le RAG'],
                                    [
                                        'type' => BlockType::LIST ->value,
                                        'style' => 'ul',
                                        'items' => [
                                            '<strong>Embed :</strong> Convertir les documents en vecteurs numériques.',
                                            '<strong>Store :</strong> Sauvegarder les vecteurs dans une base (comme Pinecone).',
                                            '<strong>Retrieve :</strong> Trouver les vecteurs proches de la requête utilisateur.',
                                            '<strong>Generate :</strong> Nourrir le LLM avec le texte trouvé + la requête.',
                                        ],
                                    ],
                                ],
                            ],
                        ],
                    ],
                ],
            ],
            // Section: Alignment (RLHF)
            [
                'type' => BlockType::SECTION->value,
                'content' => [
                    ['type' => BlockType::H2->value, 'content' => 'Apprivoiser la bête : Comment ne pas créer Skynet'],
                    ['type' => BlockType::PARAGRAPH->value, 'content' => "Un LLM de base est un moteur de complétion de texte chaotique. Demandez une recette de gâteau ? Super. Une recette de poison ? Super aussi. Pour corriger ça (et nous protéger), on utilise le **RLHF**. C'est globalement envoyer l'IA à l'école d'obéissance."],
                    [
                        'type' => BlockType::COLUMNS->value,
                        'columns' => [
                            [
                                'width' => 'col-md-6',
                                'content' => [
                                    ['type' => BlockType::H3->value, 'content' => "Le cycle d'alignement"],
                                    [
                                        'type' => BlockType::LIST ->value,
                                        'items' => [
                                            '<strong>SFT :</strong> Apprendre au modèle à discuter (Supervised Fine-Tuning).',
                                            '<strong>Reward Model :</strong> Entraîner un juge à noter les bonnes vs mauvaises réponses.',
                                            '<strong>PPO :</strong> Utiliser le juge pour entraîner le modèle via l\'apprentissage par renforcement.',
                                        ],
                                        'style' => 'ul',
                                    ],
                                    ['type' => BlockType::Tip->value, 'content' => "On appelle ça la 'Taxe d'Alignement'. Parfois, rendre un modèle 'sûr' le rend ennuyeux. C'est un équilibre délicat.", 'title' => "Le compromis de l'ennui"],
                                ],
                            ],
                            [
                                'width' => 'col-md-6',
                                'content' => [
                                    ['type' => 'design', 'height' => '500px', 'data' => $this->getRLHFProcessCanvas()],
                                ],
                            ],
                        ],
                    ],
                ],
            ],

            // Section: Multimodal
            [
                'type' => BlockType::SECTION->value,
                'content' => [
                    ['type' => BlockType::H2->value, 'content' => 'Au-delà du texte : Yeux, Oreilles et... Orteils ?'],
                    ['type' => BlockType::PARAGRAPH->value, 'content' => "Comment GPT-4 'voit'-il ? Il n'utilise pas d'yeux. Il découpe les images en 'patches' (imaginez couper une photo en pièces de puzzle), les transforme en nombres, et les lit comme un livre."],
                    [
                        'type' => BlockType::COLUMNS->value,
                        'columns' => [
                            [
                                'width' => 'col-md-7',
                                'content' => [
                                    ['type' => 'design', 'height' => '400px', 'data' => $this->getVisionTransformerCanvas()],
                                ],
                            ],
                            [
                                'width' => 'col-md-5',
                                'content' => [
                                    ['type' => BlockType::H3->value, 'content' => 'Le Vision Transformer (ViT)'],
                                    ['type' => BlockType::PARAGRAPH->value, 'content' => "Il projette les patches d'image dans le même espace vectoriel que le texte. Donc, 'Un chat sur un tapis' n'est pas juste des mots, c'est un concept mathématique qui lie les pixels poilus à la description textuelle."],
                                ],
                            ],
                        ],
                    ],
                ],
            ],

            // Section: Industry Impact Stats
            [
                'type' => BlockType::SECTION->value,
                'content' => [
                    ['type' => BlockType::H2->value, 'content' => "L'impact sur l'industrie en chiffres"],
                    [
                        'type' => BlockType::Widgets->value,
                        'widgets' => [
                            [
                                'title' => 'Génération de code',
                                'description' => 'Nouveau code écrit par IA en 2026 : <strong>40%</strong>',
                                'type' => 'gauge',
                                'value' => 40,
                                'max' => 100,
                                'label' => 'Changement marché',
                                'color' => '#8b5cf6',
                                'slot' => 'Prédiction Gartner',
                            ],
                            [
                                'title' => 'Adoption Entreprise',
                                'type' => 'chart',
                                'data' => [[2021, 5], [2022, 18], [2023, 45], [2024, 72]],
                                'label' => '% Entreprises utilisant GenAI',
                                'color' => '#3b82f6',
                                'footer' => 'Adoption rapide dans le Fortune 500.',
                            ],
                        ],
                    ],
                ],
            ],

            // Section: Technical Deep Dive
            ['type' => BlockType::H2->value, 'content' => "Agents : Quand l'IA se parle à elle-même"],
            ['type' => BlockType::PARAGRAPH->value, 'content' => "La tendance la plus cool ? Le **Flow Engineering**. Au lieu d'un seul prompt, on construit des boucles où les agents IA planifient, exécutent et critiquent leur propre travail. C'est comme donner un manager à l'IA... qui est aussi l'IA."],

            ['type' => BlockType::CODE->value, 'content' => "class AutonomousAgent:\n    def run(self, objective):\n        plan = self.planner.create_plan(objective)\n        while not plan.is_complete():\n            action = self.executor.next_step(plan)\n            result = action.execute()\n            self.critic.evaluate(result)\n            if result.success:\n                plan.mark_step_done()\n            else:\n                plan.adapt(result.error)"],

            ['type' => BlockType::Tip->value, 'title' => 'Insight Développeur', 'content' => "Les agents sont moins prévisibles que les logiciels traditionnels. Implémenter des 'garde-fous' robustes et des étapes de vérification est crucial pour la fiabilité en production."],

            // Section: Architecture Visual
            [
                'type' => BlockType::SECTION->value,
                'content' => [
                    [
                        'type' => BlockType::COLUMNS->value,
                        'columns' => [
                            [
                                'width' => 'col-md-5',
                                'content' => [
                                    ['type' => 'design', 'height' => '500px', 'data' => $this->getAgenticLoopCanvas()],
                                ],
                            ],
                            [
                                'width' => 'col-md-7',
                                'content' => [
                                    ['type' => BlockType::H3->value, 'content' => "L'anatomie d'un Agent"],
                                    [
                                        'type' => BlockType::LIST ->value,
                                        'style' => 'ul',
                                        'items' => [
                                            '<strong>Mémoire :</strong> Contexte court terme et récupération vectorielle long terme.',
                                            '<strong>Outils :</strong> Accès aux API, bases de données et au web.',
                                            '<strong>Planification :</strong> Découpage d\'objectifs complexes en sous-tâches (Chain of Thought).',
                                            '<strong>Action :</strong> Exécution de code ou appel de services externes.',
                                        ],
                                    ],
                                    ['type' => BlockType::PARAGRAPH->value, 'content' => "Cette architecture permet à l'IA de s'attaquer à des tâches nécessitant un raisonnement dans le temps, plutôt que juste une prédiction immédiate du prochain token."],
                                ],
                            ],
                        ],
                    ],
                ],
            ],

            // Section: Comparison
            ['type' => BlockType::H2->value, 'content' => 'Modèles de pointe'],
            [
                'type' => BlockType::TABLE->value,
                'headers' => ['Modèle', 'Fournisseur', 'Fenêtre Contexte', 'Idéal Pour'],
                'rows' => [
                    ['GPT-4o', 'OpenAI', '128k', 'Raisonnement, Culture Générale'],
                    ['Claude 3.5 Sonnet', 'Anthropic', '200k', 'Code, Nuance, Écriture Créative'],
                    ['Gemini 1.5 Pro', 'Google', '1M+', 'Récupération Massive, Documents Longs'],
                    ['Llama 3 70B', 'Meta', '8k', 'Open Source, Hébergement Local'],
                ],
            ],
            // Section: Ethics
            ['type' => BlockType::H2->value, 'content' => "L'élément humain"],
            ['type' => BlockType::Blockquote->value, 'content' => '"Le risque n\'est pas que l\'IA nous détruise, mais que nous perdions notre capacité typiquement humaine à faire des efforts et à grandir si nous externalisons tout aux machines."', 'citation' => 'Dr. Elena S., Chercheuse en Éthique IA'],

            ['type' => BlockType::PARAGRAPH->value, 'content' => "Alors que nous intégrons ces outils, nous devons rester vigilants sur les biais, le droit d'auteur et le remplacement des rôles juniors. L'objectif doit être l'augmentation, pas le remplacement."],

            ['type' => BlockType::Footnote->value, 'content' => 'Données mises à jour Q4 2024. Sources : TechCrunch, Gartner, OpenSource Reports.'],
        ];
    }

    private function getGenerativeAIBlocksEs(): array
    {
        return [
            [
                'type' => BlockType::STYLE->value,
                'scoped' => false,
                'content' => '/* Scoped generic styles (aw- prefix for Article Widget) */ :root { --aw-accent: #ff6b35; --aw-accent-2: #ffb86b; } .aw-root { font-family: Inter, system-ui, -apple-system, Segoe UI, Roboto, "Helvetica Neue", Arial; padding: 0 } .aw-wrapper { max-width: 900px; margin: 0 auto; padding: 18px; border-radius: 8px } .aw-sub { font-size: 13px; margin-bottom: 10px } .aw-badge { background: linear-gradient(90deg, var(--aw-accent), var(--aw-accent-2)); padding: 6px 10px; border-radius: 999px; font-weight: 600; color: #08121a; font-size: 12px } .aw-body h2 { margin-top: 20px; margin-bottom: 8px; color: var(--aw-accent-2) } .aw-body p { line-height: 1.6; } .aw-body ul { padding-left: 20px } .aw-body blockquote { border-left: 3px solid rgba(255, 107, 53, 0.18); padding-left: 12px; font-style: italic } .aw-widgets { display: flex; gap: 16px; margin-top: 18px; flex-wrap: wrap } .aw-card { background: rgba(255, 255, 255, 0.02); padding: 12px; border-radius: 10px; flex: 1; min-width: 220px } .aw-gauge { display: flex; align-items: center; gap: 12px } .aw-gauge svg { width: 130px; height: 72px } .aw-chart { width: 100%; height: 160px; display: block } .aw-tip { background: rgba(255, 255, 255, 0.02); padding: 10px; border-radius: 8px; cursor: pointer; border: 1px solid rgba(255, 255, 255, 0.02) } .aw-tip[aria-expanded="true"] { outline: 2px solid rgba(255, 107, 53, 0.12) } .aw-tip .aw-tip-body { max-height: 0; overflow: hidden; transition: max-height .28s ease } .aw-tip[aria-expanded="true"] .aw-tip-body { max-height: 420px; padding-top: 8px } .aw-footnote { font-size: 12px; margin-top: 12px } @media (max-width:720px) { .aw-widgets { flex-direction: column } } @media print { .aw-tip { display: none } }',
            ],
            ['type' => BlockType::Header->value, 'content' => 'El futuro de la IA generativa', 'badge' => 'Tecnología'],
            ['type' => BlockType::Subheading->value, 'content' => 'De simples chatbots a agentes autónomos: Cómo los LLM están reescribiendo las reglas del software.'],

            ['type' => BlockType::PARAGRAPH->value, 'content' => 'Estamos al borde de una nueva revolución industrial. No impulsada por vapor o electricidad, sino por la inteligencia misma. La IA generativa ha pasado de ser una curiosidad a una capa fundamental de la pila tecnológica moderna.'],

            // Section: Evolution
            [
                'type' => BlockType::SECTION->value,
                'content' => [
                    ['type' => BlockType::H2->value, 'content' => 'La aceleración de la inteligencia'],
                    [
                        'type' => BlockType::COLUMNS->value,
                        'columns' => [
                            [
                                'width' => 'col-md-7',
                                'content' => [
                                    ['type' => BlockType::PARAGRAPH->value, 'content' => 'Todo comenzó con sistemas basados en reglas (piensa: montañas gigantes de `if/else`). Luego el Machine Learning se unió a la fiesta. Ahora, con los Transformers, hemos enseñado básicamente a rocas mágicas a escribir poesía.'],
                                    ['type' => BlockType::PARAGRAPH->value, 'content' => 'En tres años, pasamos de GPT-2 (que luchaba por escribir una lista de compras) a GPT-4 (que aprueba el examen de la abogacía mientras compone sonetos). Modo Speedrun: ACTIVADO.'],
                                ],
                            ],
                            [
                                'width' => 'col-md-5',
                                'content' => [
                                    ['type' => 'design', 'height' => '400px', 'data' => $this->getTimelineCanvas()],
                                ],
                            ],
                        ],
                    ],
                ],
            ],
            // Section: Under the Hood - Transformers
            [
                'type' => BlockType::SECTION->value,
                'content' => [
                    ['type' => BlockType::H2->value, 'content' => "Bajo el capó: La 'Magia' (Son solo matemáticas)"],
                    ['type' => BlockType::PARAGRAPH->value, 'content' => 'Alerta de spoiler: No es magia. Es álgebra lineal (¡no huyas!). En el corazón de todo está el **Transformer**, que es esencialmente una hoja de cálculo gigante que aprendió a prestar atención.'],
                    [
                        'type' => BlockType::COLUMNS->value,
                        'columns' => [
                            [
                                'width' => 'col-md-6',
                                'content' => [
                                    ['type' => BlockType::H3->value, 'content' => 'Auto-Atención Explicada'],
                                    ['type' => BlockType::PARAGRAPH->value, 'content' => "Cuando ves 'banco', ¿piensas en dinero o en sentarte? El modelo usa **Auto-Atención** para deducirlo por el contexto. Es como si el modelo resaltara las palabras importantes con neón mientras ignora el ruido."],
                                    ['type' => BlockType::CODE->value, 'content' => "// Cálculo de atención simplificado\n\$attention_score = softmax(\n    (\$query * \$key) / sqrt(\$dimension)\n);\n\$context = \$attention_score * \$value;"],
                                ],
                            ],
                            [
                                'width' => 'col-md-6',
                                'content' => [
                                    ['type' => 'design', 'height' => '450px', 'data' => $this->getAttentionMechanismCanvas()],
                                ],
                            ],
                        ],
                    ],
                ],
            ],

            // Section: RAG
            [
                'type' => BlockType::SECTION->value,
                'content' => [
                    ['type' => BlockType::H2->value, 'content' => 'El problema de la memoria de pez y RAG'],
                    ['type' => BlockType::PARAGRAPH->value, 'content' => "Los LLM tienen la capacidad de atención de un pez dorado (ventana de contexto finita). Para que 'conozcan' tus datos privados sin reentrenamiento, usamos **RAG**. Piensa en ello como dejar que la IA haga trampa en el examen mirando el libro de texto."],
                    [
                        'type' => BlockType::COLUMNS->value,
                        'columns' => [
                            [
                                'width' => 'col-md-7',
                                'content' => [
                                    ['type' => 'design', 'height' => '350px', 'data' => $this->getRAGFlowCanvas()],
                                ],
                            ],
                            [
                                'width' => 'col-md-5',
                                'content' => [
                                    ['type' => BlockType::H3->value, 'content' => 'Cómo funciona RAG'],
                                    [
                                        'type' => BlockType::LIST ->value,
                                        'style' => 'ul',
                                        'items' => [
                                            '<strong>Embed:</strong> Convertir documentos en vectores numéricos.',
                                            '<strong>Store:</strong> Guardar vectores en una base de datos (como Pinecone).',
                                            '<strong>Retrieve:</strong> Buscar vectores cercanos a la consulta.',
                                            '<strong>Generate:</strong> Alimentar el LLM con el texto encontrado + la consulta.',
                                        ],
                                    ],
                                ],
                            ],
                        ],
                    ],
                ],
            ],
            // Section: Alignment (RLHF)
            [
                'type' => BlockType::SECTION->value,
                'content' => [
                    ['type' => BlockType::H2->value, 'content' => 'Domando a la bestia: Cómo no crear Skynet'],
                    ['type' => BlockType::PARAGRAPH->value, 'content' => 'Un LLM base es un motor de finalización de texto caótico. ¿Pedir una receta de pastel? Genial. ¿Una receta de veneno? También genial. Para arreglar esto (y mantenernos seguros), usamos **RLHF**. Es básicamente enviar a la IA a la escuela de obediencia.'],
                    [
                        'type' => BlockType::COLUMNS->value,
                        'columns' => [
                            [
                                'width' => 'col-md-6',
                                'content' => [
                                    ['type' => BlockType::H3->value, 'content' => 'El ciclo de alineación'],
                                    [
                                        'type' => BlockType::LIST ->value,
                                        'items' => [
                                            '<strong>SFT:</strong> Enseñar al modelo a charlar (Ajuste Fino Supervisado).',
                                            '<strong>Reward Model:</strong> Entrenar a un juez para calificar respuestas buenas vs malas.',
                                            '<strong>PPO:</strong> Usar el juez para entrenar al modelo vía aprendizaje por refuerzo.',
                                        ],
                                        'style' => 'ul',
                                    ],
                                    ['type' => BlockType::Tip->value, 'content' => "Llamamos a esto el 'Impuesto de Alineación'. A veces hacer un modelo 'seguro' lo hace aburrido. Es un equilibrio difícil.", 'title' => 'La compensación del aburrimiento'],
                                ],
                            ],
                            [
                                'width' => 'col-md-6',
                                'content' => [
                                    ['type' => 'design', 'height' => '500px', 'data' => $this->getRLHFProcessCanvas()],
                                ],
                            ],
                        ],
                    ],
                ],
            ],

            // Section: Multimodal
            [
                'type' => BlockType::SECTION->value,
                'content' => [
                    ['type' => BlockType::H2->value, 'content' => 'Más allá del texto: Ojos, oídos y... ¿dedos?'],
                    ['type' => BlockType::PARAGRAPH->value, 'content' => "¿Cómo 've' GPT-4? No usa globos oculares. Corta las imágenes en 'parches' (imagina cortar una foto en piezas de rompecabezas), los convierte en números y los lee como un libro."],
                    [
                        'type' => BlockType::COLUMNS->value,
                        'columns' => [
                            [
                                'width' => 'col-md-7',
                                'content' => [
                                    ['type' => 'design', 'height' => '400px', 'data' => $this->getVisionTransformerCanvas()],
                                ],
                            ],
                            [
                                'width' => 'col-md-5',
                                'content' => [
                                    ['type' => BlockType::H3->value, 'content' => 'El Transformer de Visión (ViT)'],
                                    ['type' => BlockType::PARAGRAPH->value, 'content' => "Proyecta parches de imagen en el mismo espacio vectorial que el texto. Así que, 'Un gato en una alfombra' no son solo palabras, es un concepto matemático que une los píxeles peludos a la descripción de texto."],
                                ],
                            ],
                        ],
                    ],
                ],
            ],

            // Section: Industry Impact Stats
            [
                'type' => BlockType::SECTION->value,
                'content' => [
                    ['type' => BlockType::H2->value, 'content' => 'Impacto en la industria en cifras'],
                    [
                        'type' => BlockType::Widgets->value,
                        'widgets' => [
                            [
                                'title' => 'Generación de código',
                                'description' => 'Nuevo código escrito por IA para 2026: <strong>40%</strong>',
                                'type' => 'gauge',
                                'value' => 40,
                                'max' => 100,
                                'label' => 'Cambio de mercado',
                                'color' => '#8b5cf6',
                                'slot' => 'Predicción Gartner',
                            ],
                            [
                                'title' => 'Adopción Empresarial',
                                'type' => 'chart',
                                'data' => [[2021, 5], [2022, 18], [2023, 45], [2024, 72]],
                                'label' => '% Empresas usando GenAI',
                                'color' => '#3b82f6',
                                'footer' => 'Adopción rápida en Fortune 500.',
                            ],
                        ],
                    ],
                ],
            ],

            // Section: Technical Deep Dive
            ['type' => BlockType::H2->value, 'content' => 'Agentes: Cuando la IA habla consigo misma'],
            ['type' => BlockType::PARAGRAPH->value, 'content' => '¿La tendencia más genial? **Ingeniería de Flujo**. En lugar de un solo prompt, construimos bucles donde los agentes de IA planifican, ejecutan y critican su propio trabajo. Es como darle a la IA un gerente... que también es la IA.'],

            ['type' => BlockType::CODE->value, 'content' => "class AutonomousAgent:\n    def run(self, objective):\n        plan = self.planner.create_plan(objective)\n        while not plan.is_complete():\n            action = self.executor.next_step(plan)\n            result = action.execute()\n            self.critic.evaluate(result)\n            if result.success:\n                plan.mark_step_done()\n            else:\n                plan.adapt(result.error)"],

            ['type' => BlockType::Tip->value, 'title' => 'Insight Desarrollador', 'content' => "Los agentes son menos predecibles que el software tradicional. Implementar 'barandillas' robustas y pasos de verificación es crucial para la fiabilidad en producción."],

            // Section: Architecture Visual
            [
                'type' => BlockType::SECTION->value,
                'content' => [
                    [
                        'type' => BlockType::COLUMNS->value,
                        'columns' => [
                            [
                                'width' => 'col-md-5',
                                'content' => [
                                    ['type' => 'design', 'height' => '500px', 'data' => $this->getAgenticLoopCanvas()],
                                ],
                            ],
                            [
                                'width' => 'col-md-7',
                                'content' => [
                                    ['type' => BlockType::H3->value, 'content' => 'La anatomía de un Agente'],
                                    [
                                        'type' => BlockType::LIST ->value,
                                        'style' => 'ul',
                                        'items' => [
                                            '<strong>Memoria:</strong> Contexto a corto plazo y recuperación vectorial a largo plazo.',
                                            '<strong>Herramientas:</strong> Acceso a APIs, bases de datos y la web.',
                                            '<strong>Planificación:</strong> Desglose de objetivos complejos en subtareas (Cadena de Pensamiento).',
                                            '<strong>Acción:</strong> Ejecutar código o llamar a servicios externos.',
                                        ],
                                    ],
                                    ['type' => BlockType::PARAGRAPH->value, 'content' => 'Esta arquitectura permite a la IA abordar tareas que requieren razonamiento a lo largo del tiempo, en lugar de solo la predicción inmediata del siguiente token.'],
                                ],
                            ],
                        ],
                    ],
                ],
            ],

            // Section: Comparison
            ['type' => BlockType::H2->value, 'content' => 'Modelos de frontera líderes'],
            [
                'type' => BlockType::TABLE->value,
                'headers' => ['Modelo', 'Proveedor', 'Ventana Contexto', 'Mejor Para'],
                'rows' => [
                    ['GPT-4o', 'OpenAI', '128k', 'Razonamiento, Conocimiento General'],
                    ['Claude 3.5 Sonnet', 'Anthropic', '200k', 'Código, Matices, Escritura Creativa'],
                    ['Gemini 1.5 Pro', 'Google', '1M+', 'Recuperación Masiva, Documentos Largos'],
                    ['Llama 3 70B', 'Meta', '8k', 'Código Abierto, Alojamiento Local'],
                ],
            ],
            // Section: Ethics
            ['type' => BlockType::H2->value, 'content' => 'El elemento humano'],
            ['type' => BlockType::Blockquote->value, 'content' => '"El riesgo no es que la IA nos destruya, sino que perdamos la capacidad únicamente humana de luchar y crecer si subcontratamos todo a las máquinas."', 'citation' => 'Dr. Elena S., Investigadora de Ética en IA'],

            ['type' => BlockType::PARAGRAPH->value, 'content' => 'A medida que integramos estas herramientas, debemos permanecer vigilantes sobre el sesgo, los derechos de autor y el desplazamiento de roles junior en la fuerza laboral. El objetivo debe ser la aumentación, no el reemplazo.'],

            ['type' => BlockType::Footnote->value, 'content' => 'Datos actualizados a Q4 2024. Fuentes: TechCrunch, Gartner, OpenSource Reports.'],
        ];
    }

    private function getGenerativeAIBlocksDe(): array
    {
        return [
            [
                'type' => BlockType::STYLE->value,
                'scoped' => false,
                'content' => '/* Scoped generic styles (aw- prefix for Article Widget) */ :root { --aw-accent: #ff6b35; --aw-accent-2: #ffb86b; } .aw-root { font-family: Inter, system-ui, -apple-system, Segoe UI, Roboto, "Helvetica Neue", Arial; padding: 0 } .aw-wrapper { max-width: 900px; margin: 0 auto; padding: 18px; border-radius: 8px } .aw-sub { font-size: 13px; margin-bottom: 10px } .aw-badge { background: linear-gradient(90deg, var(--aw-accent), var(--aw-accent-2)); padding: 6px 10px; border-radius: 999px; font-weight: 600; color: #08121a; font-size: 12px } .aw-body h2 { margin-top: 20px; margin-bottom: 8px; color: var(--aw-accent-2) } .aw-body p { line-height: 1.6; } .aw-body ul { padding-left: 20px } .aw-body blockquote { border-left: 3px solid rgba(255, 107, 53, 0.18); padding-left: 12px; font-style: italic } .aw-widgets { display: flex; gap: 16px; margin-top: 18px; flex-wrap: wrap } .aw-card { background: rgba(255, 255, 255, 0.02); padding: 12px; border-radius: 10px; flex: 1; min-width: 220px } .aw-gauge { display: flex; align-items: center; gap: 12px } .aw-gauge svg { width: 130px; height: 72px } .aw-chart { width: 100%; height: 160px; display: block } .aw-tip { background: rgba(255, 255, 255, 0.02); padding: 10px; border-radius: 8px; cursor: pointer; border: 1px solid rgba(255, 255, 255, 0.02) } .aw-tip[aria-expanded="true"] { outline: 2px solid rgba(255, 107, 53, 0.12) } .aw-tip .aw-tip-body { max-height: 0; overflow: hidden; transition: max-height .28s ease } .aw-tip[aria-expanded="true"] .aw-tip-body { max-height: 420px; padding-top: 8px } .aw-footnote { font-size: 12px; margin-top: 12px } @media (max-width:720px) { .aw-widgets { flex-direction: column } } @media print { .aw-tip { display: none } }',
            ],
            ['type' => BlockType::Header->value, 'content' => 'Die Zukunft der generativen KI', 'badge' => 'Technologie'],
            ['type' => BlockType::Subheading->value, 'content' => 'Von einfachen Chatbots zu autonomen Agenten: Wie LLMs die Regeln der Software neu schreiben.'],

            ['type' => BlockType::PARAGRAPH->value, 'content' => 'Wir stehen am Abgrund einer neuen industriellen Revolution. Sie wird nicht von Dampf oder Elektrizität angetrieben, sondern von Intelligenz selbst. Die generative KI hat sich von einer kuriosen Neuheit zu einer fundamentalen Schicht des modernen Technologie-Stacks entwickelt.'],

            // Section: Evolution
            [
                'type' => BlockType::SECTION->value,
                'content' => [
                    ['type' => BlockType::H2->value, 'content' => 'Die Beschleunigung der Intelligenz'],
                    [
                        'type' => BlockType::COLUMNS->value,
                        'columns' => [
                            [
                                'width' => 'col-md-7',
                                'content' => [
                                    ['type' => BlockType::PARAGRAPH->value, 'content' => 'Es begann mit regelbasierten Systemen (denken Sie an: riesige Berge von `if/else`). Dann platzte Machine Learning in die Party. Jetzt, mit Transformern, haben wir im Grunde magischen Steinen beigebracht, Poesie zu schreiben.'],
                                    ['type' => BlockType::PARAGRAPH->value, 'content' => 'In drei Jahren gingen wir von GPT-2 (das Mühe hatte, eine Einkaufsliste zu schreiben) zu GPT-4 (das das Anwaltsexamen besteht, während es Sonette komponiert). Speedrun-Modus: AN.'],
                                ],
                            ],
                            [
                                'width' => 'col-md-5',
                                'content' => [
                                    ['type' => 'design', 'height' => '400px', 'data' => $this->getTimelineCanvas()],
                                ],
                            ],
                        ],
                    ],
                ],
            ],
            // Section: Under the Hood - Transformers
            [
                'type' => BlockType::SECTION->value,
                'content' => [
                    ['type' => BlockType::H2->value, 'content' => "Unter der Haube: Die 'Magie' (Es ist nur Mathe)"],
                    ['type' => BlockType::PARAGRAPH->value, 'content' => 'Spoiler-Alarm: Es ist keine Magie. Es ist lineare Algebra (laufen Sie nicht weg!). Im Herzen liegt der **Transformer**, der im Wesentlichen eine riesige Excel-Tabelle ist, die gelernt hat, aufmerksam zu sein.'],
                    [
                        'type' => BlockType::COLUMNS->value,
                        'columns' => [
                            [
                                'width' => 'col-md-6',
                                'content' => [
                                    ['type' => BlockType::H3->value, 'content' => 'Self-Attention Erklärt'],
                                    ['type' => BlockType::PARAGRAPH->value, 'content' => "Wenn Sie 'Bank' sehen, denken Sie an Geld oder eine Parkbank? Das Modell nutzt **Self-Attention**, um dies kontextuell zu erkennen. Es ist, als würde das Modell die wichtigen Wörter mit Neonmarker hervorheben, während es das Rauschen ignoriert."],
                                    ['type' => BlockType::CODE->value, 'content' => "// Vereinfachte Attention-Berechnung\n\$attention_score = softmax(\n    (\$query * \$key) / sqrt(\$dimension)\n);\n\$context = \$attention_score * \$value;"],
                                ],
                            ],
                            [
                                'width' => 'col-md-6',
                                'content' => [
                                    ['type' => 'design', 'height' => '450px', 'data' => $this->getAttentionMechanismCanvas()],
                                ],
                            ],
                        ],
                    ],
                ],
            ],

            // Section: RAG
            [
                'type' => BlockType::SECTION->value,
                'content' => [
                    ['type' => BlockType::H2->value, 'content' => 'Das Goldfisch-Gedächtnis-Problem & RAG'],
                    ['type' => BlockType::PARAGRAPH->value, 'content' => "LLMs haben die Aufmerksamkeitsspanne eines Goldfisches (begrenztes Kontextfenster). Damit sie Ihre privaten Daten 'kennen', ohne neu trainiert zu werden, verwenden wir **RAG**. Stellen Sie sich vor, die KI darf beim Test schummeln, indem sie Antworten im Lehrbuch nachschlägt."],
                    [
                        'type' => BlockType::COLUMNS->value,
                        'columns' => [
                            [
                                'width' => 'col-md-7',
                                'content' => [
                                    ['type' => 'design', 'height' => '350px', 'data' => $this->getRAGFlowCanvas()],
                                ],
                            ],
                            [
                                'width' => 'col-md-5',
                                'content' => [
                                    ['type' => BlockType::H3->value, 'content' => 'Wie RAG funktioniert'],
                                    [
                                        'type' => BlockType::LIST ->value,
                                        'style' => 'ul',
                                        'items' => [
                                            '<strong>Embed:</strong> Dokumente in Vektoren umwandeln.',
                                            '<strong>Store:</strong> Vektoren in einer Datenbank speichern (wie Pinecone).',
                                            '<strong>Retrieve:</strong> Vektoren finden, die der Nutzeranfrage am nächsten sind.',
                                            '<strong>Generate:</strong> Gefundenen Text + Anfrage an das LLM füttern.',
                                        ],
                                    ],
                                ],
                            ],
                        ],
                    ],
                ],
            ],
            // Section: Alignment (RLHF)
            [
                'type' => BlockType::SECTION->value,
                'content' => [
                    ['type' => BlockType::H2->value, 'content' => 'Die Bestie zähmen: Wie man Skynet nicht erschafft'],
                    ['type' => BlockType::PARAGRAPH->value, 'content' => 'Ein Basis-LLM ist ein chaotischer Textvervollständigungs-Motor. Nach einem Kuchenrezept fragen? Toll. Nach einem Giftrezept fragen? Auch toll. Um das zu beheben (und uns sicher zu halten), verwenden wir **RLHF**. Es ist im Grunde eine Hundeschule für die KI.'],
                    [
                        'type' => BlockType::COLUMNS->value,
                        'columns' => [
                            [
                                'width' => 'col-md-6',
                                'content' => [
                                    ['type' => BlockType::H3->value, 'content' => 'Der Alignment-Zyklus'],
                                    [
                                        'type' => BlockType::LIST ->value,
                                        'items' => [
                                            '<strong>SFT:</strong> Dem Modell das Chatten beibringen (Supervised Fine-Tuning).',
                                            '<strong>Reward Model:</strong> Einen Richter trainieren, um gute vs. schlechte Antworten zu bewerten.',
                                            '<strong>PPO:</strong> Den Richter nutzen, um das Modell mittels Reinforcement Learning zu trainieren.',
                                        ],
                                        'style' => 'ul',
                                    ],
                                    ['type' => BlockType::Tip->value, 'content' => "Wir nennen das die 'Alignment-Steuer'. Manchmal macht Sicherheit das Modell langweilig. Ein schwieriges Gleichgewicht.", 'title' => 'Der Langeweile-Kompromiss'],
                                ],
                            ],
                            [
                                'width' => 'col-md-6',
                                'content' => [
                                    ['type' => 'design', 'height' => '500px', 'data' => $this->getRLHFProcessCanvas()],
                                ],
                            ],
                        ],
                    ],
                ],
            ],

            // Section: Multimodal
            [
                'type' => BlockType::SECTION->value,
                'content' => [
                    ['type' => BlockType::H2->value, 'content' => 'Jenseits von Text: Augen, Ohren und... Zehen?'],
                    ['type' => BlockType::PARAGRAPH->value, 'content' => "Wie 'sieht' GPT-4? Es benutzt keine Augäpfel. Es zerhackt Bilder in 'Patches' (stellen Sie sich vor, ein Foto in Puzzleteile zu schneiden), verwandelt sie in Zahlen und liest sie wie ein Buch."],
                    [
                        'type' => BlockType::COLUMNS->value,
                        'columns' => [
                            [
                                'width' => 'col-md-7',
                                'content' => [
                                    ['type' => 'design', 'height' => '400px', 'data' => $this->getVisionTransformerCanvas()],
                                ],
                            ],
                            [
                                'width' => 'col-md-5',
                                'content' => [
                                    ['type' => BlockType::H3->value, 'content' => 'Der Vision Transformer (ViT)'],
                                    ['type' => BlockType::PARAGRAPH->value, 'content' => "Er projiziert Bild-Patches in denselben Vektorraum wie Text. Also ist 'Eine Katze auf einer Matte' nicht nur Worte – es ist ein mathematisches Konzept, das die pelzigen Pixel mit der Textbeschreibung verknüpft."],
                                ],
                            ],
                        ],
                    ],
                ],
            ],

            // Section: Industry Impact Stats
            [
                'type' => BlockType::SECTION->value,
                'content' => [
                    ['type' => BlockType::H2->value, 'content' => 'Industrie-Auswirkungen in Zahlen'],
                    [
                        'type' => BlockType::Widgets->value,
                        'widgets' => [
                            [
                                'title' => 'Code-Generierung',
                                'description' => 'Neuer Code von KI geschrieben bis 2026: <strong>40%</strong>',
                                'type' => 'gauge',
                                'value' => 40,
                                'max' => 100,
                                'label' => 'Marktverschiebung',
                                'color' => '#8b5cf6',
                                'slot' => 'Gartner Prognose',
                            ],
                            [
                                'title' => 'Unternehmensakzeptanz',
                                'type' => 'chart',
                                'data' => [[2021, 5], [2022, 18], [2023, 45], [2024, 72]],
                                'label' => '% Unternehmen nutzen GenAI',
                                'color' => '#3b82f6',
                                'footer' => 'Schnelle Akzeptanz in Fortune 500.',
                            ],
                        ],
                    ],
                ],
            ],

            // Section: Technical Deep Dive
            ['type' => BlockType::H2->value, 'content' => 'Agenten: Wenn KI mit sich selbst spricht'],
            ['type' => BlockType::PARAGRAPH->value, 'content' => 'Der coolste neue Trend? **Flow Engineering**. Anstatt eines einzelnen Prompts bauen wir Schleifen, in denen KI-Agenten ihre eigene Arbeit planen, ausführen und kritisieren. Es ist, als gäbe man der KI einen Manager... der auch die KI ist.'],

            ['type' => BlockType::CODE->value, 'content' => "class AutonomousAgent:\n    def run(self, objective):\n        plan = self.planner.create_plan(objective)\n        while not plan.is_complete():\n            action = self.executor.next_step(plan)\n            result = action.execute()\n            self.critic.evaluate(result)\n            if result.success:\n                plan.mark_step_done()\n            else:\n                plan.adapt(result.error)"],

            ['type' => BlockType::Tip->value, 'title' => 'Entwickler-Einblick', 'content' => "Agenten sind weniger vorhersehbar als traditionelle Software. Die Implementierung robuster 'Leitplanken' und Verifizierungsschritte ist entscheidend für die Zuverlässigkeit in der Produktion."],

            // Section: Architecture Visual
            [
                'type' => BlockType::SECTION->value,
                'content' => [
                    [
                        'type' => BlockType::COLUMNS->value,
                        'columns' => [
                            [
                                'width' => 'col-md-5',
                                'content' => [
                                    ['type' => 'design', 'height' => '500px', 'data' => $this->getAgenticLoopCanvas()],
                                ],
                            ],
                            [
                                'width' => 'col-md-7',
                                'content' => [
                                    ['type' => BlockType::H3->value, 'content' => 'Die Anatomie eines Agenten'],
                                    [
                                        'type' => BlockType::LIST ->value,
                                        'style' => 'ul',
                                        'items' => [
                                            '<strong>Gedächtnis:</strong> Kurzzeitkontext und Langzeit-Vektorabruf.',
                                            '<strong>Werkzeuge:</strong> Zugriff auf APIs, Datenbanken und das Web.',
                                            '<strong>Planung:</strong> Zerlegung komplexer Ziele in Teilaufgaben (Chain of Thought).',
                                            '<strong>Aktion:</strong> Ausführen von Code oder Aufrufen externer Dienste.',
                                        ],
                                    ],
                                    ['type' => BlockType::PARAGRAPH->value, 'content' => 'Diese Architektur ermöglicht es der KI, Aufgaben zu bewältigen, die Schlussfolgerungen über die Zeit erfordern, anstatt nur die sofortige Vorhersage des nächsten Tokens.'],
                                ],
                            ],
                        ],
                    ],
                ],
            ],

            // Section: Comparison
            ['type' => BlockType::H2->value, 'content' => 'Führende Grenzmodelle'],
            [
                'type' => BlockType::TABLE->value,
                'headers' => ['Modell', 'Anbieter', 'Kontextfenster', 'Beste für'],
                'rows' => [
                    ['GPT-4o', 'OpenAI', '128k', 'Logik, Allgemeinwissen'],
                    ['Claude 3.5 Sonnet', 'Anthropic', '200k', 'Code, Nuance, Kreatives Schreiben'],
                    ['Gemini 1.5 Pro', 'Google', '1M+', 'Massiver Abruf, Lange Dokumente'],
                    ['Llama 3 70B', 'Meta', '8k', 'Open Source, Lokales Hosting'],
                ],
            ],
            // Section: Ethics
            ['type' => BlockType::H2->value, 'content' => 'Das menschliche Element'],
            ['type' => BlockType::Blockquote->value, 'content' => '"Das Risiko ist nicht, dass KI uns zerstört, sondern dass wir die einzigartig menschliche Fähigkeit zum Kampf und Wachstum verlieren, wenn wir alles an Maschinen auslagern."', 'citation' => 'Dr. Elena S., KI-Ethikforschern'],

            ['type' => BlockType::PARAGRAPH->value, 'content' => 'Während wir diese Werkzeuge integrieren, müssen wir wachsam gegenüber Vorurteilen, Urheberrechten und der Verdrängung von Junior-Rollen in der Belegschaft bleiben. Das Ziel muss Erweiterung sein, nicht Ersatz.'],

            ['type' => BlockType::Footnote->value, 'content' => 'Daten aktualisiert Q4 2024. Quellen: TechCrunch, Gartner, OpenSource Reports.'],
        ];
    }

    private function getGenerativeAIBlocksIt(): array
    {
        return [
            [
                'type' => BlockType::STYLE->value,
                'scoped' => false,
                'content' => '/* Scoped generic styles (aw- prefix for Article Widget) */ :root { --aw-accent: #ff6b35; --aw-accent-2: #ffb86b; } .aw-root { font-family: Inter, system-ui, -apple-system, Segoe UI, Roboto, "Helvetica Neue", Arial; padding: 0 } .aw-wrapper { max-width: 900px; margin: 0 auto; padding: 18px; border-radius: 8px } .aw-sub { font-size: 13px; margin-bottom: 10px } .aw-badge { background: linear-gradient(90deg, var(--aw-accent), var(--aw-accent-2)); padding: 6px 10px; border-radius: 999px; font-weight: 600; color: #08121a; font-size: 12px } .aw-body h2 { margin-top: 20px; margin-bottom: 8px; color: var(--aw-accent-2) } .aw-body p { line-height: 1.6; } .aw-body ul { padding-left: 20px } .aw-body blockquote { border-left: 3px solid rgba(255, 107, 53, 0.18); padding-left: 12px; font-style: italic } .aw-widgets { display: flex; gap: 16px; margin-top: 18px; flex-wrap: wrap } .aw-card { background: rgba(255, 255, 255, 0.02); padding: 12px; border-radius: 10px; flex: 1; min-width: 220px } .aw-gauge { display: flex; align-items: center; gap: 12px } .aw-gauge svg { width: 130px; height: 72px } .aw-chart { width: 100%; height: 160px; display: block } .aw-tip { background: rgba(255, 255, 255, 0.02); padding: 10px; border-radius: 8px; cursor: pointer; border: 1px solid rgba(255, 255, 255, 0.02) } .aw-tip[aria-expanded="true"] { outline: 2px solid rgba(255, 107, 53, 0.12) } .aw-tip .aw-tip-body { max-height: 0; overflow: hidden; transition: max-height .28s ease } .aw-tip[aria-expanded="true"] .aw-tip-body { max-height: 420px; padding-top: 8px } .aw-footnote { font-size: 12px; margin-top: 12px } @media (max-width:720px) { .aw-widgets { flex-direction: column } } @media print { .aw-tip { display: none } }',
            ],
            ['type' => BlockType::Header->value, 'content' => "Il futuro dell'IA generativa", 'badge' => 'Tecnologia'],
            ['type' => BlockType::Subheading->value, 'content' => 'Dai semplici chatbot agli agenti autonomi: Come gli LLM stanno riscrivendo le regole del software.'],

            ['type' => BlockType::PARAGRAPH->value, 'content' => "Siamo sull'orlo di una nuova rivoluzione industriale. Non spinta dal vapore o dall'elettricità, ma dall'intelligenza stessa. L'IA generativa è passata dall'essere una curiosità a uno strato fondamentale dello stack tecnologico moderno."],

            // Section: Evolution
            [
                'type' => BlockType::SECTION->value,
                'content' => [
                    ['type' => BlockType::H2->value, 'content' => "L'accelerazione dell'intelligenza"],
                    [
                        'type' => BlockType::COLUMNS->value,
                        'columns' => [
                            [
                                'width' => 'col-md-7',
                                'content' => [
                                    ['type' => BlockType::PARAGRAPH->value, 'content' => 'Tutto è iniziato con sistemi basati su regole (pensate: montagne giganti di `if/else`). Poi il Machine Learning si è unito alla festa. Ora, con i Transformer, abbiamo sostanzialmente insegnato a rocce magiche a scrivere poesie.'],
                                    ['type' => BlockType::PARAGRAPH->value, 'content' => "In tre anni, siamo passati da GPT-2 (che faticava a scrivere una lista della spesa) a GPT-4 (che supera l'esame di avvocato mentre compone sonetti). Modalità Speedrun: ATTIVA."],
                                ],
                            ],
                            [
                                'width' => 'col-md-5',
                                'content' => [
                                    ['type' => 'design', 'height' => '400px', 'data' => $this->getTimelineCanvas()],
                                ],
                            ],
                        ],
                    ],
                ],
            ],
            // Section: Under the Hood - Transformers
            [
                'type' => BlockType::SECTION->value,
                'content' => [
                    ['type' => BlockType::H2->value, 'content' => "Sotto il cofano: La 'Magia' (È solo matematica)"],
                    ['type' => BlockType::PARAGRAPH->value, 'content' => "Spoiler: Non è magia. È algebra lineare (non scappate!). Al centro di tutto c'è il **Transformer**, che è essenzialmente un foglio di calcolo gigante che ha imparato a prestare attenzione."],
                    [
                        'type' => BlockType::COLUMNS->value,
                        'columns' => [
                            [
                                'width' => 'col-md-6',
                                'content' => [
                                    ['type' => BlockType::H3->value, 'content' => "L'Auto-Attenzione Spiegata"],
                                    ['type' => BlockType::PARAGRAPH->value, 'content' => "Quando vedi 'banco', pensi ai soldi o a sederti? Il modello usa l'**Auto-Attenzione** per capirlo dal contesto. È come se il modello evidenziasse le parole importanti con un pennarello al neon ignorando il rumore."],
                                    ['type' => BlockType::CODE->value, 'content' => "// Calcolo attenzione semplificato\n\$attention_score = softmax(\n    (\$query * \$key) / sqrt(\$dimension)\n);\n\$context = \$attention_score * \$value;"],
                                ],
                            ],
                            [
                                'width' => 'col-md-6',
                                'content' => [
                                    ['type' => 'design', 'height' => '450px', 'data' => $this->getAttentionMechanismCanvas()],
                                ],
                            ],
                        ],
                    ],
                ],
            ],

            // Section: RAG
            [
                'type' => BlockType::SECTION->value,
                'content' => [
                    ['type' => BlockType::H2->value, 'content' => 'Il problema della memoria da pesce rosso & RAG'],
                    ['type' => BlockType::PARAGRAPH->value, 'content' => "Gli LLM hanno la capacità di attenzione di un pesce rosso (finestra di contesto finita). Perché 'conoscano' i tuoi dati privati senza riaddestramento, usiamo **RAG**. Pensalo come lasciare che l'IA copi all'esame guardando il libro di testo."],
                    [
                        'type' => BlockType::COLUMNS->value,
                        'columns' => [
                            [
                                'width' => 'col-md-7',
                                'content' => [
                                    ['type' => 'design', 'height' => '350px', 'data' => $this->getRAGFlowCanvas()],
                                ],
                            ],
                            [
                                'width' => 'col-md-5',
                                'content' => [
                                    ['type' => BlockType::H3->value, 'content' => 'Come funziona RAG'],
                                    [
                                        'type' => BlockType::LIST ->value,
                                        'style' => 'ul',
                                        'items' => [
                                            '<strong>Embed:</strong> Convertire documenti in vettori numerici.',
                                            '<strong>Store:</strong> Salvare vettori in un database (come Pinecone).',
                                            '<strong>Retrieve:</strong> Trovare vettori vicini alla query utente.',
                                            '<strong>Generate:</strong> Nutrire l\'LLM con il testo trovato + la query.',
                                        ],
                                    ],
                                ],
                            ],
                        ],
                    ],
                ],
            ],
            // Section: Alignment (RLHF)
            [
                'type' => BlockType::SECTION->value,
                'content' => [
                    ['type' => BlockType::H2->value, 'content' => 'Addomesticare la bestia: Come non creare Skynet'],
                    ['type' => BlockType::PARAGRAPH->value, 'content' => "Un LLM di base è un motore di completamento del testo caotico. Chiedi una ricetta per una torta? Ottimo. Una ricetta per il veleno? Ottimo anche quello. Per risolvere questo (e tenerci al sicuro), usiamo **RLHF**. È fondamentalmente mandare l'IA alla scuola di obbedienza."],
                    [
                        'type' => BlockType::COLUMNS->value,
                        'columns' => [
                            [
                                'width' => 'col-md-6',
                                'content' => [
                                    ['type' => BlockType::H3->value, 'content' => 'Il ciclo di allineamento'],
                                    [
                                        'type' => BlockType::LIST ->value,
                                        'items' => [
                                            '<strong>SFT:</strong> Insegnare al modello a chattare (Supervised Fine-Tuning).',
                                            '<strong>Reward Model:</strong> Addestrare un giudice a valutare le risposte buone vs cattive.',
                                            '<strong>PPO:</strong> Usare il giudice per addestrare il modello via apprendimento per rinforzo.',
                                        ],
                                        'style' => 'ul',
                                    ],
                                    ['type' => BlockType::Tip->value, 'content' => "Chiamiamo questo la 'Tassa di Allineamento'. A volte rendere un modello 'sicuro' lo rende noioso. È un equilibrio difficile.", 'title' => 'Il compromesso della noia'],
                                ],
                            ],
                            [
                                'width' => 'col-md-6',
                                'content' => [
                                    ['type' => 'design', 'height' => '500px', 'data' => $this->getRLHFProcessCanvas()],
                                ],
                            ],
                        ],
                    ],
                ],
            ],

            // Section: Multimodal
            [
                'type' => BlockType::SECTION->value,
                'content' => [
                    ['type' => BlockType::H2->value, 'content' => 'Oltre il testo: Occhi, orecchie e... dita?'],
                    ['type' => BlockType::PARAGRAPH->value, 'content' => "Come 'vede' GPT-4? Non usa bulbi oculari. Taglia le immagini in 'patch' (immagina di tagliare una foto in pezzi di puzzle), le trasforma in numeri e le legge come un libro."],
                    [
                        'type' => BlockType::COLUMNS->value,
                        'columns' => [
                            [
                                'width' => 'col-md-7',
                                'content' => [
                                    ['type' => 'design', 'height' => '400px', 'data' => $this->getVisionTransformerCanvas()],
                                ],
                            ],
                            [
                                'width' => 'col-md-5',
                                'content' => [
                                    ['type' => BlockType::H3->value, 'content' => 'Il Vision Transformer (ViT)'],
                                    ['type' => BlockType::PARAGRAPH->value, 'content' => "Proietta patch di immagini nello stesso spazio vettoriale del testo. Quindi, 'Un gatto su un tappeto' non sono solo parole, è un concetto matematico che collega i pixel pelosi alla descrizione testuale."],
                                ],
                            ],
                        ],
                    ],
                ],
            ],

            // Section: Industry Impact Stats
            [
                'type' => BlockType::SECTION->value,
                'content' => [
                    ['type' => BlockType::H2->value, 'content' => "Impatto sull'industria in numeri"],
                    [
                        'type' => BlockType::Widgets->value,
                        'widgets' => [
                            [
                                'title' => 'Generazione di codice',
                                'description' => 'Nuovo codice scritto da IA entro il 2026: <strong>40%</strong>',
                                'type' => 'gauge',
                                'value' => 40,
                                'max' => 100,
                                'label' => 'Spostamento mercato',
                                'color' => '#8b5cf6',
                                'slot' => 'Previsione Gartner',
                            ],
                            [
                                'title' => 'Adozione Aziendale',
                                'type' => 'chart',
                                'data' => [[2021, 5], [2022, 18], [2023, 45], [2024, 72]],
                                'label' => '% Aziende che usano GenAI',
                                'color' => '#3b82f6',
                                'footer' => 'Adozione rapida nella Fortune 500.',
                            ],
                        ],
                    ],
                ],
            ],

            // Section: Technical Deep Dive
            ['type' => BlockType::H2->value, 'content' => "Agenti: Quando l'IA parla con se stessa"],
            ['type' => BlockType::PARAGRAPH->value, 'content' => "Il trend più interessante? **Flow Engineering**. Invece di un singolo prompt, costruiamo loop in cui gli agenti IA pianificano, eseguono e criticano il proprio lavoro. È come dare all'IA un manager... che è anche l'IA."],

            ['type' => BlockType::CODE->value, 'content' => "class AutonomousAgent:\n    def run(self, objective):\n        plan = self.planner.create_plan(objective)\n        while not plan.is_complete():\n            action = self.executor.next_step(plan)\n            result = action.execute()\n            self.critic.evaluate(result)\n            if result.success:\n                plan.mark_step_done()\n            else:\n                plan.adapt(result.error)"],

            ['type' => BlockType::Tip->value, 'title' => 'Insight Sviluppatore', 'content' => "Gli agenti sono meno prevedibili del software tradizionale. Implementare 'barriere' robuste e passaggi di verifica è cruciale per l'affidabilità in produzione."],

            // Section: Architecture Visual
            [
                'type' => BlockType::SECTION->value,
                'content' => [
                    [
                        'type' => BlockType::COLUMNS->value,
                        'columns' => [
                            [
                                'width' => 'col-md-5',
                                'content' => [
                                    ['type' => 'design', 'height' => '500px', 'data' => $this->getAgenticLoopCanvas()],
                                ],
                            ],
                            [
                                'width' => 'col-md-7',
                                'content' => [
                                    ['type' => BlockType::H3->value, 'content' => "L'anatomia di un Agente"],
                                    [
                                        'type' => BlockType::LIST ->value,
                                        'style' => 'ul',
                                        'items' => [
                                            '<strong>Memoria:</strong> Contesto a breve termine e recupero vettoriale a lungo termine.',
                                            '<strong>Strumenti:</strong> Accesso a API, database e web.',
                                            '<strong>Pianificazione:</strong> Scomposizione di obiettivi complessi in sotto-task (Chain of Thought).',
                                            '<strong>Azione:</strong> Eseguire codice o chiamare servizi esterni.',
                                        ],
                                    ],
                                    ['type' => BlockType::PARAGRAPH->value, 'content' => "Questa architettura permette all'IA di affrontare compiti che richiedono ragionamento nel tempo, piuttosto che solo la previsione immediata del prossimo token."],
                                ],
                            ],
                        ],
                    ],
                ],
            ],

            // Section: Comparison
            ['type' => BlockType::H2->value, 'content' => 'Modelli di frontiera leader'],
            [
                'type' => BlockType::TABLE->value,
                'headers' => ['Modello', 'Fornitore', 'Finestra Contesto', 'Ideale Per'],
                'rows' => [
                    ['GPT-4o', 'OpenAI', '128k', 'Ragionamento, Conoscenza Generale'],
                    ['Claude 3.5 Sonnet', 'Anthropic', '200k', 'Codice, Sfumature, Scrittura Creativa'],
                    ['Gemini 1.5 Pro', 'Google', '1M+', 'Recupero Massiccio, Documenti Lunghi'],
                    ['Llama 3 70B', 'Meta', '8k', 'Open Source, Hosting Locale'],
                ],
            ],
            // Section: Ethics
            ['type' => BlockType::H2->value, 'content' => "L'elemento umano"],
            ['type' => BlockType::Blockquote->value, 'content' => '"Il rischio non è che l\'IA ci distrugga, ma che perdiamo la capacità unicamente umana di lottare e crescere se esternalizziamo tutto alle macchine."', 'citation' => 'Dr. Elena S., Ricercatrice Etica IA'],

            ['type' => BlockType::PARAGRAPH->value, 'content' => "Mentre integriamo questi strumenti, dobbiamo rimanere vigili su bias, copyright e lo spostamento dei ruoli junior nella forza lavoro. L'obiettivo deve essere l'aumento, non la sostituzione."],

            ['type' => BlockType::Footnote->value, 'content' => 'Dati aggiornati al Q4 2024. Fonti: TechCrunch, Gartner, OpenSource Reports.'],
        ];
    }

    // -------------------------------------------------------------------------
    // Canvas Figures (Replaces SVGs)
    // -------------------------------------------------------------------------

    private function getTimelineCanvas(): array
    {
        return CanvasBuilder::create()
            ->addText(250, 30, 'Model Parameter Growth', ['fontSize' => 20, 'fill' => '#475569'])
            // Axes
            ->addLine(50, 50, 50, 300, ['stroke' => '#e2e8f0'])
            ->addLine(50, 300, 450, 300, ['stroke' => '#e2e8f0'])
            // Points
            ->addCircle(60, 280, 6, ['fill' => '#3b82f6'])
            ->addText(60, 320, 'GPT-1', ['fontSize' => 12])
            ->addCircle(180, 250, 6, ['fill' => '#3b82f6'])
            ->addText(180, 320, 'GPT-2', ['fontSize' => 12])
            ->addCircle(300, 150, 6, ['fill' => '#3b82f6'])
            ->addText(300, 320, 'GPT-3', ['fontSize' => 12])
            ->addCircle(440, 60, 6, ['fill' => '#3b82f6'])
            ->addText(440, 320, 'GPT-4', ['fontSize' => 12])
            // Line
            ->addLine(60, 280, 180, 250, ['stroke' => '#3b82f6', 'strokeWidth' => 3])
            ->addLine(180, 250, 300, 150, ['stroke' => '#3b82f6', 'strokeWidth' => 3])
            ->addLine(300, 150, 440, 60, ['stroke' => '#3b82f6', 'strokeWidth' => 3])
            ->toArray();
    }

    private function getAgenticLoopCanvas(): array
    {
        return CanvasBuilder::create()
            // Central Brain
            ->addBoxWithText(200, 250, 'LLM Core', 200, 100, ['fill' => '#eff6ff', 'stroke' => '#3b82f6'])
            // Components
            ->addBoxWithText(225, 80, 'Planner', 150, 80)
            ->addBoxWithText(450, 250, 'Tools / API', 120, 100)
            ->addBoxWithText(225, 440, 'Critic / Verify', 150, 80)
            ->addBoxWithText(30, 250, 'Memory', 120, 100)
            // Edges (Simplified for now as straight lines)
            ->addLine(300, 250, 300, 160, ['stroke' => '#94a3b8']) // To Planner
            ->addLine(400, 300, 450, 300, ['stroke' => '#94a3b8']) // To Tools
            ->addLine(300, 350, 300, 440, ['stroke' => '#94a3b8']) // To Critic
            ->addLine(200, 300, 150, 300, ['stroke' => '#94a3b8']) // To Memory
            ->toArray();
    }

    private function getAttentionMechanismCanvas(): array
    {
        return CanvasBuilder::create()
            // Inputs
            ->addText(100, 40, 'Query (Q)')
            ->addText(300, 40, 'Key (K)')
            ->addText(500, 40, 'Value (V)')
            // MatMul 1
            ->addBoxWithText(150, 80, 'MatMul', 100, 60)
            // Softmax
            ->addBoxWithText(150, 180, 'Softmax', 100, 60, ['fill' => '#ffe4e6', 'stroke' => '#e11d48'])
            // MatMul 2
            ->addBoxWithText(350, 280, 'MatMul', 100, 60)
            // Output
            ->addBoxWithText(350, 360, 'Context Vector', 140, 40, ['fill' => '#eff6ff', 'stroke' => '#3b82f6'])
            // Connections
            ->addLine(100, 50, 160, 80)
            ->addLine(300, 50, 240, 80)
            ->addLine(200, 140, 200, 180)
            ->addLine(200, 240, 350, 300)
            ->addLine(500, 50, 440, 280)
            ->addLine(350, 340, 350, 360)
            ->toArray();
    }

    private function getRAGFlowCanvas(): array
    {
        return CanvasBuilder::create()
            ->addText(50, 150, 'User Query', ['fontWeight' => 'bold'])
            ->addBoxWithText(110, 130, 'Encoder', 80, 40)
            ->addBoxWithText(250, 110, 'Vector DB', 100, 80, ['fill' => '#fff7ed', 'stroke' => '#f97316'])
            ->addBoxWithText(420, 110, 'Context', 80, 80)
            ->addBoxWithText(420, 240, 'LLM', 80, 50, ['fill' => '#eff6ff'])
            ->addLine(80, 150, 110, 150)
            ->addLine(190, 150, 250, 150)
            ->addLine(350, 150, 420, 150)
            ->addLine(460, 190, 460, 240)
            ->toArray();
    }

    // Placeholder for others to save time, using simple boxes
    private function getRLHFProcessCanvas(): array
    {
        return CanvasBuilder::create()
            ->addBoxWithText(50, 50, 'Pretraining', 120, 60)
            ->addLine(110, 110, 110, 150)
            ->addBoxWithText(50, 150, 'SFT (Fine-Tuning)', 120, 60)
            ->addLine(110, 210, 110, 250)
            ->addBoxWithText(50, 250, 'Reward Modeling', 120, 60)
            ->addLine(110, 310, 110, 350)
            ->addBoxWithText(50, 350, 'RL (PPO)', 120, 60, ['fill' => '#f0fdf4', 'stroke' => '#16a34a'])
            ->toArray();
    }

    private function getVisionTransformerCanvas(): array
    {
        return CanvasBuilder::create()
            ->addRect(50, 50, 100, 100, ['fill' => '#f87171']) // Imaginary Image
            ->addText(75, 100, 'Image')
            ->addLine(150, 100, 200, 100)
            ->addBoxWithText(200, 50, 'Patches', 80, 100)
            ->addLine(280, 100, 330, 100)
            ->addBoxWithText(330, 50, 'Linear Proj', 100, 100)
            ->addLine(430, 100, 480, 100)
            ->addBoxWithText(480, 50, 'Transformer', 100, 100, ['fill' => '#eff6ff'])
            ->toArray();
    }

    // -------------------------------------------------------------------------
    // Canvas Figures for Website Architecture (Replaces SVGs)
    // -------------------------------------------------------------------------

    private function getTechStackCanvas(): array
    {
        return CanvasBuilder::create()
            // Infrastructure
            ->addBoxWithText(200, 240, 'Server (Nginx / PHP-FPM)', 300, 40, ['fill' => '#1e293b', 'stroke' => '#0f172a', 'textColor' => '#ffffff'])
            // Framework
            ->addBoxWithText(200, 190, 'Laravel Framework', 280, 40, ['fill' => '#ef4444', 'stroke' => '#b91c1c', 'textColor' => '#ffffff'])
            // Logic
            ->addBoxWithText(200, 140, 'App Logic / Models', 260, 40, ['fill' => '#8b5cf6', 'stroke' => '#6d28d9', 'textColor' => '#ffffff'])
            // Frontend
            ->addBoxWithText(200, 90, 'Blade Views + Alpine.js', 240, 40, ['fill' => '#f59e0b', 'stroke' => '#b45309', 'textColor' => '#ffffff'])
            ->toArray();
    }

    private function getMVCCanvas(): array
    {
        return CanvasBuilder::create()
            // User
            ->addCircle(60, 175, 30, ['fill' => '#eff6ff', 'stroke' => '#3b82f6', 'strokeWidth' => 2])
            ->addText(60, 225, 'You')
            // Router
            ->addBoxWithText(190, 175, 'Router', 80, 50, ['fill' => 'white', 'stroke' => '#cbd5e1'])
            // Controller
            ->addBoxWithText(330, 175, 'Controller', 100, 50, ['fill' => '#f0fdf4', 'stroke' => '#16a34a'])
            // Model
            ->addBoxWithText(330, 75, 'Model', 100, 50, ['fill' => 'white', 'stroke' => '#cbd5e1'])
            // Database (Represented as Box for now)
            ->addBoxWithText(455, 65, 'Database', 60, 50, ['fill' => '#fff7ed', 'stroke' => '#f97316'])
            // View
            ->addBoxWithText(330, 275, 'View', 100, 50, ['fill' => '#fff1f2', 'stroke' => '#e11d48'])

            // Arrows
            ->addLine(90, 175, 150, 175, ['stroke' => '#64748b', 'strokeWidth' => 2]) // User -> Router
            ->addLine(230, 175, 280, 175, ['stroke' => '#64748b', 'strokeWidth' => 2]) // Router -> Controller
            ->addLine(330, 150, 330, 100, ['stroke' => '#64748b', 'strokeWidth' => 2]) // Controller -> Model
            ->addLine(380, 75, 425, 65, ['stroke' => '#64748b', 'strokeWidth' => 2]) // Model -> DB
            ->addLine(330, 200, 330, 250, ['stroke' => '#64748b', 'strokeWidth' => 2]) // Controller -> View

            // View -> User (Curved approximation with lines for now, or direct)
            ->addLine(280, 275, 60, 205, ['stroke' => '#64748b', 'strokeWidth' => 2, 'strokeDasharray' => '4'])
            ->toArray();
    }

    private function getBlockRendererCanvas(): array
    {
        return CanvasBuilder::create()
            // Input JSON
            ->addBoxWithText(110, 80, 'JSON Array', 120, 60, ['fill' => '#f0fdf4', 'stroke' => '#22c55e'])

            // Loop
            ->addBoxWithText(300, 80, 'Loop & Identify', 160, 60, ['fill' => 'white', 'stroke' => '#3b82f6'])

            // Switch
            ->addBoxWithText(300, 190, 'Switch (Type)', 100, 60, ['fill' => 'white', 'stroke' => '#8b5cf6'])

            // Components
            ->addBoxWithText(150, 305, '<x-header />', 100, 40, ['fill' => '#fff7ed', 'stroke' => '#f97316'])
            ->addBoxWithText(300, 305, '<x-image />', 100, 40, ['fill' => '#fff7ed', 'stroke' => '#f97316'])
            ->addBoxWithText(450, 305, '<x-code />', 100, 40, ['fill' => '#fff7ed', 'stroke' => '#f97316'])

            // Connections
            ->addLine(170, 80, 220, 80)
            ->addLine(300, 110, 300, 160)
            ->addLine(250, 200, 150, 285)
            ->addLine(300, 220, 300, 285)
            ->addLine(350, 200, 450, 285)
            ->toArray();
    }

    private function getArchitectureOverviewCanvas(): array
    {
        return CanvasBuilder::create()
            // Zones
            ->addRect(20, 40, 200, 320, ['fill' => '#f8fafc', 'stroke' => '#e2e8f0'])
            ->addText(120, 70, 'Client Layer', ['fontSize' => 11, 'color' => '#64748b'])

            ->addRect(260, 40, 280, 320, ['fill' => '#f8fafc', 'stroke' => '#e2e8f0'])
            ->addText(400, 70, 'Application Core', ['fontSize' => 11, 'color' => '#64748b'])

            ->addRect(580, 40, 200, 320, ['fill' => '#f8fafc', 'stroke' => '#e2e8f0'])
            ->addText(680, 70, 'Data Persistence', ['fontSize' => 11, 'color' => '#64748b'])

            // Client Nodes
            ->addBoxWithText(120, 145, 'Browser / Device', 140, 50)
            ->addBoxWithText(120, 245, 'Blade + Alpine.js', 140, 50, ['fill' => '#eff6ff', 'stroke' => '#3b82f6'])

            // Server Nodes
            ->addBoxWithText(400, 125, 'Laravel 11 Framework', 220, 30, ['fill' => 'white', 'stroke' => '#94a3b8', 'textColor' => '#f43f5e'])
            ->addBoxWithText(400, 170, 'Routing / Middleware', 180, 40)
            ->addBoxWithText(400, 230, 'Business Logic', 180, 40)
            ->addBoxWithText(400, 290, 'Eloquent ORM', 180, 40)

            // Data Nodes
            ->addBoxWithText(680, 160, 'MySQL Main DB', 140, 60, ['fill' => '#fff7ed', 'stroke' => '#f97316'])
            ->addBoxWithText(680, 260, 'Redis Cache', 140, 60, ['fill' => '#fef2f2', 'stroke' => '#ef4444'])

            // Connections
            ->addLine(190, 145, 310, 170)
            ->addLine(400, 190, 400, 210)
            ->addLine(400, 250, 400, 270)
            ->addLine(490, 290, 610, 160)
            ->addLine(490, 230, 610, 260)
            ->toArray();
    }

    private function getDirectoryStructureCanvas(): array
    {
        return CanvasBuilder::create()
            ->addText(60, 30, '/immune-2', ['fontWeight' => 'bold'])

            // App
            ->addLine(30, 40, 30, 80)
            ->addLine(30, 80, 50, 80)
            ->addBoxWithText(80, 72, 'app', 60, 25, ['fill' => '#dbeafe', 'stroke' => '#3b82f6'])

            // Models
            ->addLine(50, 80, 50, 160)
            ->addLine(50, 100, 70, 100)
            ->addText(100, 105, 'Models/ (Article.php)')

            // Services
            ->addLine(50, 130, 70, 130)
            ->addText(100, 135, 'Services/ (BlockRenderer.php)')

            // Controllers
            ->addLine(50, 160, 70, 160)
            ->addText(100, 165, 'Http/Controllers/')

            // Database
            ->addLine(30, 80, 30, 200)
            ->addLine(30, 200, 50, 200)
            ->addBoxWithText(90, 192, 'database', 80, 25, ['fill' => '#ffedd5', 'stroke' => '#f97316'])
            ->addLine(50, 200, 50, 230)
            ->addLine(50, 230, 70, 230)
            ->addText(120, 235, 'seeders/ (ArticleSeeder.php)')

            // Resources
            ->addLine(30, 200, 30, 300)
            ->addLine(30, 300, 50, 300)
            ->addBoxWithText(90, 292, 'resources', 80, 25, ['fill' => '#dcfce7', 'stroke' => '#22c55e'])
            ->addLine(50, 300, 50, 330)
            ->addLine(50, 330, 70, 330)
            ->addText(120, 335, 'views/')
            ->toArray();
    }

    private function getWebsiteArchitectureBlocks(string $lang = 'en'): array
    {
        return match ($lang) {
            'fr' => $this->getWebsiteArchitectureBlocksFr(),
            'es' => $this->getWebsiteArchitectureBlocksEs(),
            'de' => $this->getWebsiteArchitectureBlocksDe(),
            'it' => $this->getWebsiteArchitectureBlocksIt(),
            default => $this->getWebsiteArchitectureBlocksEn(),
        };
    }

    private function getWebsiteArchitectureBlocksFr(): array
    {
        return [
            [
                'type' => BlockType::STYLE->value,
                'scoped' => false,
                'content' => '/* Scoped generic styles (aw- prefix for Article Widget) */ :root { --aw-accent: #ff6b35; --aw-accent-2: #ffb86b; } .aw-root { font-family: Inter, system-ui, -apple-system, Segoe UI, Roboto, "Helvetica Neue", Arial; padding: 0 } .aw-wrapper { max-width: 900px; margin: 0 auto; padding: 18px; border-radius: 8px } .aw-sub { font-size: 13px; margin-bottom: 10px } .aw-badge { background: linear-gradient(90deg, var(--aw-accent), var(--aw-accent-2)); padding: 6px 10px; border-radius: 999px; font-weight: 600; color: #08121a; font-size: 12px } .aw-body h2 { margin-top: 20px; margin-bottom: 8px; color: var(--aw-accent-2) } .aw-body p { line-height: 1.6; } .aw-body ul { padding-left: 20px } .aw-body blockquote { border-left: 3px solid rgba(255, 107, 53, 0.18); padding-left: 12px; font-style: italic } .aw-widgets { display: flex; gap: 16px; margin-top: 18px; flex-wrap: wrap } .aw-card { background: rgba(255, 255, 255, 0.02); padding: 12px; border-radius: 10px; flex: 1; min-width: 220px } .aw-gauge { display: flex; align-items: center; gap: 12px } .aw-gauge svg { width: 130px; height: 72px } .aw-chart { width: 100%; height: 160px; display: block } .aw-tip { background: rgba(255, 255, 255, 0.02); padding: 10px; border-radius: 8px; cursor: pointer; border: 1px solid rgba(255, 255, 255, 0.02) } .aw-tip[aria-expanded="true"] { outline: 2px solid rgba(255, 107, 53, 0.12) } .aw-tip .aw-tip-body { max-height: 0; overflow: hidden; transition: max-height .28s ease } .aw-tip[aria-expanded="true"] .aw-tip-body { max-height: 420px; padding-top: 8px } .aw-footnote { font-size: 12px; margin-top: 12px } @media (max-width:720px) { .aw-widgets { flex-direction: column } } @media print { .aw-tip { display: none } }',
            ],
            ['type' => BlockType::H2->value, 'content' => 'Meta-Niveau : Le code sur lequel vous cliquez'],
            ['type' => BlockType::PARAGRAPH->value, 'content' => "Bienvenue dans la matrice. Vous pensez peut-être que c'est juste une page web, mais c'est une symphonie soigneusement orchestrée de PHP, HTML et d'un serveur très fatigué."],

            // Section: The Stack
            [
                'type' => BlockType::SECTION->value,
                'content' => [
                    ['type' => BlockType::H2->value, 'content' => 'La Stack : Une lasagne à 4 couches'],
                    ['type' => BlockType::PARAGRAPH->value, 'content' => "On aime nos stacks comme on aime notre café : forts, simples et capables de nous empêcher de dormir (attendez, ça c'est un bug)."],
                    [
                        'type' => BlockType::COLUMNS->value,
                        'columns' => [
                            [
                                'width' => 'col-md-6',
                                'content' => [
                                    [
                                        'type' => BlockType::LIST ->value,
                                        'style' => 'ul',
                                        'items' => [
                                            '<strong>Laravel 10 :</strong> Le vaisseau mère. Gère le routage, les requêtes DB et la sécurité. Nous utilisons spécifiquement <code>laravel/socialite</code> pour OAuth et <code>laravel/sanctum</code> pour les tokens API.',
                                            '<strong>Blade :</strong> L\'artiste. Transforme les données ennuyeuses en magnifique HTML.',
                                            '<strong>Alpine.js :</strong> Le magicien. Ajoute de l\'interactivité sans peser 2MB.',
                                            '<strong>Reverb (WebSockets) :</strong> Ce curseur live ? C\'est <code>laravel/reverb</code> qui pousse des événements temps réel via WebSocket.',
                                            '<strong>Browsershot :</strong> Pour générer des PDF ou screenshots, on pilote un Chrome headless avec <code>spatie/browsershot</code>.',
                                        ],
                                    ],
                                ],
                            ],
                            [
                                'width' => 'col-md-6',
                                'content' => [
                                    ['type' => 'design', 'height' => '300px', 'data' => $this->getTechStackCanvas()],
                                ],
                            ],
                        ],
                    ],
                ],
            ],

            // Section: MVC
            [
                'type' => BlockType::SECTION->value,
                'content' => [
                    ['type' => BlockType::H2->value, 'content' => 'MVC : Le cycle de la vie'],
                    ['type' => BlockType::PARAGRAPH->value, 'content' => "Chaque clic fait naître une 'Requête'. Elle voyage dans les tuyaux sombres d'internet pour rencontrer son destin."],
                    [
                        'type' => BlockType::COLUMNS->value,
                        'columns' => [
                            [
                                'width' => 'col-md-12',
                                'content' => [
                                    ['type' => 'design', 'height' => '350px', 'data' => $this->getMVCCanvas()],
                                ],
                            ],
                        ],
                    ],
                    ['type' => BlockType::PARAGRAPH->value, 'content' => '1. **Routeur** : L\'agent de circulation. "Tu veux /home ? Couloir 3."'],
                    ['type' => BlockType::PARAGRAPH->value, 'content' => '2. **Contrôleur** : Le manager intermédiaire. "J\'ai besoin de données ! Modèle, donne-moi les articles !"'],
                    ['type' => BlockType::PARAGRAPH->value, 'content' => '3. **Modèle** : Le bibliothécaire. "Voici les registres demandés."'],
                    ['type' => BlockType::PARAGRAPH->value, 'content' => '4. **Vue** : Le décorateur. "Je vais rendre ce JSON fabuleux."'],
                ],
            ],

            // Section: The Rendering Engine
            [
                'type' => BlockType::SECTION->value,
                'content' => [
                    ['type' => BlockType::H2->value, 'content' => 'Le moteur de rendu : Des tortues jusqu\'en bas'],
                    ['type' => BlockType::PARAGRAPH->value, 'content' => "Cet article n'est pas du HTML statique. C'est un tableau JSON dynamique stocké en base. On a construit un `BlockRenderer` qui boucle récursivement dessus."],
                    [
                        'type' => BlockType::COLUMNS->value,
                        'columns' => [
                            [
                                'width' => 'col-md-7',
                                'content' => [
                                    ['type' => 'design', 'height' => '400px', 'data' => $this->getBlockRendererCanvas()],
                                ],
                            ],
                            [
                                'width' => 'col-md-5',
                                'content' => [
                                    ['type' => BlockType::PARAGRAPH->value, 'content' => "Pourquoi ? Flexibilité. On peut injecter du Code, des Tips, des Alertes, et même des layouts entiers dans d'autres layouts sans toucher au code."],
                                    ['type' => BlockType::CODE->value, 'content' => "foreach (\$blocks as \$block) {\n  switch (\$block['type']) {\n    case 'header': return <x-header ... />;\n    case 'image': return <x-image ... />;\n  }\n}"],
                                ],
                            ],
                        ],
                    ],
                ],
            ],

            // Section: Real-Time Magic
            [
                'type' => BlockType::SECTION->value,
                'content' => [
                    ['type' => BlockType::H2->value, 'content' => 'Magie Temps Réel avec Reverb'],
                    ['type' => BlockType::PARAGRAPH->value, 'content' => "On utilise <code>arthurkushman/php-wss</code> et Laravel Reverb pour les WebSockets. Ça permet de diffuser des événements (comme 'User X écrit') instantanément, en contournant la base de données."],
                ],
            ],
        ];
    }

    private function getWebsiteArchitectureBlocksEs(): array
    {
        return [
            [
                'type' => BlockType::STYLE->value,
                'scoped' => false,
                'content' => '/* Scoped generic styles (aw- prefix for Article Widget) */ :root { --aw-accent: #ff6b35; --aw-accent-2: #ffb86b; } .aw-root { font-family: Inter, system-ui, -apple-system, Segoe UI, Roboto, "Helvetica Neue", Arial; padding: 0 } .aw-wrapper { max-width: 900px; margin: 0 auto; padding: 18px; border-radius: 8px } .aw-sub { font-size: 13px; margin-bottom: 10px } .aw-badge { background: linear-gradient(90deg, var(--aw-accent), var(--aw-accent-2)); padding: 6px 10px; border-radius: 999px; font-weight: 600; color: #08121a; font-size: 12px } .aw-body h2 { margin-top: 20px; margin-bottom: 8px; color: var(--aw-accent-2) } .aw-body p { line-height: 1.6; } .aw-body ul { padding-left: 20px } .aw-body blockquote { border-left: 3px solid rgba(255, 107, 53, 0.18); padding-left: 12px; font-style: italic } .aw-widgets { display: flex; gap: 16px; margin-top: 18px; flex-wrap: wrap } .aw-card { background: rgba(255, 255, 255, 0.02); padding: 12px; border-radius: 10px; flex: 1; min-width: 220px } .aw-gauge { display: flex; align-items: center; gap: 12px } .aw-gauge svg { width: 130px; height: 72px } .aw-chart { width: 100%; height: 160px; display: block } .aw-tip { background: rgba(255, 255, 255, 0.02); padding: 10px; border-radius: 8px; cursor: pointer; border: 1px solid rgba(255, 255, 255, 0.02) } .aw-tip[aria-expanded="true"] { outline: 2px solid rgba(255, 107, 53, 0.12) } .aw-tip .aw-tip-body { max-height: 0; overflow: hidden; transition: max-height .28s ease } .aw-tip[aria-expanded="true"] .aw-tip-body { max-height: 420px; padding-top: 8px } .aw-footnote { font-size: 12px; margin-top: 12px } @media (max-width:720px) { .aw-widgets { flex-direction: column } } @media print { .aw-tip { display: none } }',
            ],
            ['type' => BlockType::H2->value, 'content' => 'Nivel Meta: El código en el que estás haciendo clic'],
            ['type' => BlockType::PARAGRAPH->value, 'content' => 'Bienvenido a la matrix. Podrías pensar que esto es solo una página web, pero en realidad es una sinfonía cuidadosamente orquestada de PHP, HTML y un servidor muy cansado.'],

            // Section: The Stack
            [
                'type' => BlockType::SECTION->value,
                'content' => [
                    ['type' => BlockType::H2->value, 'content' => 'La Pila (Stack): Una lasaña de 4 capas'],
                    ['type' => BlockType::PARAGRAPH->value, 'content' => 'Nos gustan nuestras pilas como nos gusta nuestro café: fuertes, simples y capaces de mantenernos despiertos por la noche (espera, eso es un bug).'],
                    [
                        'type' => BlockType::COLUMNS->value,
                        'columns' => [
                            [
                                'width' => 'col-md-6',
                                'content' => [
                                    [
                                        'type' => BlockType::LIST ->value,
                                        'style' => 'ul',
                                        'items' => [
                                            '<strong>Laravel 10:</strong> La nave nodriza. Maneja todo el enrutamiento, consultas a la base de datos y seguridad. Usamos específicamente <code>laravel/socialite</code> para OAuth y <code>laravel/sanctum</code> para tokens API.',
                                            '<strong>Blade:</strong> El artista. Convierte datos aburridos en HTML hermoso.',
                                            '<strong>Alpine.js:</strong> El mago. Añade interactividad sin necesitar un tamaño de paquete de 2MB.',
                                            '<strong>Reverb (WebSockets):</strong> ¿Ese cursor en vivo que ves? Eso es <code>laravel/reverb</code> empujando eventos en tiempo real a través de una conexión WebSocket.',
                                            '<strong>Browsershot:</strong> Cuando generamos informes PDF o capturas de pantalla, usamos <code>spatie/browsershot</code> para controlar una instancia de Chrome sin cabeza.',
                                        ],
                                    ],
                                ],
                            ],
                            [
                                'width' => 'col-md-6',
                                'content' => [
                                    ['type' => 'design', 'height' => '300px', 'data' => $this->getTechStackCanvas()],
                                ],
                            ],
                        ],
                    ],
                ],
            ],

            // Section: MVC
            [
                'type' => BlockType::SECTION->value,
                'content' => [
                    ['type' => BlockType::H2->value, 'content' => 'MVC: El ciclo de la vida'],
                    ['type' => BlockType::PARAGRAPH->value, 'content' => "Cada vez que haces clic en un enlace, nace una 'Solicitud'. Viaja a través de las tuberías oscuras de internet para encontrarse con su destino."],
                    [
                        'type' => BlockType::COLUMNS->value,
                        'columns' => [
                            [
                                'width' => 'col-md-12',
                                'content' => [
                                    ['type' => 'design', 'height' => '350px', 'data' => $this->getMVCCanvas()],
                                ],
                            ],
                        ],
                    ],
                    ['type' => BlockType::PARAGRAPH->value, 'content' => '1. **Router**: El policía de tráfico. "¿Quieres /home? Ve por el pasillo 3."'],
                    ['type' => BlockType::PARAGRAPH->value, 'content' => '2. **Controlador**: El gerente intermedio. "¡Necesito datos! ¡Modelo, consígueme los artículos!"'],
                    ['type' => BlockType::PARAGRAPH->value, 'content' => '3. **Modelo**: El bibliotecario. "Aquí están los registros que pediste."'],
                    ['type' => BlockType::PARAGRAPH->value, 'content' => '4. **Vista**: El decorador. "Haré que este JSON se vea fabuloso."'],
                ],
            ],

            // Section: The Rendering Engine
            [
                'type' => BlockType::SECTION->value,
                'content' => [
                    ['type' => BlockType::H2->value, 'content' => 'El motor de renderizado: Tortugas hasta el fondo'],
                    ['type' => BlockType::PARAGRAPH->value, 'content' => 'Este artículo no es HTML estático. Es un array JSON dinámico almacenado en nuestra base de datos MySQL. Construimos un componente `BlockRenderer` personalizado que recorre recursivamente estos datos.'],
                    [
                        'type' => BlockType::COLUMNS->value,
                        'columns' => [
                            [
                                'width' => 'col-md-7',
                                'content' => [
                                    ['type' => 'design', 'height' => '400px', 'data' => $this->getBlockRendererCanvas()],
                                ],
                            ],
                            [
                                'width' => 'col-md-5',
                                'content' => [
                                    ['type' => BlockType::PARAGRAPH->value, 'content' => '¿Por qué hacer esto? Flexibilidad. Podemos inyectar bloques de Código, Consejos, Alertas e incluso diseños completos (Columnas) dentro de otros diseños sin tocar el código base.'],
                                    ['type' => BlockType::CODE->value, 'content' => "foreach (\$blocks as \$block) {\n  switch (\$block['type']) {\n    case 'header': return <x-header ... />;\n    case 'image': return <x-image ... />;\n  }\n}"],
                                ],
                            ],
                        ],
                    ],
                ],
            ],

            // Section: Real-Time Magic
            [
                'type' => BlockType::SECTION->value,
                'content' => [
                    ['type' => BlockType::H2->value, 'content' => 'Magia en tiempo real con Reverb'],
                    ['type' => BlockType::PARAGRAPH->value, 'content' => "Usamos <code>arthurkushman/php-wss</code> y Laravel Reverb para manejar conexiones WebSocket. Esto nos permite transmitir eventos (como 'Usuario X está escribiendo') a todos los clientes conectados instantáneamente, evitando la base de datos."],
                ],
            ],
        ];
    }

    private function getWebsiteArchitectureBlocksDe(): array
    {
        return [
            [
                'type' => BlockType::STYLE->value,
                'scoped' => false,
                'content' => '/* Scoped generic styles (aw- prefix for Article Widget) */ :root { --aw-accent: #ff6b35; --aw-accent-2: #ffb86b; } .aw-root { font-family: Inter, system-ui, -apple-system, Segoe UI, Roboto, "Helvetica Neue", Arial; padding: 0 } .aw-wrapper { max-width: 900px; margin: 0 auto; padding: 18px; border-radius: 8px } .aw-sub { font-size: 13px; margin-bottom: 10px } .aw-badge { background: linear-gradient(90deg, var(--aw-accent), var(--aw-accent-2)); padding: 6px 10px; border-radius: 999px; font-weight: 600; color: #08121a; font-size: 12px } .aw-body h2 { margin-top: 20px; margin-bottom: 8px; color: var(--aw-accent-2) } .aw-body p { line-height: 1.6; } .aw-body ul { padding-left: 20px } .aw-body blockquote { border-left: 3px solid rgba(255, 107, 53, 0.18); padding-left: 12px; font-style: italic } .aw-widgets { display: flex; gap: 16px; margin-top: 18px; flex-wrap: wrap } .aw-card { background: rgba(255, 255, 255, 0.02); padding: 12px; border-radius: 10px; flex: 1; min-width: 220px } .aw-gauge { display: flex; align-items: center; gap: 12px } .aw-gauge svg { width: 130px; height: 72px } .aw-chart { width: 100%; height: 160px; display: block } .aw-tip { background: rgba(255, 255, 255, 0.02); padding: 10px; border-radius: 8px; cursor: pointer; border: 1px solid rgba(255, 255, 255, 0.02) } .aw-tip[aria-expanded="true"] { outline: 2px solid rgba(255, 107, 53, 0.12) } .aw-tip .aw-tip-body { max-height: 0; overflow: hidden; transition: max-height .28s ease } .aw-tip[aria-expanded="true"] .aw-tip-body { max-height: 420px; padding-top: 8px } .aw-footnote { font-size: 12px; margin-top: 12px } @media (max-width:720px) { .aw-widgets { flex-direction: column } } @media print { .aw-tip { display: none } }',
            ],
            ['type' => BlockType::H2->value, 'content' => 'Meta-Ebene: Der Code, auf den Sie klicken'],
            ['type' => BlockType::PARAGRAPH->value, 'content' => 'Willkommen in der Matrix. Sie denken vielleicht, dies sei nur eine Webseite, aber es ist tatsächlich eine sorgfältig orchestrierte Symphonie aus PHP, HTML und einem sehr müden Server.'],

            // Section: The Stack
            [
                'type' => BlockType::SECTION->value,
                'content' => [
                    ['type' => BlockType::H2->value, 'content' => 'Der Stack: Eine 4-Schichten-Lasagne'],
                    ['type' => BlockType::PARAGRAPH->value, 'content' => 'Wir mögen unsere Stacks wie unseren Kaffee: stark, einfach und fähig, uns nachts wach zu halten (warte, das ist ein Bug).'],
                    [
                        'type' => BlockType::COLUMNS->value,
                        'columns' => [
                            [
                                'width' => 'col-md-6',
                                'content' => [
                                    [
                                        'type' => BlockType::LIST ->value,
                                        'style' => 'ul',
                                        'items' => [
                                            '<strong>Laravel 10:</strong> Das Mutterschiff. Verwaltet das gesamte Routing, Datenbankabfragen und Sicherheit. Wir verwenden speziell <code>laravel/socialite</code> für OAuth und <code>laravel/sanctum</code> für API-Token.',
                                            '<strong>Blade:</strong> Der Künstler. Verwandelt langweilige Daten in schönes HTML.',
                                            '<strong>Alpine.js:</strong> Der Magier. Fügt Interaktivität hinzu, ohne ein 2MB-Bundle zu benötigen.',
                                            '<strong>Reverb (WebSockets):</strong> Dieser Live-Cursor, den Sie sehen? Das ist <code>laravel/reverb</code>, das Echtzeit-Events über eine WebSocket-Verbindung pusht.',
                                            '<strong>Browsershot:</strong> Wenn wir PDF-Berichte oder Screenshots generieren, verwenden wir <code>spatie/browsershot</code>, um eine Headless-Chrome-Instanz zu steuern.',
                                        ],
                                    ],
                                ],
                            ],
                            [
                                'width' => 'col-md-6',
                                'content' => [
                                    ['type' => 'design', 'height' => '300px', 'data' => $this->getTechStackCanvas()],
                                ],
                            ],
                        ],
                    ],
                ],
            ],

            // Section: MVC
            [
                'type' => BlockType::SECTION->value,
                'content' => [
                    ['type' => BlockType::H2->value, 'content' => 'MVC: Der Kreis des Lebens'],
                    ['type' => BlockType::PARAGRAPH->value, 'content' => "Jedes Mal, wenn Sie auf einen Link klicken, wird ein 'Request' geboren. Er reist durch die dunklen Rohre des Internets, um sein Schicksal zu treffen."],
                    [
                        'type' => BlockType::COLUMNS->value,
                        'columns' => [
                            [
                                'width' => 'col-md-12',
                                'content' => [
                                    ['type' => 'design', 'height' => '350px', 'data' => $this->getMVCCanvas()],
                                ],
                            ],
                        ],
                    ],
                    ['type' => BlockType::PARAGRAPH->value, 'content' => '1. **Router**: Der Verkehrspolizist. "Sie wollen /home? Gehen Sie Gang 3 runter."'],
                    ['type' => BlockType::PARAGRAPH->value, 'content' => '2. **Controller**: Der mittlere Manager. "Ich brauche Daten! Model, besorg mir die Artikel!"'],
                    ['type' => BlockType::PARAGRAPH->value, 'content' => '3. **Model**: Der Bibliothekar. "Hier sind die Aufzeichnungen, nach denen Sie gefragt haben."'],
                    ['type' => BlockType::PARAGRAPH->value, 'content' => '4. **View**: Der Dekorateur. "Ich sorge dafür, dass dieses JSON fabelhaft aussieht."'],
                ],
            ],

            // Section: The Rendering Engine
            [
                'type' => BlockType::SECTION->value,
                'content' => [
                    ['type' => BlockType::H2->value, 'content' => 'Die Rendering-Engine: Schildkröten bis ganz nach unten'],
                    ['type' => BlockType::PARAGRAPH->value, 'content' => 'Dieser Artikel ist kein statisches HTML. Es ist ein dynamisches JSON-Array, das in unserer MySQL-Datenbank gespeichert ist. Wir haben eine benutzerdefinierte `BlockRenderer`-Komponente gebaut, die rekursiv durch diese Daten schleift.'],
                    [
                        'type' => BlockType::COLUMNS->value,
                        'columns' => [
                            [
                                'width' => 'col-md-7',
                                'content' => [
                                    ['type' => 'design', 'height' => '400px', 'data' => $this->getBlockRendererCanvas()],
                                ],
                            ],
                            [
                                'width' => 'col-md-5',
                                'content' => [
                                    ['type' => BlockType::PARAGRAPH->value, 'content' => 'Warum das tun? Flexibilität. Wir können Code-Blöcke, Tipps, Warnungen und sogar ganze Layouts (Spalten) in andere Layouts injizieren, ohne die Codebasis zu berühren.'],
                                    ['type' => BlockType::CODE->value, 'content' => "foreach (\$blocks as \$block) {\n  switch (\$block['type']) {\n    case 'header': return <x-header ... />;\n    case 'image': return <x-image ... />;\n  }\n}"],
                                ],
                            ],
                        ],
                    ],
                ],
            ],

            // Section: Real-Time Magic
            [
                'type' => BlockType::SECTION->value,
                'content' => [
                    ['type' => BlockType::H2->value, 'content' => 'Echtzeit-Magie mit Reverb'],
                    ['type' => BlockType::PARAGRAPH->value, 'content' => "Wir verwenden <code>arthurkushman/php-wss</code> und Laravel Reverb, um WebSocket-Verbindungen zu handhaben. Dies ermöglicht es uns, Events (wie 'Benutzer X tippt gerade') sofort an alle verbundenen Clients zu senden und die Datenbank für flüchtige Zustände zu umgehen."],
                ],
            ],
        ];
    }

    private function getWebsiteArchitectureBlocksIt(): array
    {
        return [
            [
                'type' => BlockType::STYLE->value,
                'scoped' => false,
                'content' => '/* Scoped generic styles (aw- prefix for Article Widget) */ :root { --aw-accent: #ff6b35; --aw-accent-2: #ffb86b; } .aw-root { font-family: Inter, system-ui, -apple-system, Segoe UI, Roboto, "Helvetica Neue", Arial; padding: 0 } .aw-wrapper { max-width: 900px; margin: 0 auto; padding: 18px; border-radius: 8px } .aw-sub { font-size: 13px; margin-bottom: 10px } .aw-badge { background: linear-gradient(90deg, var(--aw-accent), var(--aw-accent-2)); padding: 6px 10px; border-radius: 999px; font-weight: 600; color: #08121a; font-size: 12px } .aw-body h2 { margin-top: 20px; margin-bottom: 8px; color: var(--aw-accent-2) } .aw-body p { line-height: 1.6; } .aw-body ul { padding-left: 20px } .aw-body blockquote { border-left: 3px solid rgba(255, 107, 53, 0.18); padding-left: 12px; font-style: italic } .aw-widgets { display: flex; gap: 16px; margin-top: 18px; flex-wrap: wrap } .aw-card { background: rgba(255, 255, 255, 0.02); padding: 12px; border-radius: 10px; flex: 1; min-width: 220px } .aw-gauge { display: flex; align-items: center; gap: 12px } .aw-gauge svg { width: 130px; height: 72px } .aw-chart { width: 100%; height: 160px; display: block } .aw-tip { background: rgba(255, 255, 255, 0.02); padding: 10px; border-radius: 8px; cursor: pointer; border: 1px solid rgba(255, 255, 255, 0.02) } .aw-tip[aria-expanded="true"] { outline: 2px solid rgba(255, 107, 53, 0.12) } .aw-tip .aw-tip-body { max-height: 0; overflow: hidden; transition: max-height .28s ease } .aw-tip[aria-expanded="true"] .aw-tip-body { max-height: 420px; padding-top: 8px } .aw-footnote { font-size: 12px; margin-top: 12px } @media (max-width:720px) { .aw-widgets { flex-direction: column } } @media print { .aw-tip { display: none } }',
            ],
            ['type' => BlockType::H2->value, 'content' => 'Meta-Livello: Il codice su cui stai cliccando'],
            ['type' => BlockType::PARAGRAPH->value, 'content' => 'Benvenuti nella matrice. Potresti pensare che questa sia solo una pagina web, ma è in realtà una sinfonia attentamente orchestrata di PHP, HTML e un server molto stanco.'],

            // Section: The Stack
            [
                'type' => BlockType::SECTION->value,
                'content' => [
                    ['type' => BlockType::H2->value, 'content' => 'Lo Stack: Una lasagna a 4 strati'],
                    ['type' => BlockType::PARAGRAPH->value, 'content' => 'Ci piacciono i nostri stack come ci piace il caffè: forti, semplici e capaci di tenerci svegli la notte (aspetta, quello è un bug).'],
                    [
                        'type' => BlockType::COLUMNS->value,
                        'columns' => [
                            [
                                'width' => 'col-md-6',
                                'content' => [
                                    [
                                        'type' => BlockType::LIST ->value,
                                        'style' => 'ul',
                                        'items' => [
                                            '<strong>Laravel 10:</strong> L\'astronave madre. Gestisce tutto il routing, le query al database e la sicurezza. Usiamo specificamente <code>laravel/socialite</code> per OAuth e <code>laravel/sanctum</code> per i token API.',
                                            '<strong>Blade:</strong> L\'artista. Trasforma dati noiosi in bellissimo HTML.',
                                            '<strong>Alpine.js:</strong> Il mago. Aggiunge interattività senza bisogno di un bundle da 2MB.',
                                            '<strong>Reverb (WebSockets):</strong> Quel cursore dal vivo che vedi? È <code>laravel/reverb</code> che spinge eventi in tempo reale su una connessione WebSocket.',
                                            '<strong>Browsershot:</strong> Quando generiamo report PDF o screenshot, usiamo <code>spatie/browsershot</code> per controllare un\'istanza di Chrome headless.',
                                        ],
                                    ],
                                ],
                            ],
                            [
                                'width' => 'col-md-6',
                                'content' => [
                                    ['type' => 'design', 'height' => '300px', 'data' => $this->getTechStackCanvas()],
                                ],
                            ],
                        ],
                    ],
                ],
            ],

            // Section: MVC
            [
                'type' => BlockType::SECTION->value,
                'content' => [
                    ['type' => BlockType::H2->value, 'content' => 'MVC: Il cerchio della vita'],
                    ['type' => BlockType::PARAGRAPH->value, 'content' => "Ogni volta che clicchi un link, nasce una 'Richiesta'. Viaggia attraverso i tubi oscuri di internet per incontrare il suo destino."],
                    [
                        'type' => BlockType::COLUMNS->value,
                        'columns' => [
                            [
                                'width' => 'col-md-12',
                                'content' => [
                                    ['type' => 'design', 'height' => '350px', 'data' => $this->getMVCCanvas()],
                                ],
                            ],
                        ],
                    ],
                    ['type' => BlockType::PARAGRAPH->value, 'content' => '1. **Router**: Il vigile urbano. "Vuoi /home? Vai giù per il corridoio 3."'],
                    ['type' => BlockType::PARAGRAPH->value, 'content' => '2. **Controller**: Il manager intermedio. "Ho bisogno di dati! Model, portami gli articoli!"'],
                    ['type' => BlockType::PARAGRAPH->value, 'content' => '3. **Model**: Il bibliotecario. "Ecco i record che hai chiesto."'],
                    ['type' => BlockType::PARAGRAPH->value, 'content' => '4. **View**: Il decoratore. "Farò sembrare favoloso questo JSON."'],
                ],
            ],

            // Section: The Rendering Engine
            [
                'type' => BlockType::SECTION->value,
                'content' => [
                    ['type' => BlockType::H2->value, 'content' => 'Il motore di rendering: Tartarughe fino in fondo'],
                    ['type' => BlockType::PARAGRAPH->value, 'content' => 'Questo articolo non è HTML statico. È un array JSON dinamico memorizzato nel nostro database MySQL. Abbiamo costruito un componente `BlockRenderer` personalizzato che scorre ricorsivamente attraverso questi dati.'],
                    [
                        'type' => BlockType::COLUMNS->value,
                        'columns' => [
                            [
                                'width' => 'col-md-7',
                                'content' => [
                                    ['type' => 'design', 'height' => '400px', 'data' => $this->getBlockRendererCanvas()],
                                ],
                            ],
                            [
                                'width' => 'col-md-5',
                                'content' => [
                                    ['type' => BlockType::PARAGRAPH->value, 'content' => "Perché farlo? Flessibilità. Possiamo iniettare blocchi di Codice, Suggerimenti, Avvisi e persino interi layout (Colonne) all'interno di altri layout senza toccare il codice base."],
                                    ['type' => BlockType::CODE->value, 'content' => "foreach (\$blocks as \$block) {\n  switch (\$block['type']) {\n    case 'header': return <x-header ... />;\n    case 'image': return <x-image ... />;\n  }\n}"],
                                ],
                            ],
                        ],
                    ],
                ],
            ],

            // Section: Real-Time Magic
            [
                'type' => BlockType::SECTION->value,
                'content' => [
                    ['type' => BlockType::H2->value, 'content' => 'Magia in tempo reale con Reverb'],
                    ['type' => BlockType::PARAGRAPH->value, 'content' => "Usamos <code>arthurkushman/php-wss</code> e Laravel Reverb per gestire le connessioni WebSocket. Questo ci permette di trasmettere eventi (come 'Utente X sta scrivendo') a tutti i client connessi istantaneamente, bypassando il database per lo stato effimero."],
                ],
            ],
        ];
    }

    private function getWebsiteArchitectureBlocksEn(): array
    {
        return [
            [
                'type' => BlockType::STYLE->value,
                'scoped' => false,
                'content' => '/* Scoped generic styles (aw- prefix for Article Widget) */ :root { --aw-accent: #ff6b35; --aw-accent-2: #ffb86b; } .aw-root { font-family: Inter, system-ui, -apple-system, Segoe UI, Roboto, "Helvetica Neue", Arial; padding: 0 } .aw-wrapper { max-width: 900px; margin: 0 auto; padding: 18px; border-radius: 8px } .aw-sub { font-size: 13px; margin-bottom: 10px } .aw-badge { background: linear-gradient(90deg, var(--aw-accent), var(--aw-accent-2)); padding: 6px 10px; border-radius: 999px; font-weight: 600; color: #08121a; font-size: 12px } .aw-body h2 { margin-top: 20px; margin-bottom: 8px; color: var(--aw-accent-2) } .aw-body p { line-height: 1.6; } .aw-body ul { padding-left: 20px } .aw-body blockquote { border-left: 3px solid rgba(255, 107, 53, 0.18); padding-left: 12px; font-style: italic } .aw-widgets { display: flex; gap: 16px; margin-top: 18px; flex-wrap: wrap } .aw-card { background: rgba(255, 255, 255, 0.02); padding: 12px; border-radius: 10px; flex: 1; min-width: 220px } .aw-gauge { display: flex; align-items: center; gap: 12px } .aw-gauge svg { width: 130px; height: 72px } .aw-chart { width: 100%; height: 160px; display: block } .aw-tip { background: rgba(255, 255, 255, 0.02); padding: 10px; border-radius: 8px; cursor: pointer; border: 1px solid rgba(255, 255, 255, 0.02) } .aw-tip[aria-expanded="true"] { outline: 2px solid rgba(255, 107, 53, 0.12) } .aw-tip .aw-tip-body { max-height: 0; overflow: hidden; transition: max-height .28s ease } .aw-tip[aria-expanded="true"] .aw-tip-body { max-height: 420px; padding-top: 8px } .aw-footnote { font-size: 12px; margin-top: 12px } @media (max-width:720px) { .aw-widgets { flex-direction: column } } @media print { .aw-tip { display: none } }',
            ],
            ['type' => BlockType::Header->value, 'content' => 'Under the Hood: How This Site Works', 'badge' => 'Meta'],
            ['type' => BlockType::Subheading->value, 'content' => 'A meta-analysis of the stack, security posture, and architectural decisions powering this platform.'],

            ['type' => BlockType::PARAGRAPH->value, 'content' => 'This is Immune 2.0—a self-hosted AI platform designed to build websites, automate content, create videos, and deploy intelligent workflows without writing code (well, mostly). Here\'s what\'s actually going on under the hood.'],

            // Section 1: The Core Stack
            [
                'type' => BlockType::SECTION->value,
                'content' => [
                    ['type' => BlockType::H2->value, 'content' => '1. The Technology Stack'],
                    [
                        'type' => BlockType::COLUMNS->value,
                        'columns' => [
                            [
                                'width' => 'col-md-6',
                                'content' => [
                                    ['type' => BlockType::H3->value, 'content' => 'Backend: Laravel + Python'],
                                    [
                                        'type' => BlockType::LIST ->value,
                                        'items' => [
                                            '<strong>Laravel 11:</strong> The core application server (PHP 8.3)',
                                            '<strong>Blade + HTMX:</strong> Server-rendered templates with reactive islands',
                                            '<strong>MySQL 8.0:</strong> Relational database for structured data',
                                            '<strong>Redis:</strong> Caching layer and session store',
                                            '<strong>Python Worker Layer:</strong> Distributed AI workers (Video, Audio, Scraping)',
                                        ],
                                        'style' => 'ul',
                                    ],
                                ],
                            ],
                            [
                                'width' => 'col-md-6',
                                'content' => [
                                    ['type' => BlockType::H3->value, 'content' => 'Frontend: Progressive Enhancement'],
                                    [
                                        'type' => BlockType::LIST ->value,
                                        'items' => [
                                            '<strong>Vite:</strong> Asset bundler and dev server',
                                            '<strong>Bootstrap 5:</strong> Customized SASS framework',
                                            '<strong>Alpine.js:</strong> Lightweight reactive state (no build step)',
                                            '<strong>Three.js:</strong> WebGL-powered 3D scene engine',
                                        ],
                                        'style' => 'ul',
                                    ],
                                ],
                            ],
                        ],
                    ],
                    ['type' => BlockType::Tip->value, 'title' => 'Why Laravel?', 'content' => 'We picked Laravel because it\'s <em>not trying to be cool</em>. It\'s boring, stable, and has excellent documentation. When AI agents need to debug your codebase at 3AM, boring wins.'],
                ],
            ],

            // Section 2: Architecture Flow
            [
                'type' => BlockType::SECTION->value,
                'content' => [
                    ['type' => BlockType::H2->value, 'content' => '2. The Request Lifecycle'],
                    ['type' => BlockType::PARAGRAPH->value, 'content' => 'When you visit a page, here\'s what happens under the hood:'],
                    [
                        'type' => BlockType::LIST ->value,
                        'style' => 'ol',
                        'items' => [
                            '<strong>HTTPS Termination:</strong> Cloudflare handles SSL and DDoS protection.',
                            '<strong>Routing:</strong> Laravel\'s router maps the URL to a controller method.',
                            '<strong>Middleware Stack:</strong> CSRF verification, authentication, HSTS headers, COOP policy.',
                            '<strong>Controller Logic:</strong> Fetches data from MySQL or Redis cache.',
                            '<strong>Blade Rendering:</strong> Server-side template compilation.',
                            '<strong>Asset Delivery:</strong> Vite-bundled CSS/JS with aggressive minification.',
                        ],
                    ],
                    ['type' => BlockType::CODE->value, 'content' => "// Simplified Route Example\nRoute::get('/articles/{slug}', [ArticleController::class, 'show'])\n    ->middleware(['web', 'visit']);"],
                ],
            ],

            // Section 3: The 3D Scene
            [
                'type' => BlockType::SECTION->value,
                'content' => [
                    ['type' => BlockType::H2->value, 'content' => '3. The 3D Scene (Our Most Over-Engineered Feature)'],
                    ['type' => BlockType::PARAGRAPH->value, 'content' => 'The immersive 3D world at `/scene` is built with Three.js. It features procedural terrain generation, biome-based color palettes, and dynamic lighting. Performance? Well, let\'s just say it\'s... <em>optimistic</em>.'],
                    [
                        'type' => BlockType::COLUMNS->value,
                        'columns' => [
                            [
                                'width' => 'col-md-7',
                                'content' => [
                                    ['type' => BlockType::H3->value, 'content' => 'Technical Implementation'],
                                    ['type' => BlockType::PARAGRAPH->value, 'content' => 'The world is divided into **Chunks** (like Minecraft). Each chunk generates terrain using Simplex Noise, selects biomes based on moisture/temperature maps, and spawns vegetation with configurable density.'],
                                    ['type' => BlockType::CODE->value, 'content' => "// Terrain Generation Snippet\nconst height = \n    noise.simplex2(x * 0.01, z * 0.01) * 50 +\n    noise.simplex2(x * 0.05, z * 0.05) * 10;"],
                                ],
                            ],
                            [
                                'width' => 'col-md-5',
                                'content' => [
                                    ['type' => BlockType::Tip->value, 'title' => 'Known Limitation', 'content' => 'The 3D scene <strong>does not work well on mobile</strong>. It requires a dedicated GPU. We\'re aware. Future versions may include a "Low Quality" mode.'],
                                ],
                            ],
                        ],
                    ],
                ],
            ],

            // Section 4: The Python Worker Layer
            [
                'type' => BlockType::SECTION->value,
                'content' => [
                    ['type' => BlockType::H2->value, 'content' => '4. The Python Worker Layer'],
                    ['type' => BlockType::PARAGRAPH->value, 'content' => 'Video generation, audio synthesis, and web scraping? That\'s all Python. We use a Master/Slave architecture where the Master polls the Laravel DB for new tasks and dispatches them to workers.'],
                    [
                        'type' => BlockType::COLUMNS->value,
                        'columns' => [
                            [
                                'width' => 'col-md-6',
                                'content' => [
                                    ['type' => BlockType::H3->value, 'content' => 'Video Generation Pipeline'],
                                    [
                                        'type' => BlockType::LIST ->value,
                                        'style' => 'ul',
                                        'items' => [
                                            '<strong>Session Replay:</strong> Uses Headless Chrome to replay rrweb events.',
                                            '<strong>Screen Capture:</strong> `ffmpeg` records the browser viewport to MP4.',
                                            '<strong>Storage:</strong> Videos are saved to Laravel\'s `storage/` directory.',
                                        ],
                                    ],
                                    ['type' => BlockType::Tip->value, 'title' => 'Performance Warning', 'content' => 'Video generation is <strong>slow</strong> (1-5 minutes per minute of video). Queue responsibly.'],
                                ],
                            ],
                            [
                                'width' => 'col-md-6',
                                'content' => [
                                    ['type' => BlockType::H3->value, 'content' => 'Worker Isolation'],
                                    ['type' => BlockType::PARAGRAPH->value, 'content' => 'Python workers run in isolated processes. This prevents a single rogue task from crashing the entire system.'],
                                    ['type' => BlockType::CODE->value, 'content' => "# Master Polling Loop\nwhile True:\n    task = fetch_next_task()\n    if task:\n        worker.dispatch(task)\n    time.sleep(5)"],
                                ],
                            ],
                        ],
                    ],
                ],
            ],

            // Section 5: Security Posture
            [
                'type' => BlockType::SECTION->value,
                'content' => [
                    ['type' => BlockType::H2->value, 'content' => '5. Security \u0026 Compliance'],
                    ['type' => BlockType::PARAGRAPH->value, 'content' => 'We take security seriously (because we have to). Here\'s what we do:'],
                    [
                        'type' => BlockType::COLUMNS->value,
                        'columns' => [
                            [
                                'width' => 'col-md-6',
                                'content' => [
                                    ['type' => BlockType::H3->value, 'content' => 'Network Security'],
                                    [
                                        'type' => BlockType::LIST ->value,
                                        'style' => 'ul',
                                        'items' => [
                                            '<strong>HSTS:</strong> Force HTTPS on all connections.',
                                            '<strong>COOP:</strong> Cross-Origin Opener Policy to isolate browsing context.',
                                            '<strong>CSRF Protection:</strong> Token-based verification on all state-changing requests.',
                                            '<strong>Rate Limiting:</strong> Throttle API endpoints to prevent abuse.',
                                        ],
                                    ],
                                ],
                            ],
                            [
                                'width' => 'col-md-6',
                                'content' => [
                                    ['type' => BlockType::H3->value, 'content' => 'Authentication Strategy'],
                                    ['type' => BlockType::PARAGRAPH->value, 'content' => 'We use <strong>session-only authentication</strong> (no JWTs in LocalStorage). This prevents XSS token theft. Cookies are httpOnly and secure.'],
                                    ['type' => BlockType::Blockquote->value, 'content' => '"JWTs in LocalStorage are a security anti-pattern. Don\'t do it."', 'citation' => 'OWASP'],
                                ],
                            ],
                        ],
                    ],
                ],
            ],

            // Section 6: Shopify Integration
            [
                'type' => BlockType::SECTION->value,
                'content' => [
                    ['type' => BlockType::H2->value, 'content' => '6. The Shopify Extension'],
                    ['type' => BlockType::PARAGRAPH->value, 'content' => 'The Session Recorder is a <strong>Shopify Theme App Extension</strong>. It injects a lightweight JavaScript recorder into merchant stores—but only after obtaining explicit analytics consent via the Shopify Customer Privacy API.'],
                    ['type' => BlockType::CODE->value, 'content' => "// Consent-Gated Loading\nif (Shopify.customerPrivacy.getTrackingConsent().analytics) {\n    loadRecorderScript();\n}"],
                    ['type' => BlockType::Tip->value, 'title' => 'GDPR Compliance', 'content' => 'The recorder <strong>never</strong> loads until consent is granted. No cookies, no storage, no tracking before consent. This passes Shopify App Store review.'],
                ],
            ],

            // Section 7: What Doesn't Work
            [
                'type' => BlockType::SECTION->value,
                'content' => [
                    ['type' => BlockType::H2->value, 'content' => '7. Known Limitations (We\'re Honest)'],
                    [
                        'type' => BlockType::LIST ->value,
                        'style' => 'ul',
                        'items' => [
                            '<strong>Video Generation:</strong> Slow and resource-intensive. No priority queue.',
                            '<strong>3D Scene:</strong> Mobile performance is terrible. GPU required.',
                            '<strong>Session Recorder:</strong> Cannot capture WebGL/Canvas content or cross-origin iframes.',
                            '<strong>API Tokens:</strong> No UI for generating personal access tokens (yet).',
                            '<strong>Real-time Collaboration:</strong> Video Editor is WebSocket-enabled but uses last-write-wins (no CRDT).',
                        ],
                    ],
                ],
            ],

            // Section 8: Developer Philosophy
            [
                'type' => BlockType::SECTION->value,
                'content' => [
                    ['type' => BlockType::H2->value, 'content' => '8. Our Philosophy'],
                    ['type' => BlockType::PARAGRAPH->value, 'content' => 'We prioritize <strong>composition over inheritance</strong>, boring tech over shiny new frameworks, and documentation over magic. If AI agents can\'t understand your code, neither can humans.'],
                    [
                        'type' => BlockType::TABLE->value,
                        'headers' => ['Principle', 'Why it Matters'],
                        'rows' => [
                            ['Server-side Rendering', 'JS frameworks break. HTML doesn\'t.'],
                            ['Progressive Enhancement', 'Core functionality works without JS.'],
                            ['Block-based Content', 'Structured data > HTML blobs.'],
                            ['Strict Typing', 'PHP 8.3 strict types prevent runtime surprises.'],
                        ],
                    ],
                ],
            ],

            ['type' => BlockType::PARAGRAPH->value, 'content' => 'That\'s the tour. The code is on GitHub (if you\'re brave enough to read it). The rest is in the documentation at `/docs.html`.'],
            ['type' => BlockType::Footnote->value, 'content' => 'Last updated: February 2026. Stack versions and architecture may evolve.'],
        ];
    }
}
