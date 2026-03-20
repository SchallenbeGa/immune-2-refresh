<?php

namespace Database\Seeders;

use App\Domains\Identity\Models\User;
use App\Domains\Intelligence\Models\Workflow;
use App\Domains\Platform\Models\DataField;
use App\Domains\Platform\Models\DataModel;
use App\Domains\Platform\Models\DataRecord;
use App\Domains\Publishing\Models\Website;
use App\Domains\Publishing\Models\WebsitePage;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class WebsiteSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // 1. Get or Create User
        $user = User::where('email', 'demo@example.com')->first();
        if (! $user) {
            $user = User::create([
                'name' => 'Demo User',
                'username' => 'demo-user',
                'email' => 'demo@example.com',
                'password' => 'password', // Plain text, model casts to hashed
                'role' => 1,
            ]);
        }

        // 2. Create Website
        $website = Website::create([
            'user_id' => $user->id,
            'name' => 'NextGen Store',
            'slug' => 'nextgen-store',
            'is_published' => true,
        ]);

        // 3. Create Data Models (Database)

        // --- Products Model ---
        $productsModel = DataModel::create([
            'website_id' => $website->id,
            'name' => 'Products',
            'slug' => 'products',
            'icon' => 'box',
        ]);

        // Fields
        $this->createField($productsModel, 'Name', 'name', 'text', 0, true);
        $this->createField($productsModel, 'Price', 'price', 'currency', 1, true);
        $this->createField($productsModel, 'Description', 'description', 'textarea', 2);
        $this->createField($productsModel, 'Image', 'image', 'image', 3);

        // Records
        $this->createRecord($productsModel, [
            'name' => 'Wireless Headphones',
            'price' => 99.99,
            'description' => 'Noise cancelling headphones.',
            'image' => 'https://images.unsplash.com/photo-1505740420928-5e560c06d30e',
        ]);
        $this->createRecord($productsModel, [
            'name' => 'Smart Watch',
            'price' => 149.50,
            'description' => 'Track your fitness.',
            'image' => 'https://images.unsplash.com/photo-1523275335684-37898b6baf30',
        ]);

        // --- Leads Model ---
        $leadsModel = DataModel::create([
            'website_id' => $website->id,
            'name' => 'Leads',
            'slug' => 'leads',
            'icon' => 'users',
        ]);

        $this->createField($leadsModel, 'Name', 'name', 'text', 0, true);
        $this->createField($leadsModel, 'Email', 'email', 'email', 1, true);
        $this->createField($leadsModel, 'Message', 'message', 'textarea', 2);

        // 4. Workflows

        // --- New Lead Alert ---
        $leadWorkflow = Workflow::create([
            'website_id' => $website->id,
            'name' => 'New Lead Alert',
            'trigger_type' => 'form_submit', // Simplified
            'is_active' => true,
        ]);
        // Note: Actual nodes would be added here linking to the trigger

        // 5. Create Pages with Rich Content

        // --- Home Page ---
        WebsitePage::create([
            'website_id' => $website->id,
            'name' => 'Home',
            'slug' => 'home',
            'is_homepage' => true,
            'is_published' => true,
            'position' => 0,
            'content' => [
                $this->block('hero', [
                    'title' => 'Future of E-Commerce',
                    'subtitle' => 'Experience the best products at unbeatable prices.',
                    'bg_type' => 'image',
                    'background_image' => 'https://images.unsplash.com/photo-1441986300917-64674bd600d8',
                    'buttons' => [['text' => 'Shop Now', 'url' => '/shop', 'style' => 'primary']],
                ]),
                $this->block('features', [], [
                    'html' => '<div class="row py-5 text-center"><div class="col-md-4"><h3>Fast Shipping</h3><p>Global delivery in 3 days.</p></div><div class="col-md-4"><h3>Secure</h3><p>Payments protected by Stripe.</p></div><div class="col-md-4"><h3>24/7 Support</h3><p>We are here for you.</p></div></div>',
                ]),
                $this->block('slider', [
                    'slides' => [
                        ['image' => 'https://images.unsplash.com/photo-1523275335684-37898b6baf30', 'caption' => 'New Arrival'],
                        ['image' => 'https://images.unsplash.com/photo-1505740420928-5e560c06d30e', 'caption' => 'Best Seller'],
                    ],
                ]),
                $this->block('heading', ['text' => 'Featured Products', 'tag' => 'h2']),
                $this->block('product-list', ['limit' => 4]), // Dynamic linkage to DB in real app
            ],
        ]);

        // --- Shop Page ---
        WebsitePage::create([
            'website_id' => $website->id,
            'name' => 'Shop',
            'slug' => 'shop',
            'is_homepage' => false,
            'is_published' => true,
            'position' => 1,
            'content' => [
                $this->block('heading', ['text' => 'Our Catalog']),
                $this->block('product-list', ['limit' => 12]),
            ],
        ]);

        // --- Contact Page ---
        WebsitePage::create([
            'website_id' => $website->id,
            'name' => 'Contact',
            'slug' => 'contact',
            'is_homepage' => false,
            'is_published' => true,
            'position' => 2,
            'content' => [
                $this->block('grid-2', [], [], [
                    $this->block('text', ['text' => '<h3>Contact Us</h3><p>Fill out the form below.</p>']),
                    $this->block('form', [
                        'fields' => [
                            ['type' => 'text', 'label' => 'Name', 'placeholder' => 'Your Name'],
                            ['type' => 'email', 'label' => 'Email', 'placeholder' => 'you@example.com'],
                            ['type' => 'textarea', 'label' => 'Message', 'placeholder' => 'How can we help?'],
                        ],
                        'submit_text' => 'Send Message',
                    ]),
                ]),
            ],
        ]);

        $this->command->info("Seeded website 'NextGen Store' with rich content, database models, and workflows.");
    }

    // Helper to create cleaner block structures
    private function block($type, $settings = [], $extras = [], $children = [])
    {
        $block = [
            'id' => Str::uuid()->toString(),
            'type' => $type,
            'settings' => $settings,
            'children' => $children,
        ];

        return array_merge($block, $extras);
    }

    private function createField($model, $name, $slug, $type, $order, $required = false)
    {
        DataField::create([
            'data_model_id' => $model->id,
            'name' => $name,
            'slug' => $slug,
            'type' => $type,
            'order' => $order,
            'is_required' => $required,
            'options' => [],
        ]);
    }

    private function createRecord($model, $data)
    {
        DataRecord::create([
            'data_model_id' => $model->id,
            'data' => $data,
        ]);
    }
}
