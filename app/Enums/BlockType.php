<?php

namespace App\Enums;

/**
 * BlockType Enum
 *
 * Comprehensive enum for all website builder block types.
 * Provides type safety, validation, default settings, and categorization.
 */
enum BlockType: string
{
    // =====================
    // LAYOUT BLOCKS
    // =====================
    case CONTAINER = 'container';
    case GRID_2 = 'grid-2';
    case GRID_3 = 'grid-3';
    case GRID_4 = 'grid-4';
    case COLUMNS = 'columns';
    case SECTION = 'section';
    case CARD = 'card';
    case DIVIDER = 'divider';
    case SPACER = 'spacer';

    // =====================
    // CONTENT BLOCKS
    // =====================
    case HEADING = 'heading';
    case Header = 'header';
    case Subheading = 'subheading';
    case H1 = 'h1';
    case H2 = 'h2';
    case H3 = 'h3';
    case H4 = 'h4';
    case H5 = 'h5';
    case H6 = 'h6';
    case TEXT = 'text';
    case PARAGRAPH = 'paragraph';
    case Paragraph = 'para';
    case BUTTON = 'button';
    case LINK = 'link';
    case LIST = 'list';
    case QUOTE = 'quote';
    case Blockquote = 'blockquote';
    case CODE = 'code';
    case Code = 'codeblock';
    case CUSTOM_CODE = 'custom-code';
    case Tip = 'tip';
    case Footnote = 'footnote';
    case Widgets = 'widgets';
    case STYLE = 'style';

    // =====================
    // MEDIA BLOCKS
    // =====================
    case IMAGE = 'image';
    case VIDEO = 'video';
    case AUDIO = 'audio';
    case SLIDER = 'slider';
    case GALLERY = 'gallery';
    case ICON = 'icon';
    case DESIGN = 'design';

    // =====================
    // INTERACTIVE BLOCKS
    // =====================
    case FORM = 'form';
    case MODAL = 'modal';
    case TABS = 'tabs';
    case ACCORDION = 'accordion';
    case CHAT_BUBBLE = 'chat-bubble';
    case TABLE = 'table';
    case CHART = 'chart';

    // =====================
    // MARKETING BLOCKS
    // =====================
    case HERO = 'hero';
    case CTA = 'cta';
    case PRICING_TABLE = 'pricing-table';
    case TESTIMONIALS = 'testimonials';
    case FAQ = 'faq';
    case COUNTDOWN = 'countdown';
    case PROGRESS_BAR = 'progress-bar';

    // =====================
    // E-COMMERCE BLOCKS
    // =====================
    case PRODUCT_LIST = 'product-list';
    case PRODUCT_CARD = 'product-card';
    case CART = 'cart';
    case CHECKOUT = 'checkout';

    // =====================
    // NAVIGATION BLOCKS
    // =====================
    case NAVBAR = 'navbar';
    case FOOTER = 'footer';
    case BREADCRUMB = 'breadcrumb';
    case MENU = 'menu';

    // =====================
    // SOCIAL BLOCKS
    // =====================
    case SOCIAL_LINKS = 'social-links';
    case SHARE_BUTTONS = 'share-buttons';
    case EMBED = 'embed';
    case MAP = 'map';

    /**
     * Get all block type values as array
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }

    /**
     * Check if a string is a valid block type
     */
    public static function isValid(string $type): bool
    {
        return in_array($type, self::values());
    }

    /**
     * Try to create from string, returns null if invalid
     */
    public static function tryFromString(string $type): ?self
    {
        return self::tryFrom($type);
    }

