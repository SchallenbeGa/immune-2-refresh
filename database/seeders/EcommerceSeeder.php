<?php

namespace Database\Seeders;

use App\Domains\Identity\Models\User;
use App\Domains\Platform\Models\CustomEntry;
use App\Domains\Platform\Models\CustomModel;
use App\Domains\Publishing\Models\Website;
use App\Domains\Publishing\Models\WebsitePage;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class EcommerceSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Create User
        $user = User::firstOrCreate(
            ['email' => 'shop@immune.local'],
            [
                'name' => 'Shop Owner',
                'password' => 'password',
                'role' => 1,
                'username' => 'shopowner',
            ]
        );

        // 2. Create Website
        $website = Website::create([
            'user_id' => $user->id,
            'name' => 'Modern Shop',
            'slug' => 'modern-shop',
            'template_type' => 'ecommerce',
            'meta_title' => 'Modern Shop - Premium Goods',
            'meta_description' => 'Curated collection of minimalist home goods and accessories.',
            'settings' => [
                'color_palette' => 'earth',
                'design_style' => 'minimal',
                'branding_primary_color' => '#2c3e50',
            ],
        ]);

        // 3. Create "Products" Data Model
        $productModel = CustomModel::create([
            'website_id' => $website->id,
            'name' => 'products',
            'slug' => 'products',
            'icon' => 'box',
            'description' => 'Product catalog for the store',
            'fields' => [
                [
                    'name' => 'name',
                    'type' => 'text',
                    'label' => 'Product Name',
                    'required' => true,
                ],
                [
                    'name' => 'price',
                    'type' => 'number',
                    'label' => 'Price',
                    'required' => true,
                ],
                [
                    'name' => 'description',
                    'type' => 'textarea',
                    'label' => 'Description',
                ],
                [
                    'name' => 'image',
                    'type' => 'image',
                    'label' => 'Product Image',
                ],
                [
                    'name' => 'category',
                    'type' => 'select',
                    'label' => 'Category',
                    'options' => ['Furniture', 'Lighting', 'Accessories', 'Electronics'],
                ],
            ],
        ]);

        // 4. Seed Products
        $products = [
            [
                'name' => 'Minimalist Sofa',
                'price' => 1299.00,
                'description' => 'A comfortable, modern sofa in neutral grey. Perfect for any living room.',
                'image' => 'https://images.unsplash.com/photo-1555041469-a586c61ea9bc?ixlib=rb-4.0.3&auto=format&fit=crop&w=800&q=80',
                'category' => 'Furniture',
            ],
            [
                'name' => 'Nordic Chair',
                'price' => 249.00,
                'description' => 'Elegant wooden chair with ergonomic design.',
                'image' => 'https://images.unsplash.com/photo-1592078615290-033ee584e267?ixlib=rb-4.0.3&auto=format&fit=crop&w=800&q=80',
                'category' => 'Furniture',
            ],
            [
                'name' => 'Ceramic Vase Set',
                'price' => 89.00,
                'description' => 'Handcrafted ceramic vases in earth tones.',
                'image' => 'https://images.unsplash.com/photo-1580480055273-228ff5388ef8?ixlib=rb-4.0.3&auto=format&fit=crop&w=800&q=80',
                'category' => 'Accessories',
            ],
            [
                'name' => 'Brass Table Lamp',
                'price' => 159.00,
                'description' => 'Vintage-inspired brass lamp with warm lighting.',
                'image' => 'https://images.unsplash.com/photo-1507473888900-52e1ad14592a?ixlib=rb-4.0.3&auto=format&fit=crop&w=800&q=80',
                'category' => 'Lighting',
            ],
            [
                'name' => 'Wooden Coffee Table',
                'price' => 399.00,
                'description' => 'Solid oak coffee table with storage shelf.',
                'image' => 'https://images.unsplash.com/photo-1533090481720-856c6e3c1fdc?ixlib=rb-4.0.3&auto=format&fit=crop&w=800&q=80',
                'category' => 'Furniture',
            ],
            [
                'name' => 'Abstract Wall Art',
                'price' => 129.00,
                'description' => 'Large canvas print featuring modern abstract art.',
                'image' => 'https://images.unsplash.com/photo-1549887552-93f8efb4133f?ixlib=rb-4.0.3&auto=format&fit=crop&w=800&q=80',
                'category' => 'Accessories',
            ],
            [
                'name' => 'Wool Area Rug',
                'price' => 299.00,
                'description' => 'Soft, hand-woven wool rug in beige.',
                'image' => 'https://images.unsplash.com/photo-1575414723300-0d0ae8cf3789?ixlib=rb-4.0.3&auto=format&fit=crop&w=800&q=80',
                'category' => 'Accessories',
            ],
            [
                'name' => 'Smart Speaker',
                'price' => 199.00,
                'description' => 'High-fidelity smart speaker with voice control.',
                'image' => 'https://images.unsplash.com/photo-1589492477829-5e65395b66cc?ixlib=rb-4.0.3&auto=format&fit=crop&w=800&q=80',
                'category' => 'Electronics',
            ],
        ];

        foreach ($products as $p) {
            CustomEntry::create([
                'custom_model_id' => $productModel->id,
                'data' => $p,
            ]);
        }

        // 5. Create Pages

        // HOME PAGE
        WebsitePage::create([
            'website_id' => $website->id,
            'name' => 'Home',
            'slug' => 'home',
            'is_homepage' => true,
            'is_published' => true,
            'content' => [
                // Hero Section
                [
                    'id' => (string) Str::uuid(),
                    'type' => 'container',
                    'settings' => [
                        'width' => 'container-fluid',
                        'padding' => '6rem 2rem',
                        'background' => '#f8f9fa',
                        'text_align' => 'center',
                    ],
                    'children' => [
                        [
                            'id' => (string) Str::uuid(),
                            'type' => 'heading',
                            'settings' => [
                                'text' => 'Elevate Your Living Space',
                                'tag' => 'h1',
                                'text_align' => 'center',
                            ],
                        ],
                        [
                            'id' => (string) Str::uuid(),
                            'type' => 'text',
                            'settings' => [
                                'text' => 'Discover our curated collection of modern furniture and decor.',
                                'text_align' => 'center',
                                'max_width' => '600px',
                                'block_align' => 'center',
                            ],
                        ],
                        [
                            'id' => (string) Str::uuid(),
                            'type' => 'button',
                            'settings' => [
                                'text' => 'Shop Collection',
                                'url' => '/shop',
                                'style' => 'dark',
                                'block_align' => 'center',
                            ],
                        ],
                    ],
                ],
                // Featured Products Heading
                [
                    'id' => (string) Str::uuid(),
                    'type' => 'container',
                    'settings' => [
                        'width' => 'container',
                        'padding' => '4rem 2rem 2rem',
                    ],
                    'children' => [
                        [
                            'id' => (string) Str::uuid(),
                            'type' => 'heading',
                            'settings' => [
                                'text' => 'Featured Arrivals',
                                'tag' => 'h2',
                                'text_align' => 'center',
                            ],
                        ],
                    ],
                ],
                // Product Grid (Limited)
                [
                    'id' => (string) Str::uuid(),
                    'type' => 'shop-grid',
                    'modelId' => $productModel->id,
                    'settings' => [
                        'limit' => 4,
                        'columns' => 4,
                    ],
                ],
                // Features Section
                [
                    'id' => (string) Str::uuid(),
                    'type' => 'grid-2',
                    'settings' => [
                        'padding' => '4rem 2rem',
                        'gap' => '2rem',
                    ],
                    'children' => [
                        [
                            'id' => (string) Str::uuid(),
                            'type' => 'card',
                            'settings' => [
                                'padding' => '2rem',
                                'background' => '#fff',
                                'shadow' => 'shadow-sm',
                            ],
                            'children' => [
                                [
                                    'id' => (string) Str::uuid(),
                                    'type' => 'heading',
                                    'settings' => ['text' => 'Free Shipping', 'tag' => 'h3'],
                                ],
                                [
                                    'id' => (string) Str::uuid(),
                                    'type' => 'text',
                                    'settings' => ['text' => 'On all orders over $500. We ship globally with care.'],
                                ],
                            ],
                        ],
                        [
                            'id' => (string) Str::uuid(),
                            'type' => 'card',
                            'settings' => [
                                'padding' => '2rem',
                                'background' => '#fff',
                                'shadow' => 'shadow-sm',
                            ],
                            'children' => [
                                [
                                    'id' => (string) Str::uuid(),
                                    'type' => 'heading',
                                    'settings' => ['text' => 'Quality Guarantee', 'tag' => 'h3'],
                                ],
                                [
                                    'id' => (string) Str::uuid(),
                                    'type' => 'text',
                                    'settings' => ['text' => 'All items are backed by our 2-year manufacturer warranty.'],
                                ],
                            ],
                        ],
                    ],
                ],
            ],
        ]);

        // SHOP PAGE
        WebsitePage::create([
            'website_id' => $website->id,
            'name' => 'Shop',
            'slug' => 'shop',
            'is_published' => true,
            'content' => [
                [
                    'id' => (string) Str::uuid(),
                    'type' => 'container',
                    'settings' => [
                        'width' => 'container',
                        'padding' => '3rem 2rem',
                    ],
                    'children' => [
                        [
                            'id' => (string) Str::uuid(),
                            'type' => 'heading',
                            'settings' => [
                                'text' => 'All Products',
                                'tag' => 'h1',
                            ],
                        ],
                        [
                            'id' => (string) Str::uuid(),
                            'type' => 'shop-grid',
                            'modelId' => $productModel->id,
                            'settings' => [
                                'limit' => 12,
                                'columns' => 3,
                                'pagination' => true,
                            ],
                        ],
                    ],
                ],
            ],
        ]);

        // ABOUT PAGE
        WebsitePage::create([
            'website_id' => $website->id,
            'name' => 'About',
            'slug' => 'about',
            'is_published' => true,
            'content' => [
                [
                    'id' => (string) Str::uuid(),
                    'type' => 'container',
                    'settings' => [
                        'width' => 'container',
                        'padding' => '4rem 2rem',
                    ],
                    'children' => [
                        [
                            'id' => (string) Str::uuid(),
                            'type' => 'heading',
                            'settings' => ['text' => 'About Modern Shop', 'tag' => 'h1'],
                        ],
                        [
                            'id' => (string) Str::uuid(),
                            'type' => 'text',
                            'settings' => ['text' => 'We believe in sustainable, timeless design that improves your everyday life. Founded in 2023, Modern Shop curates the finest home goods from independent artisans around the world.'],
                        ],
                        [
                            'id' => (string) Str::uuid(),
                            'type' => 'image',
                            'settings' => [
                                'url' => 'https://images.unsplash.com/photo-1497366216548-37526070297c?ixlib=rb-4.0.3',
                                'alt' => 'Our Office',
                                'width' => '100%',
                            ],
                        ],
                    ],
                ],
            ],
        ]);

        $this->command->info('Modern Shop E-commerce Site Created! (User: shop@immune.local / password)');
    }
}
