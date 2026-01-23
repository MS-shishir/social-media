<?php

namespace Tests\Feature;

use App\Models\Conversation;
use App\Models\User;
use App\Models\Message;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ChatControllerTest extends TestCase
{
    use RefreshDatabase;

    protected $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create();
    }

    public function test_user_can_list_their_conversations()
    {
        $conversation = Conversation::create(['type' => 'private']);
        $conversation->users()->attach([$this->user->id, User::factory()->create()->id]);

        $response = $this->actingAs($this->user)->getJson('/api/chat/conversations');

        $response->assertStatus(200)
            ->assertJsonCount(1)
            ->assertJsonPath('0.id', $conversation->id);
    }

    public function test_user_can_send_message_and_create_conversation()
    {
        $receiver = User::factory()->create();

        $response = $this->actingAs($this->user)->postJson('/api/chat/message', [
            'receiver_id' => $receiver->id,
            'content' => 'Hello there!',
            'uuid' => 'test-uuid-123',
            'type' => 'text'
        ]);

        $response->assertStatus(200);
        $this->assertDatabaseHas('messages', [
            'content' => 'Hello there!',
            'uuid' => 'test-uuid-123'
        ]);
        $this->assertDatabaseHas('conversations', ['type' => 'private']);
    }

    public function test_user_can_mark_conversation_as_seen()
    {
        $otherUser = User::factory()->create();
        $conversation = Conversation::create(['type' => 'private']);
        $conversation->users()->attach([$this->user->id, $otherUser->id]);

        $message = Message::create([
            'conversation_id' => $conversation->id,
            'sender_id' => $otherUser->id,
            'content' => 'New message',
            'status' => 'sent'
        ]);

        $response = $this->actingAs($this->user)->postJson("/api/chat/{$conversation->id}/seen");

        $response->assertStatus(200);
        $this->assertEquals('seen', $message->fresh()->status);
    }
}
