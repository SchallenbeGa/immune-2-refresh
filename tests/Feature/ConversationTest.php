<?php

namespace Tests\Feature;

use App\Domains\Identity\Models\User;
use App\Domains\Intelligence\Models\ChatMessage;
use App\Domains\Intelligence\Models\Conversation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ConversationTest extends TestCase
{
    use RefreshDatabase;

    protected function authenticateUser()
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        return $user;
    }

    public function test_user_can_create_conversation()
    {
        $user = $this->authenticateUser();

        $response = $this->post(route('conversations.store'));

        $response->assertRedirect(route('chat.index'));
        $this->assertDatabaseHas('conversations', [
            'user_id' => $user->id,
        ]);
    }

    public function test_user_can_delete_conversation()
    {
        $user = $this->authenticateUser();
        $conversation = Conversation::factory()->create(['user_id' => $user->id]);

        $response = $this->delete(route('conversations.delete', $conversation->id));

        $response->assertRedirect(route('chat.index'));
        $this->assertDatabaseMissing('conversations', [
            'id' => $conversation->id,
        ]);
    }

    public function test_conversation_deletion_cascades_to_messages()
    {
        $user = $this->authenticateUser();
        $conversation = Conversation::factory()->create(['user_id' => $user->id]);
        $message = ChatMessage::factory()->create([
            'user_id' => $user->id,
            'conversation_id' => $conversation->id,
        ]);

        $conversation->delete();

        $this->assertDatabaseMissing('chat_messages', [
            'id' => $message->id,
        ]);
    }

    public function test_user_can_view_conversation_feed()
    {
        $user = $this->authenticateUser();
        $conversation = Conversation::factory()->create(['user_id' => $user->id]);
        ChatMessage::factory()->count(5)->create([
            'user_id' => $user->id,
            'conversation_id' => $conversation->id,
        ]);

        $response = $this->get("/requests/{$conversation->id}/feed");

        $response->assertStatus(200);
        $response->assertViewIs('chat.index');
        $response->assertViewHas('requests');
    }
}