    /**
     * Get the category for this block type
     */
    public function category(): BlockCategory
    {
        return match ($this) {
            // Layout
            self::CONTAINER, self::GRID_2, self::GRID_3, self::GRID_4,
            self::COLUMNS, self::SECTION, self::CARD, self::DIVIDER,
            self::SPACER => BlockCategory::LAYOUT,

            // Content
            self::HEADING, self::Header, self::Subheading, self::H1, self::H2, self::H3, self::H4, self::H5, self::H6,
            self::TEXT, self::PARAGRAPH, self::Paragraph, self::BUTTON,
            self::LINK, self::LIST , self::QUOTE, self::Blockquote, self::CODE, self::Code,
            self::CUSTOM_CODE, self::Tip, self::Footnote, self::Widgets, self::STYLE => BlockCategory::CONTENT,

            // Media
            self::IMAGE, self::VIDEO, self::AUDIO, self::SLIDER,
            self::GALLERY, self::ICON, self::DESIGN => BlockCategory::MEDIA,

            // Interactive
            self::FORM, self::MODAL, self::TABS, self::ACCORDION,
            self::TABLE, self::CHART, self::CHAT_BUBBLE => BlockCategory::INTERACTIVE,

            // Marketing
            self::HERO, self::CTA, self::PRICING_TABLE, self::TESTIMONIALS,
            self::FAQ, self::COUNTDOWN, self::PROGRESS_BAR => BlockCategory::MARKETING,

            // E-commerce
            self::PRODUCT_LIST, self::PRODUCT_CARD, self::CART,
            self::CHECKOUT => BlockCategory::ECOMMERCE,

            // Navigation
            self::NAVBAR, self::FOOTER, self::BREADCRUMB,
            self::MENU => BlockCategory::NAVIGATION,

            // Social
            self::SOCIAL_LINKS, self::SHARE_BUTTONS, self::EMBED,
            self::MAP => BlockCategory::SOCIAL,
        };
    }

    /**
     * Check if this block type can contain children
     */
    public function isContainer(): bool
    {
        return match ($this) {
            self::CONTAINER, self::GRID_2, self::GRID_3, self::GRID_4,
            self::COLUMNS, self::SECTION, self::CARD, self::MODAL,
            self::TABS, self::ACCORDION => true,
            default => false,
        };
    }

    /**
     * Check if this block type is a leaf node (cannot have children)
     */
    public function isLeaf(): bool
    {
        return ! $this->isContainer();
    }

    /**
     * Get human-readable label
     */
    public function label(): string
    {
        return match ($this) {
            self::CONTAINER => 'Container',
            self::GRID_2 => '2 Column Grid',
            self::GRID_3 => '3 Column Grid',
            self::GRID_4 => '4 Column Grid',
            self::COLUMNS => 'Columns',
            self::SECTION => 'Section',
            self::CARD => 'Card',
            self::DIVIDER => 'Divider',
            self::SPACER => 'Spacer',
            self::HEADING => 'Heading',
            self::Header => 'Header',
            self::Subheading => 'Subheading',
            self::H1 => 'Heading 1',
            self::H2 => 'Heading 2',
            self::H3 => 'Heading 3',
            self::H4 => 'Heading 4',
            self::H5 => 'Heading 5',
            self::H6 => 'Heading 6',
            self::TEXT => 'Text',
            self::PARAGRAPH => 'Paragraph',
            self::Paragraph => 'Paragraph',
            self::BUTTON => 'Button',
            self::LINK => 'Link',
            self::LIST => 'List',
            self::QUOTE => 'Quote',
            self::Blockquote => 'Blockquote',
            self::CODE => 'Code',
            self::Code => 'Code Block',
            self::CUSTOM_CODE => 'Custom Code',
            self::Tip => 'Tip',
            self::Footnote => 'Footnote',
            self::Widgets => 'Widgets',
            self::STYLE => 'Style Block',
            self::IMAGE => 'Image',
            self::VIDEO => 'Video',
            self::AUDIO => 'Audio',
            self::SLIDER => 'Slider',
            self::GALLERY => 'Gallery',
            self::ICON => 'Icon',
            self::DESIGN => 'Design Canvas',
            self::FORM => 'Form',
            self::MODAL => 'Modal',
            self::TABS => 'Tabs',
            self::ACCORDION => 'Accordion',
            self::TABLE => 'Table',
            self::CHART => 'Chart',
            self::CHAT_BUBBLE => 'Chat Bubble',
            self::HERO => 'Hero Section',
            self::CTA => 'Call to Action',
            self::PRICING_TABLE => 'Pricing Table',
            self::TESTIMONIALS => 'Testimonials',
            self::FAQ => 'FAQ',
            self::COUNTDOWN => 'Countdown',
            self::PROGRESS_BAR => 'Progress Bar',
            self::PRODUCT_LIST => 'Product List',
            self::PRODUCT_CARD => 'Product Card',
            self::CART => 'Shopping Cart',
            self::CHECKOUT => 'Checkout',
            self::NAVBAR => 'Navigation Bar',
            self::FOOTER => 'Footer',
            self::BREADCRUMB => 'Breadcrumb',
            self::MENU => 'Menu',
            self::SOCIAL_LINKS => 'Social Links',
            self::SHARE_BUTTONS => 'Share Buttons',
            self::EMBED => 'Embed',
            self::MAP => 'Map',
        };
    }

