<?php

namespace App\Enums;

/**
 * BlockCategory Enum
 *
 * Categories for grouping block types in the builder sidebar.
 */
enum BlockCategory: string
{
    case LAYOUT = 'layout';
    case CONTENT = 'content';
    case MEDIA = 'media';
    case INTERACTIVE = 'interactive';
    case MARKETING = 'marketing';
    case ECOMMERCE = 'ecommerce';
    case NAVIGATION = 'navigation';
    case SOCIAL = 'social';

    /**
     * Get human-readable label
     */
    public function label(): string
    {
        return match ($this) {
            self::LAYOUT => 'Layout',
            self::CONTENT => 'Content',
            self::MEDIA => 'Media',
            self::INTERACTIVE => 'Interactive',
            self::MARKETING => 'Marketing',
            self::ECOMMERCE => 'E-Commerce',
            self::NAVIGATION => 'Navigation',
            self::SOCIAL => 'Social',
        };
    }

    /**
     * Get icon class for this category
     */
    public function icon(): string
    {
        return match ($this) {
            self::LAYOUT => 'bi-grid-1x2',
            self::CONTENT => 'bi-file-text',
            self::MEDIA => 'bi-image',
            self::INTERACTIVE => 'bi-hand-index',
            self::MARKETING => 'bi-megaphone',
            self::ECOMMERCE => 'bi-shop',
            self::NAVIGATION => 'bi-signpost-2',
            self::SOCIAL => 'bi-people',
        };
    }

    /**
     * Get description for this category
     */
    public function description(): string
    {
        return match ($this) {
            self::LAYOUT => 'Structural elements like grids, containers, and sections',
            self::CONTENT => 'Text, headings, buttons, and other content blocks',
            self::MEDIA => 'Images, videos, audio, and galleries',
            self::INTERACTIVE => 'Forms, tables, tabs, and interactive elements',
            self::MARKETING => 'Hero sections, CTAs, testimonials, and pricing',
            self::ECOMMERCE => 'Product lists, cart, and checkout components',
            self::NAVIGATION => 'Navbars, footers, menus, and breadcrumbs',
            self::SOCIAL => 'Social links, sharing buttons, maps, and embeds',
        };
    }

    /**
     * Get the display order for sorting categories
     */
    public function order(): int
    {
        return match ($this) {
            self::LAYOUT => 1,
            self::CONTENT => 2,
            self::MEDIA => 3,
            self::INTERACTIVE => 4,
            self::MARKETING => 5,
            self::ECOMMERCE => 6,
            self::NAVIGATION => 7,
            self::SOCIAL => 8,
        };
    }

    /**
     * Get all categories sorted by order
     */
    public static function sorted(): array
    {
        $cases = self::cases();
        usort($cases, fn ($a, $b) => $a->order() <=> $b->order());

        return $cases;
    }

    /**
     * Get all categories as options for select
     */
    public static function asOptions(): array
    {
        return array_map(
            fn ($case) => ['value' => $case->value, 'label' => $case->label()],
            self::sorted()
        );
    }
}
