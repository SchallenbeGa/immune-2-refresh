<?php

namespace Tests\Feature;

use App\Domains\Identity\Models\User;
use App\Domains\Platform\Models\CustomModel;
use App\Domains\Publishing\Models\Website;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CustomModelValidationTest extends TestCase
{
    use RefreshDatabase;

    public function test_api_store_enforces_required_validation()
    {
        $user = User::factory()->create();
        $website = Website::create(['user_id' => $user->id, 'name' => 'w1', 'slug' => 'w1', 'template_type' => 'default']);

        $model = CustomModel::create([
            'website_id' => $website->id,
            'name' => 'Products',
            'slug' => 'products',
            'fields' => [
                [
                    'name' => 'title',
                    'type' => 'text',
                    'label' => 'Title',
                    'required' => true,
                ],
                [
                    'name' => 'price',
                    'type' => 'number',
                    'label' => 'Price',
                    'rules' => 'min:10',
                ],
            ],
        ]);

        // 1. Missing required field
        $response = $this->postJson(route('public.site.api.model.store', ['id' => $website->id, 'modelSlug' => 'products']), [
            'price' => 20,
        ]);
        $response->assertStatus(422)
            ->assertJsonValidationErrors(['title']);

        // 2. Invalid price (min rule)
        $response = $this->postJson(route('public.site.api.model.store', ['id' => $website->id, 'modelSlug' => 'products']), [
            'title' => 'Valid Title',
            'price' => 5,
        ]);
        $response->assertStatus(422)
            ->assertJsonValidationErrors(['price']);

        // 3. Valid Entry
        $response = $this->postJson(route('public.site.api.model.store', ['id' => $website->id, 'modelSlug' => 'products']), [
            'title' => 'Valid Title',
            'price' => 100,
        ]);
        $response->assertStatus(201)
            ->assertJsonFragment(['title' => 'Valid Title']);
    }
}
