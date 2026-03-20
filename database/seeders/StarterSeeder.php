<?php

namespace Database\Seeders;

use App\Domains\Identity\Models\User;
use App\Domains\Publishing\Models\Website;
use App\Domains\Publishing\Models\WebsitePage;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class StarterSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Create User
        $user = User::firstOrCreate(
            ['email' => 'admin@immune.local'],
            [
                'name' => 'Admin User',
                'password' => 'password',
                'role' => 1,
                'username' => 'admin',
            ]
        );

        // 2. Create "My Business" Website
        $website = Website::create([
            'user_id' => $user->id,
            'name' => 'My Business',
            'slug' => 'my-business',
            'template_type' => 'website',
            'meta_title' => 'My Business - Welcome',
            'meta_description' => 'Transform your ideas into reality with our powerful platform.',
            'settings' => [
                'color_palette' => 'modern',
                'design_style' => 'clean',
                'branding_primary_color' => '#007bff',
            ],
        ]);

        // 3. Create Pages with Editable Blocks

        // Home Page with editable blocks
        WebsitePage::create([
            'website_id' => $website->id,
            'name' => 'Home',
            'slug' => 'home',
            'is_homepage' => true,
            'is_published' => true,
            'content' => [
                [
                    'id' => (string) Str::uuid(),
                    'type' => 'container',
                    'settings' => [
                        'width' => 'container',
                        'padding' => '4rem 2rem',
                        'background' => '#f8f9fa',
                    ],
                    'children' => [
                        [
                            'id' => (string) Str::uuid(),
                            'type' => 'heading',
                            'settings' => [
                                'text' => 'Welcome to My Business',
                                'tag' => 'h1',
                            ],
                        ],
                        [
                            'id' => (string) Str::uuid(),
                            'type' => 'text',
                            'settings' => [
                                'text' => 'Transform your ideas into reality with our powerful platform. No coding required, just creativity.',
                            ],
                        ],
                        [
                            'id' => (string) Str::uuid(),
                            'type' => 'button',
                            'settings' => [
                                'text' => 'Get Started',
                                'url' => '#contact',
                                'style' => 'primary',
                            ],
                        ],
                    ],
                ],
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
                                'text' => 'Our Features',
                                'tag' => 'h2',
                            ],
                        ],
                        [
                            'id' => (string) Str::uuid(),
                            'type' => 'grid-2',
                            'settings' => [
                                'gap' => '2rem',
                            ],
                            'children' => [
                                [
                                    'id' => (string) Str::uuid(),
                                    'type' => 'card',
                                    'settings' => [
                                        'shadow' => 'shadow-sm',
                                        'border_radius' => '0.5rem',
                                    ],
                                    'children' => [
                                        [
                                            'id' => (string) Str::uuid(),
                                            'type' => 'heading',
                                            'settings' => [
                                                'text' => 'Easy to Use',
                                                'tag' => 'h3',
                                            ],
                                        ],
                                        [
                                            'id' => (string) Str::uuid(),
                                            'type' => 'text',
                                            'settings' => [
                                                'text' => 'Intuitive drag-and-drop interface makes building your website a breeze.',
                                            ],
                                        ],
                                    ],
                                ],
                                [
                                    'id' => (string) Str::uuid(),
                                    'type' => 'card',
                                    'settings' => [
                                        'shadow' => 'shadow-sm',
                                        'border_radius' => '0.5rem',
                                    ],
                                    'children' => [
                                        [
                                            'id' => (string) Str::uuid(),
                                            'type' => 'heading',
                                            'settings' => [
                                                'text' => 'Fully Customizable',
                                                'tag' => 'h3',
                                            ],
                                        ],
                                        [
                                            'id' => (string) Str::uuid(),
                                            'type' => 'text',
                                            'settings' => [
                                                'text' => 'Every element can be tailored to match your brand perfectly.',
                                            ],
                                        ],
                                    ],
                                ],
                            ],
                        ],
                    ],
                ],
            ],
        ]);

        // About Page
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
                        'padding' => '3rem 2rem',
                    ],
                    'children' => [
                        [
                            'id' => (string) Str::uuid(),
                            'type' => 'heading',
                            'settings' => [
                                'text' => 'About Us',
                                'tag' => 'h1',
                            ],
                        ],
                        [
                            'id' => (string) Str::uuid(),
                            'type' => 'text',
                            'settings' => [
                                'text' => 'We are passionate about helping businesses succeed online. Our platform empowers you to create stunning websites without any technical knowledge.',
                            ],
                        ],
                        [
                            'id' => (string) Str::uuid(),
                            'type' => 'heading',
                            'settings' => [
                                'text' => 'Our Mission',
                                'tag' => 'h2',
                            ],
                        ],
                        [
                            'id' => (string) Str::uuid(),
                            'type' => 'text',
                            'settings' => [
                                'text' => 'To democratize web development and make it accessible to everyone, regardless of their technical background.',
                            ],
                        ],
                    ],
                ],
            ],
        ]);

        // Contact Page
        WebsitePage::create([
            'website_id' => $website->id,
            'name' => 'Contact',
            'slug' => 'contact',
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
                                'text' => 'Get In Touch',
                                'tag' => 'h1',
                            ],
                        ],
                        [
                            'id' => (string) Str::uuid(),
                            'type' => 'text',
                            'settings' => [
                                'text' => 'Have questions? We\'d love to hear from you. Send us a message and we\'ll respond as soon as possible.',
                            ],
                        ],
                        [
                            'id' => (string) Str::uuid(),
                            'type' => 'form',
                            'settings' => [
                                'fields' => [
                                    ['label' => 'Name', 'type' => 'text', 'placeholder' => 'Your name'],
                                    ['label' => 'Email', 'type' => 'email', 'placeholder' => 'your@email.com'],
                                    ['label' => 'Message', 'type' => 'textarea', 'placeholder' => 'Your message'],
                                ],
                                'submit_text' => 'Send Message',
                            ],
                        ],
                    ],
                ],
            ],
        ]);

        $this->command->info("Starter Website 'My Business' created successfully with editable blocks!");
    }
}