    /**
     * Get icon class for this block type
     */
    public function icon(): string
    {
        return match ($this) {
            self::CONTAINER => 'bi-box',
            self::GRID_2, self::GRID_3, self::GRID_4 => 'bi-grid',
            self::COLUMNS => 'bi-layout-three-columns',
            self::SECTION => 'bi-window',
            self::CARD => 'bi-card-text',
            self::DIVIDER => 'bi-dash-lg',
            self::SPACER => 'bi-arrows-expand',
            self::HEADING => 'bi-type-h1',
            self::Header => 'bi-type-h1',
            self::Subheading => 'bi-type-h2',
            self::H1 => 'bi-type-h1',
            self::H2 => 'bi-type-h2',
            self::H3 => 'bi-type-h3',
            self::H4 => 'bi-type-h4',
            self::H5 => 'bi-type-h5',
            self::H6 => 'bi-type-h6',
            self::TEXT, self::PARAGRAPH, self::Paragraph => 'bi-text-paragraph',
            self::BUTTON => 'bi-cursor',
            self::LINK => 'bi-link-45deg',
            self::LIST => 'bi-list-ul',
            self::QUOTE, self::Blockquote => 'bi-quote',
            self::CODE, self::Code, self::CUSTOM_CODE => 'bi-code-slash',
            self::Tip => 'bi-lightbulb',
            self::Footnote => 'bi-file-text',
            self::Widgets => 'bi-graph-up',
            self::STYLE => 'bi-palette',
            self::IMAGE => 'bi-image',
            self::VIDEO => 'bi-play-circle',
            self::AUDIO => 'bi-music-note-beamed',
            self::SLIDER, self::GALLERY => 'bi-images',
            self::ICON => 'bi-emoji-smile',
            self::DESIGN => 'bi-brush',
            self::FORM => 'bi-input-cursor-text',
            self::MODAL => 'bi-window-stack',
            self::TABS => 'bi-folder',
            self::ACCORDION => 'bi-chevron-bar-expand',
            self::TABLE => 'bi-table',
            self::CHART => 'bi-bar-chart',
            self::CHAT_BUBBLE => 'bi-chat-dots',
            self::HERO => 'bi-stars',
            self::CTA => 'bi-megaphone',
            self::PRICING_TABLE => 'bi-currency-dollar',
            self::TESTIMONIALS => 'bi-chat-quote',
            self::FAQ => 'bi-question-circle',
            self::COUNTDOWN => 'bi-clock',
            self::PROGRESS_BAR => 'bi-battery-charging',
            self::PRODUCT_LIST => 'bi-shop',
            self::PRODUCT_CARD => 'bi-bag',
            self::CART => 'bi-cart',
            self::CHECKOUT => 'bi-credit-card',
            self::NAVBAR => 'bi-menu-button-wide',
            self::FOOTER => 'bi-grip-horizontal',
            self::BREADCRUMB => 'bi-arrow-right-short',
            self::MENU => 'bi-list',
            self::SOCIAL_LINKS => 'bi-people',
            self::SHARE_BUTTONS => 'bi-share',
            self::EMBED => 'bi-code',
            self::MAP => 'bi-geo-alt',
        };
    }

