<?php

namespace Database\Factories;

use App\Domains\Identity\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class ConversationFactory extends Factory
{
    protected $model = \App\Domains\Intelligence\Models\Conversation::class;

    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'title' => 'conv_'.$this->faker->dateTime()->format('Y-m-d H:i'),
        ];
    }
}
