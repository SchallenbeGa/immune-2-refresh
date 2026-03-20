<?php

namespace App\Services;

use App\Enums\BlockType;
use DOMDocument;
use DOMXPath;

class BlockParser
{
    /**
     * Parse HTML content into structured Blocks.
     */
    public function parse(string $html): array
    {
        if (empty(trim($html))) {
            return [];
        }

        $dom = new DOMDocument;
        // Suppress warnings for invalid HTML
        libxml_use_internal_errors(true);
        // Load HTML with utf-8 hack
        $dom->loadHTML('<?xml encoding="utf-8" ?>'.$html, LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
        libxml_clear_errors();

        $xpath = new DOMXPath($dom);
        $blocks = [];

        // Iterate over top-level nodes (body's children)
        // Since we used NOIMPLIED, we iterate over direct children of what would be body (or the root fragments)
        // Actually loadHTML with flag usually wraps in p if untagged, or places in body.
        // Let's use body if exists, else loop nodes.

        // Log HTML input for debugging style block issue
        \Illuminate\Support\Facades\Log::info('BlockParser Input HTML:', ['html_snippet' => substr($html, 0, 500)]);

        $nodes = $dom->getElementsByTagName('body')->item(0)?->childNodes ?? $dom->childNodes;

        foreach ($nodes as $node) {
            // Log node type and name
            \Illuminate\Support\Facades\Log::info('BlockParser Node:', [
                'type' => $node->nodeType,
                'name' => $node->nodeName,
                'content_snippet' => substr($node->textContent, 0, 100),
            ]);

            $block = $this->nodeToBlock($node);
            if ($block) {
                $blocks[] = $block;
            }
        }

        return $blocks;
    }

    private function nodeToBlock($node): ?array
    {
        if ($node->nodeType !== XML_ELEMENT_NODE) {
            // Handle text nodes if they aren't empty whitespace
            if ($node->nodeType === XML_TEXT_NODE && trim($node->textContent) !== '') {
                return [
                    'type' => 'paragraph',
                    'content' => trim($node->textContent),
                ];
            }

            return null;
        }

        $tagName = strtolower($node->tagName);

        // Check for specific CMS component attribute
        if ($node->hasAttribute('data-cms-component')) {
            $type = $node->getAttribute('data-cms-component');
            $props = [];
            if ($node->hasAttribute('data-cms-props')) {
                $props = json_decode($node->getAttribute('data-cms-props'), true) ?? [];
            }

            // Special handling or generic preservation
            // If it's a design block, we definitely want to keep it as design
            // Merge props with type
            return array_merge(['type' => $type], $props);
        }

        switch ($tagName) {
            case 'h1':
                return [
                    'type' => 'h1', // or BlockType::Header->value depending on your schema. Using string 'h1' as seen in JS.
                    'content' => $this->getInnerHtml($node),
                    'align' => $this->getAlignClass($node),
                ];
            case 'h2':
                return [
                    'type' => 'h2',
                    'content' => $this->getInnerHtml($node),
                    'align' => $this->getAlignClass($node),
                ];
            case 'h3':
                return [
                    'type' => 'h3',
                    'content' => $this->getInnerHtml($node),
                    'align' => $this->getAlignClass($node),
                ];
            case 'p':
                return [
                    'type' => 'paragraph',
                    'content' => $this->getInnerHtml($node),
                ];
            case 'img':
                return [
                    'type' => 'image',
                    'src' => $node->getAttribute('src'),
                    'alt' => $node->getAttribute('alt'),
                    'caption' => $node->getAttribute('title') ?? '',
                    'width' => $this->getWidthClass($node),
                ];
            case 'figure':
                // Handle CKEditor image figure
                $img = $node->getElementsByTagName('img')->item(0);
                if ($img) {
                    $caption = $node->getElementsByTagName('figcaption')->item(0)?->textContent ?? '';

                    return [
                        'type' => 'image',
                        'src' => $img->getAttribute('src'),
                        'alt' => $img->getAttribute('alt'),
                        'caption' => $caption,
                        'width' => $this->getWidthClass($img),
                    ];
                }
                // Handle Tables inside figure (CKEditor behavior)
                $table = $node->getElementsByTagName('table')->item(0);
                if ($table) {
                    return $this->parseTable($table);
                }

                return null;
            case 'ul':
            case 'ol':
                return $this->parseList($node);
            case 'div':
            case 'section':
                // Attempt to parse known wrappers (like .row) to layout blocks?
                // This is hard to do perfectly losslessly.
                // For "Solid" minimal, maybe treat as raw HTML if not specialized?
                // Or try to extract text.
                // Fallback: Paragraph with HTML content (dirty but preserves data)
                return [
                    'type' => 'paragraph',
                    'content' => $this->getOuterHtml($node),
                ];
            case 'blockquote':
                return [
                    'type' => 'blockquote',
                    'content' => $this->getInnerHtml($node),
                    'cite' => $node->getAttribute('cite') ?? '',
                ];
            case 'style':
                return [
                    'type' => 'cms-style',
                    'content' => $this->getInnerHtml($node),
                ];
            case 'pre':
                return [
                    'type' => 'code',
                    'content' => $node->textContent,
                ];
            default:
                // Fallback
                return [
                    'type' => 'paragraph',
                    'content' => $this->getOuterHtml($node),
                ];
        }
    }

    private function getInnerHtml($node): string
    {
        $innerHTML = '';
        foreach ($node->childNodes as $child) {
            $innerHTML .= $node->ownerDocument->saveHTML($child);
        }

        return trim($innerHTML);
    }

    private function getOuterHtml($node): string
    {
        return trim($node->ownerDocument->saveHTML($node));
    }

    private function getAlignClass($node): string
    {
        $class = $node->getAttribute('class');
        if (strpos($class, 'text-center') !== false) {
            return 'text-center';
        }
        if (strpos($class, 'text-right') !== false) {
            return 'text-right';
        }

        return 'text-left';
    }

    private function getWidthClass($node): string
    {
        $class = $node->getAttribute('class');
        if (strpos($class, 'w-100') !== false) {
            return 'w-100';
        }
        if (strpos($class, 'w-75') !== false) {
            return 'w-75';
        }
        if (strpos($class, 'w-50') !== false) {
            return 'w-50';
        }

        return 'w-auto';
    }

    private function parseList($node): array
    {
        $items = [];
        foreach ($node->getElementsByTagName('li') as $li) {
            $items[] = $this->getInnerHtml($li);
        }

        return [
            'type' => 'list',
            'style' => $node->tagName, // ul or ol
            'items' => $items,
        ];
    }

    private function parseTable($node): array
    {
        // Simple table parser
        // Assumes basic structure
        $headers = [];
        $rows = [];

        // Headers
        $thead = $node->getElementsByTagName('thead')->item(0);
        if ($thead) {
            foreach ($thead->getElementsByTagName('th') as $th) {
                $headers[] = $th->textContent;
            }
        }

        // Body
        $tbody = $node->getElementsByTagName('tbody')->item(0);
        if ($tbody) {
            foreach ($tbody->getElementsByTagName('tr') as $tr) {
                $row = [];
                foreach ($tr->getElementsByTagName('td') as $td) {
                    $row[] = $td->textContent;
                }
                if (! empty($row)) {
                    $rows[] = $row;
                }
            }
        } else {
            // Try direct tr if no tbody
            foreach ($node->getElementsByTagName('tr') as $tr) {
                // Check if it has th
                $hasTh = $tr->getElementsByTagName('th')->length > 0;
                if ($hasTh && empty($headers)) {
                    foreach ($tr->getElementsByTagName('th') as $th) {
                        $headers[] = $th->textContent;
                    }
                } else {
                    $row = [];
                    foreach ($tr->getElementsByTagName('td') as $td) {
                        $row[] = $td->textContent;
                    }
                    if (! empty($row)) {
                        $rows[] = $row;
                    }
                }
            }
        }

        return [
            'type' => 'table',
            'headers' => $headers,
            'rows' => $rows,
        ];
    }
}