    /**
     * Get default settings for this block type
     */
    public function defaultSettings(): array
    {
        $baseDefaults = [
            'padding' => '2rem',
            'background' => 'transparent',
            'text_color' => 'inherit',
            'data_source' => null,
            'data_model' => null,
            'data_field' => null,
            'show_when' => null,
            'hide_when' => null,
        ];

        $typeSpecific = match ($this) {
            // Layout
            self::CONTAINER => [
                'background' => '#ffffff',
                'width' => 'container',
            ],
            self::GRID_2 => ['gap' => '1rem', 'columns' => '1fr 1fr'],
            self::GRID_3 => ['gap' => '1rem', 'columns' => '1fr 1fr 1fr'],
            self::GRID_4 => ['gap' => '1rem', 'columns' => '1fr 1fr 1fr 1fr'],
            self::CARD => [
                'background' => '#ffffff',
                'shadow' => 'shadow-sm',
                'border_radius' => '0.5rem',
                'padding' => '1.5rem',
            ],
            self::DIVIDER => ['style' => 'solid', 'color' => '#e5e5e5', 'thickness' => '1px'],
            self::SPACER => ['height' => '2rem'],

            // Content
            self::HEADING => ['text' => 'New Heading', 'tag' => 'h2'],
            self::Header => ['content' => 'Header Title', 'badge' => ''],
            self::Subheading => ['content' => 'Subheading text...'],
            self::H1 => ['content' => 'Recent Updates'],
            self::H2 => ['content' => 'Section Title'],
            self::H3 => ['content' => 'Subsection Title'],
            self::H4 => ['content' => 'Heading Level 4'],
            self::H5 => ['content' => 'Heading Level 5'],
            self::H6 => ['content' => 'Heading Level 6'],
            self::TEXT, self::PARAGRAPH, self::Paragraph => ['content' => 'Start typing your text here...'],
            self::BUTTON => ['text' => 'Click Me', 'url' => '#', 'style' => 'primary', 'text_color' => '#ffffff'],
            self::LINK => ['text' => 'Link Text', 'url' => '#'],
            self::LIST => ['items' => ['Item 1', 'Item 2', 'Item 3'], 'style' => 'ul'],
            self::QUOTE => ['text' => 'A great quote here...', 'author' => 'Author Name'],
            self::Blockquote => ['content' => 'A notable quote...', 'citation' => 'Source'],
            self::CODE, self::Code => ['content' => 'console.log("Hello World");', 'language' => 'javascript'],
            self::CUSTOM_CODE => ['code' => '<div class="alert alert-info">Custom Code Block</div>'],
            self::Tip => ['content' => 'Helpful tip here...', 'title' => 'Pro Tip'],
            self::Footnote => ['content' => 'Additional notes and references.'],
            self::Widgets => ['widgets' => []],
            self::STYLE => ['content' => '/* Custom styles */\n:root {\n  --custom-accent: #3b82f6;\n}', 'scoped' => true],

            // Media
            self::IMAGE => ['url' => 'https://via.placeholder.com/400x300', 'alt' => 'Image'],
            self::VIDEO => [
                'url' => 'https://www.youtube.com/embed/dQw4w9WgXcQ',
                'type' => 'youtube',
                'autoplay' => false,
                'controls' => true,
                'aspect_ratio' => '16:9',
            ],
            self::AUDIO => ['url' => '', 'title' => 'Audio Track', 'autoplay' => false, 'controls' => true],
            self::SLIDER => [
                'slides' => [
                    ['image' => 'https://via.placeholder.com/800x400', 'caption' => 'Slide 1'],
                    ['image' => 'https://via.placeholder.com/800x400', 'caption' => 'Slide 2'],
                ],
                'height' => '400px',
            ],
            self::GALLERY => ['images' => [], 'columns' => 3, 'lightbox' => true],
            self::ICON => ['icon' => 'bi-star', 'size' => '2rem', 'color' => 'inherit'],
            self::DESIGN => ['height' => '500px', 'data' => null],

            // Interactive
            self::FORM => [
                'fields' => [
                    ['type' => 'text', 'label' => 'Name', 'placeholder' => 'John Doe'],
                    ['type' => 'email', 'label' => 'Email', 'placeholder' => 'john@example.com'],
                ],
                'submit_text' => 'Send Message',
            ],
            self::MODAL => [
                'trigger_text' => 'Open Modal',
                'title' => 'Modal Title',
                'body' => 'Modal content goes here...',
                'button_style' => 'primary',
            ],
            self::TABS => [
                'tabs' => [
                    ['title' => 'Tab 1', 'content' => 'Content for tab 1'],
                    ['title' => 'Tab 2', 'content' => 'Content for tab 2'],
                ],
                'style' => 'pills',
            ],
            self::ACCORDION => [
                'items' => [
                    ['title' => 'Section 1', 'content' => 'Content for section 1', 'open' => true],
                    ['title' => 'Section 2', 'content' => 'Content for section 2', 'open' => false],
                ],
            ],
            self::TABLE => [
                'headers' => ['Column 1', 'Column 2', 'Column 3'],
                'rows' => [
                    ['Row 1 Col 1', 'Row 1 Col 2', 'Row 1 Col 3'],
                    ['Row 2 Col 1', 'Row 2 Col 2', 'Row 2 Col 3'],
                ],
                'striped' => true,
                'bordered' => true,
                'hover' => true,
            ],
            self::CHART => [
                'type' => 'bar',
                'data' => [
                    ['label' => 'A', 'value' => 10],
                    ['label' => 'B', 'value' => 20],
                    ['label' => 'C', 'value' => 15],
                ],
                'color' => '#3b82f6',
            ],
            self::CHAT_BUBBLE => [
                'position' => 'bottom-right',
                'theme' => 'primary',
                'title' => 'Chat with us',
                'subtitle' => 'We typically reply within minutes',
                'initial_message' => 'Hi! How can we help you today?',
                'workflow_id' => null,
                'show_avatar' => true,
                'avatar_url' => null,
            ],

            // Marketing
            self::HERO => [
                'title' => 'Welcome to Your Website',
                'subtitle' => 'This is a great place to introduce your brand.',
                'bg_type' => 'image',
                'background_image' => 'https://images.unsplash.com/photo-1557683316-973673baf926',
                'overlay_opacity' => '0.5',
                'buttons' => [['text' => 'Get Started', 'url' => '#', 'style' => 'primary']],
                'align' => 'center',
            ],
            self::CTA => [
                'title' => 'Ready to get started?',
                'subtitle' => 'Join thousands of satisfied customers.',
                'button_text' => 'Sign Up Now',
                'button_url' => '#',
            ],
            self::PRICING_TABLE => [
                'plans' => [
                    [
                        'name' => 'Basic',
                        'price' => '$9',
                        'period' => '/month',
                        'features' => ['Feature 1', 'Feature 2', 'Feature 3'],
                        'button_text' => 'Get Started',
                        'button_url' => '#',
                        'featured' => false,
                    ],
                    [
                        'name' => 'Pro',
                        'price' => '$29',
                        'period' => '/month',
                        'features' => ['All Basic features', 'Feature 4', 'Feature 5'],
                        'button_text' => 'Get Started',
                        'button_url' => '#',
                        'featured' => true,
                    ],
                ],
            ],
            self::TESTIMONIALS => [
                'testimonials' => [
                    [
                        'quote' => 'This product changed my life! Highly recommended.',
                        'author' => 'John Doe',
                        'role' => 'CEO, Company Inc',
                        'image' => 'https://ui-avatars.com/api/?name=John+Doe',
                    ],
                ],
                'layout' => 'carousel',
            ],
            self::FAQ => [
                'questions' => [
                    ['question' => 'What is your return policy?', 'answer' => 'We offer a 30-day money-back guarantee.'],
                    ['question' => 'How long does shipping take?', 'answer' => 'Shipping takes 3-5 business days.'],
                ],
                'title' => 'Frequently Asked Questions',
            ],
            self::COUNTDOWN => [
                'target_date' => now()->addDays(30)->toIso8601String(),
                'title' => 'Coming Soon',
            ],
            self::PROGRESS_BAR => [
                'percentage' => 75,
                'label' => 'Progress',
                'show_percentage' => true,
                'color' => 'primary',
            ],

            // E-commerce
            self::PRODUCT_LIST => ['limit' => 4, 'columns' => 4, 'show_price' => true],
            self::PRODUCT_CARD => ['product_id' => null],
            self::CART => ['show_summary' => true],
            self::CHECKOUT => ['steps' => ['shipping', 'payment', 'confirm']],

            // Navigation
            self::NAVBAR => ['logo' => null, 'links' => [], 'sticky' => true],
            self::FOOTER => ['columns' => 4, 'show_social' => true, 'copyright' => '© '.date('Y')],
            self::BREADCRUMB => ['separator' => '/'],
            self::MENU => ['items' => [], 'style' => 'horizontal'],

            // Social
            self::SOCIAL_LINKS => [
                'networks' => ['facebook', 'twitter', 'instagram', 'linkedin'],
                'style' => 'icons',
            ],
            self::SHARE_BUTTONS => ['networks' => ['facebook', 'twitter', 'linkedin']],
            self::EMBED => ['url' => '', 'width' => '100%', 'height' => '400px'],
            self::MAP => ['lat' => 40.7128, 'lng' => -74.006, 'zoom' => 12, 'marker' => true],

            default => [],
        };

        return array_merge($baseDefaults, $typeSpecific);
    }

