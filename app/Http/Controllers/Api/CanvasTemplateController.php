<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\Canvas\CanvasBuilder;
use Illuminate\Http\JsonResponse;

class CanvasTemplateController extends Controller
{
    public function index(): JsonResponse
    {
        $templates = [
            [
                'id' => 'agentic-loop',
                'name' => 'Agentic Loop',
                'description' => 'Autonomous agent feedback loop with memory and tools.',
                'data' => $this->getAgenticLoopCanvas(),
            ],
            [
                'id' => 'timeline',
                'name' => 'Timeline',
                'description' => 'Simple timeline with labeled points.',
                'data' => $this->getTimelineCanvas(),
            ],
            [
                'id' => 'attention',
                'name' => 'Attention Mechanism',
                'description' => 'Transformer attention mechanism flow.',
                'data' => $this->getAttentionMechanismCanvas(),
            ],
            [
                'id' => 'rag',
                'name' => 'RAG Architecture',
                'description' => 'Retrieval Augmented Generation pipeline.',
                'data' => $this->getRAGFlowCanvas(),
            ],
            [
                'id' => 'vit',
                'name' => 'Vision Transformer',
                'description' => 'Image to patch embedding pipeline.',
                'data' => $this->getVisionTransformerCanvas(),
            ],
        ];

        return response()->json($templates);
    }

    private function getAgenticLoopCanvas(): array
    {
        return CanvasBuilder::create()
            ->addBoxWithText(200, 250, 'LLM Core', 200, 100, ['fill' => '#eff6ff', 'stroke' => '#3b82f6'])
            ->addBoxWithText(225, 80, 'Planner', 150, 80)
            ->addBoxWithText(450, 250, 'Tools / API', 120, 100)
            ->addBoxWithText(225, 440, 'Critic / Verify', 150, 80)
            ->addBoxWithText(30, 250, 'Memory', 120, 100)
            ->addLine(300, 250, 300, 160, ['stroke' => '#94a3b8'])
            ->addLine(400, 300, 450, 300, ['stroke' => '#94a3b8'])
            ->addLine(300, 350, 300, 440, ['stroke' => '#94a3b8'])
            ->addLine(200, 300, 150, 300, ['stroke' => '#94a3b8'])
            ->toArray();
    }

    private function getTimelineCanvas(): array
    {
        return CanvasBuilder::create()
            ->addText(250, 30, 'Timeline', ['fontSize' => 20, 'fill' => '#475569'])
            ->addLine(50, 300, 450, 300, ['stroke' => '#e2e8f0'])
            ->addCircle(60, 280, 6, ['fill' => '#3b82f6'])
            ->addText(60, 320, 'Step 1', ['fontSize' => 12])
            ->addCircle(180, 250, 6, ['fill' => '#3b82f6'])
            ->addText(180, 320, 'Step 2', ['fontSize' => 12])
            ->addCircle(300, 150, 6, ['fill' => '#3b82f6'])
            ->addText(300, 320, 'Step 3', ['fontSize' => 12])
            ->toArray();
    }

    private function getAttentionMechanismCanvas(): array
    {
        return CanvasBuilder::create()
            ->addText(100, 40, 'Query')
            ->addText(300, 40, 'Key')
            ->addText(500, 40, 'Value')
            ->addBoxWithText(150, 80, 'MatMul', 100, 60)
            ->addBoxWithText(150, 180, 'Softmax', 100, 60, ['fill' => '#ffe4e6', 'stroke' => '#e11d48'])
            ->addBoxWithText(350, 280, 'MatMul', 100, 60)
            ->addBoxWithText(350, 360, 'Output', 140, 40, ['fill' => '#eff6ff', 'stroke' => '#3b82f6'])
            ->toArray();
    }

    private function getRAGFlowCanvas(): array
    {
        return CanvasBuilder::create()
            ->addText(50, 150, 'Query')
            ->addBoxWithText(110, 130, 'Encoder', 80, 40)
            ->addBoxWithText(250, 110, 'Vector DB', 100, 80, ['fill' => '#fff7ed', 'stroke' => '#f97316'])
            ->addBoxWithText(420, 240, 'LLM', 80, 50, ['fill' => '#eff6ff'])
            ->toArray();
    }

    private function getVisionTransformerCanvas(): array
    {
        return CanvasBuilder::create()
            ->addRect(50, 50, 100, 100, ['fill' => '#f87171'])
            ->addText(75, 100, 'Image')
            ->addBoxWithText(200, 50, 'Patches', 80, 100)
            ->addBoxWithText(480, 50, 'Transformer', 100, 100, ['fill' => '#eff6ff'])
            ->toArray();
    }
}
