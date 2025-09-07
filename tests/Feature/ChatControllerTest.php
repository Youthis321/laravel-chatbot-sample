<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Tests\TestCase;
use App\Models\Thread;
use App\Models\ThreadMessage;
use HalilCosdu\ChatBot\Facades\ChatBot;
use Mockery;

class ChatControllerTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        
        // Mock the ChatBot facade
        $this->chatBotMock = Mockery::mock('alias:' . ChatBot::class);
    }

    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }

    /**
     * Test creating a new chat thread
     */
    public function test_create_thread_success(): void
    {
        $mockThread = new Thread();
        $mockThread->id = 1;
        $mockThread->created_at = now();

        $this->chatBotMock
            ->shouldReceive('createThread')
            ->once()
            ->andReturn($mockThread);

        $response = $this->postJson('/api/chat/threads');

        $response->assertStatus(201)
                ->assertJson([
                    'success' => true,
                    'data' => [
                        'thread_id' => 1
                    ]
                ]);
    }

    /**
     * Test creating a thread with error
     */
    public function test_create_thread_error(): void
    {
        $this->chatBotMock
            ->shouldReceive('createThread')
            ->once()
            ->andThrow(new \Exception('API Error'));

        $response = $this->postJson('/api/chat/threads');

        $response->assertStatus(500)
                ->assertJson([
                    'success' => false,
                    'message' => 'Failed to create thread: API Error'
                ]);
    }

    /**
     * Test sending a message successfully
     */
    public function test_send_message_success(): void
    {
        // Create a thread first
        $thread = Thread::factory()->create();

        $this->chatBotMock
            ->shouldReceive('sendMessage')
            ->once()
            ->with($thread->id, 'Hello, how are you?')
            ->andReturn('I am doing well, thank you!');

        $response = $this->postJson('/api/chat/threads/message', [
            'thread_id' => $thread->id,
            'message' => 'Hello, how are you?'
        ]);

        $response->assertStatus(200)
                ->assertJson([
                    'success' => true,
                    'data' => [
                        'response' => 'I am doing well, thank you!',
                        'thread_id' => $thread->id
                    ]
                ]);
    }

    /**
     * Test sending a message with validation errors
     */
    public function test_send_message_validation_errors(): void
    {
        $response = $this->postJson('/api/chat/threads/message', [
            'thread_id' => 999, // Non-existent thread
            'message' => '' // Empty message
        ]);

        $response->assertStatus(422)
                ->assertJson([
                    'success' => false,
                    'message' => 'Validation failed'
                ])
                ->assertJsonStructure([
                    'errors' => [
                        'thread_id',
                        'message'
                    ]
                ]);
    }

    /**
     * Test sending a message with API error
     */
    public function test_send_message_api_error(): void
    {
        $thread = Thread::factory()->create();

        $this->chatBotMock
            ->shouldReceive('sendMessage')
            ->once()
            ->andThrow(new \Exception('GROQ API Error'));

        $response = $this->postJson('/api/chat/threads/message', [
            'thread_id' => $thread->id,
            'message' => 'Hello'
        ]);

        $response->assertStatus(500)
                ->assertJson([
                    'success' => false,
                    'message' => 'Failed to send message: GROQ API Error'
                ]);
    }

    /**
     * Test getting thread messages
     */
    public function test_get_thread_messages(): void
    {
        $thread = Thread::factory()->create();
        $messages = ThreadMessage::factory()->count(3)->create([
            'thread_id' => $thread->id
        ]);

        $response = $this->getJson("/api/chat/threads/{$thread->id}/messages");

        $response->assertStatus(200)
                ->assertJson([
                    'success' => true,
                    'data' => [
                        'thread_id' => $thread->id
                    ]
                ])
                ->assertJsonCount(3, 'data.messages');
    }

    /**
     * Test getting messages for non-existent thread
     */
    public function test_get_thread_messages_not_found(): void
    {
        $response = $this->getJson('/api/chat/threads/999/messages');

        $response->assertStatus(500)
                ->assertJson([
                    'success' => false,
                    'message' => 'Failed to get messages: No query results for model [App\Models\Thread] 999'
                ]);
    }

    /**
     * Test getting all threads
     */
    public function test_get_all_threads(): void
    {
        $threads = Thread::factory()->count(3)->create();

        $response = $this->getJson('/api/chat/threads');

        $response->assertStatus(200)
                ->assertJson([
                    'success' => true
                ])
                ->assertJsonCount(3, 'data');
    }

    /**
     * Test deleting a thread
     */
    public function test_delete_thread(): void
    {
        $thread = Thread::factory()->create();

        $response = $this->deleteJson("/api/chat/threads/{$thread->id}");

        $response->assertStatus(200)
                ->assertJson([
                    'success' => true,
                    'message' => 'Thread deleted successfully'
                ]);

        $this->assertDatabaseMissing('threads', ['id' => $thread->id]);
    }

    /**
     * Test deleting non-existent thread
     */
    public function test_delete_thread_not_found(): void
    {
        $response = $this->deleteJson('/api/chat/threads/999');

        $response->assertStatus(500)
                ->assertJson([
                    'success' => false,
                    'message' => 'Failed to delete thread: No query results for model [App\Models\Thread] 999'
                ]);
    }

    /**
     * Test chat frontend route
     */
    public function test_chat_frontend_route(): void
    {
        $response = $this->get('/chat');

        $response->assertStatus(200)
                ->assertViewIs('chat');
    }
}
