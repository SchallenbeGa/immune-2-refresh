<?php

namespace App\Services\Canvas;

class CanvasBuilder
{
    protected array $nodes = [];

    protected array $edges = []; // Future proofing, though specific EdgeNode might serve better

    public static function create(): self
    {
        return new self;
    }

    public function addRect(int $x, int $y, int $w = 100, int $h = 100, array $style = []): self
    {
        $this->nodes[] = [
            'type' => 'rect',
            'id' => uniqid('node_'),
            'x' => $x,
            'y' => $y,
            'w' => $w,
            'h' => $h,
            'fill' => $style['fill'] ?? '#e2e8f0',
            'stroke' => $style['stroke'] ?? '#64748b',
        ];

        return $this;
    }

    public function addText(int $x, int $y, string $text, array $style = []): self
    {
        $this->nodes[] = [
            'type' => 'text',
            'id' => uniqid('node_'),
            'x' => $x,
            'y' => $y,
            'text' => $text,
            'fontSize' => $style['fontSize'] ?? 16,
            'fill' => $style['fill'] ?? '#1e293b',
        ];

        return $this;
    }

    // Helper to generate typical Agentic Loop diagrams easily
    public function addBoxWithText(int $x, int $y, string $text, int $w = 150, int $h = 80, array $style = []): self
    {
        // Group logic or just overlapping nodes?
        // For simplicity, let's just make a rect and overlay text.
        // In a real scene graph, we'd have children.
        // Our simple engine might just draw them in order.

        $this->addRect($x, $y, $w, $h, $style);

        // Center text roughly
        $this->addText($x + 10, $y + ($h / 2), $text, ['fontSize' => 14]);

        return $this;
    }

    public function addCircle(int $x, int $y, int $r, array $style = []): self
    {
        $this->nodes[] = [
            'type' => 'circle',
            'id' => uniqid('node_'),
            'x' => $x,
            'y' => $y,
            'radius' => $r,
            'fill' => $style['fill'] ?? '#e2e8f0',
            'stroke' => $style['stroke'] ?? '#64748b',
        ];

        return $this;
    }

    public function addLine(int $x1, int $y1, int $x2, int $y2, array $style = []): self
    {
        $this->nodes[] = [
            'type' => 'line', // Or 'edge' if using a graph structure
            'id' => uniqid('edge_'),
            'x' => $x1,
            'y' => $y1,
            'x2' => $x2,
            'y2' => $y2,
            'stroke' => $style['stroke'] ?? '#64748b',
            'strokeWidth' => $style['strokeWidth'] ?? 2,
        ];

        return $this;
    }

    public function addImage(int $x, int $y, string $url, int $w = 100, int $h = 100): self
    {
        $this->nodes[] = [
            'type' => 'image',
            'id' => uniqid('node_'),
            'x' => $x,
            'y' => $y,
            'w' => $w,
            'h' => $h,
            'src' => $url,
        ];

        return $this;
    }

    public function toJson(): string
    {
        return json_encode([
            'nodes' => $this->nodes,
            'edges' => $this->edges,
            'viewport' => ['x' => 0, 'y' => 0, 'zoom' => 1],
        ]);
    }

    public function toArray(): array
    {
        return [
            'nodes' => $this->nodes,
            'edges' => $this->edges,
            'viewport' => ['x' => 0, 'y' => 0, 'zoom' => 1],
        ];
    }
}