    /**
     * Get the schema definition for settings (useful for form generation)
     */
    public function settingsSchema(): array
    {
        return match ($this) {
            self::HEADING => [
                'text' => ['type' => 'text', 'label' => 'Text', 'required' => true],
                'tag' => ['type' => 'select', 'label' => 'Tag', 'options' => ['h1', 'h2', 'h3', 'h4', 'h5', 'h6']],
            ],
            self::TEXT, self::PARAGRAPH => [
                'text' => ['type' => 'textarea', 'label' => 'Content', 'required' => true],
            ],
            self::BUTTON => [
                'text' => ['type' => 'text', 'label' => 'Button Text', 'required' => true],
                'url' => ['type' => 'text', 'label' => 'URL'],
                'style' => ['type' => 'select', 'label' => 'Style', 'options' => ['primary', 'secondary', 'success', 'danger', 'warning', 'info', 'light', 'dark', 'outline-primary']],
            ],
            self::IMAGE => [
                'url' => ['type' => 'image', 'label' => 'Image URL', 'required' => true],
                'alt' => ['type' => 'text', 'label' => 'Alt Text'],
                'caption' => ['type' => 'text', 'label' => 'Caption'],
            ],
            self::VIDEO => [
                'url' => ['type' => 'text', 'label' => 'Video URL', 'required' => true],
                'type' => ['type' => 'select', 'label' => 'Type', 'options' => ['youtube', 'vimeo', 'mp4']],
                'autoplay' => ['type' => 'boolean', 'label' => 'Autoplay'],
                'controls' => ['type' => 'boolean', 'label' => 'Show Controls'],
            ],
            default => [],
        };
    }

    /**
     * Get blocks grouped by category for sidebar display
     */
    public static function groupedByCategory(): array
    {
        $grouped = [];
        foreach (self::cases() as $type) {
            $category = $type->category();
            $grouped[$category->value][] = [
                'value' => $type->value,
                'label' => $type->label(),
                'icon' => $type->icon(),
                'isContainer' => $type->isContainer(),
            ];
        }

        return $grouped;
    }

    /**
     * Get commonly used blocks for quick access
     */
    public static function common(): array
    {
        return [
            self::HEADING,
            self::PARAGRAPH,
            self::BUTTON,
            self::IMAGE,
            self::CONTAINER,
            self::GRID_2,
            self::HERO,
            self::FORM,
        ];
    }
}
