<?php

namespace Tests\Feature;

use App\Domains\Identity\Models\User;
use App\Domains\Intelligence\Models\ChatMessage;
use App\Domains\Intelligence\Models\Conversation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ChatMessageTest extends TestCase
{
    use RefreshDatabase;

    protected function authenticateUser()
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        return $user;
    }

    public function test_user_can_create_chat_message()
    {
        $user = $this->authenticateUser();

        $response = $this->post(route('chat.messages.store'), [
            'user_query' => 'Test message',
        ]);

        $response->assertStatus(200);
        $this->assertDatabaseHas('chat_messages', [
            'user_id' => $user->id,
            'user_query' => 'Test message',
        ]);
    }

    public function test_user_can_create_message_in_existing_conversation()
    {
        $user = $this->authenticateUser();
        $conversation = Conversation::factory()->create(['user_id' => $user->id]);

        $response = $this->post(route('chat.messages.store'), [
            'user_query' => 'Test message in conversation',
            'conversation_id' => $conversation->id,
        ]);

        $response->assertStatus(200);
        $this->assertDatabaseHas('chat_messages', [
            'user_id' => $user->id,
            'conversation_id' => $conversation->id,
            'user_query' => 'Test message in conversation',
        ]);
    }

    public function test_user_can_clear_messages()
    {
        $user = $this->authenticateUser();
        $conversation = Conversation::factory()->create(['user_id' => $user->id]);
        ChatMessage::factory()->count(3)->create([
            'user_id' => $user->id,
            'conversation_id' => $conversation->id,
        ]);

        $response = $this->post(route('chat.messages.clear'));

        $response->assertRedirect(route('chat.index', [
            'requests' => [],
            'conv_id' => $conversation->id,
            'last_req_id' => null,
        ]));
        $this->assertDatabaseMissing('chat_messages', [
            'user_id' => $user->id,
        ]);
    }

    public function test_user_can_load_older_messages()
    {
        $user = $this->authenticateUser();
        $conversation = Conversation::factory()->create(['user_id' => $user->id]);
        $messages = ChatMessage::factory()->count(10)->create([
            'user_id' => $user->id,
            'conversation_id' => $conversation->id,
        ]);

        $response = $this->get(route('chat.messages.load-older', [
            'conv_id' => $conversation->id,
            'limit' => 5,
        ]));

        $response->assertStatus(200);
        $response->assertJsonStructure([
            'requests',
            'next_before_id',
        ]);
    }
}
