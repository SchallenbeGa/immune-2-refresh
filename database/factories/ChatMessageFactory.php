<?php

namespace Database\Factories;

use App\Domains\Identity\Models\User;
use App\Domains\Intelligence\Models\Conversation;
use Illuminate\Database\Eloquent\Factories\Factory;

class ChatMessageFactory extends Factory
{
    protected $model = \App\Domains\Intelligence\Models\ChatMessage::class;

    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'conversation_id' => Conversation::factory(),
            'user_query' => $this->faker->sentence(),
            'response' => $this->faker->optional()->paragraph(),
            'code' => $this->faker->optional()->text(),
            'sent' => $this->faker->boolean(),
        ];
    }
}
