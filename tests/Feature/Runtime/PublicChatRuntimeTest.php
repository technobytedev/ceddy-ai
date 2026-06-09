<?php

namespace Tests\Feature\Runtime;

use App\Models\Chatbot;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class PublicChatRuntimeTest extends TestCase
{
    use RefreshDatabase;

    public function test_unknown_embed_token_returns_not_found(): void
    {
        $this->postJson('/api/public/chat', [
            'embed_token' => 'missing-embed-token',
            'visitor_token' => 'visitor-123',
            'origin_host' => 'support.example.com',
            'message' => 'Hello?',
        ])->assertNotFound();
    }

    public function test_domain_mismatch_returns_forbidden(): void
    {
        $owner = User::factory()->create();
        $chatbot = Chatbot::factory()->for($owner)->create([
            'domain' => 'support.example.com',
        ]);

        $this->postJson('/api/public/chat', [
            'embed_token' => $chatbot->embed_token,
            'visitor_token' => 'visitor-123',
            'origin_host' => 'sales.example.com',
            'message' => 'Can you help me?',
        ])->assertForbidden();
    }

    public function test_valid_request_creates_a_new_conversation_and_persists_messages(): void
    {
        Http::fake([
            'https://api.openai.com/v1/responses' => Http::response([
                'id' => 'resp_123',
                'output' => [
                    [
                        'type' => 'message',
                        'role' => 'assistant',
                        'content' => [
                            [
                                'type' => 'output_text',
                                'text' => 'We help businesses launch domain-specific AI assistants.',
                            ],
                        ],
                    ],
                ],
                'usage' => [
                    'input_tokens' => 120,
                    'output_tokens' => 24,
                ],
            ], 200),
        ]);

        $owner = User::factory()->create();
        $chatbot = Chatbot::factory()->for($owner)->create([
            'domain' => 'support.example.com',
            'instructions' => 'Answer from the provided chatbot knowledge only.',
            'company_context' => ['company' => 'Ceddy AI'],
        ]);

        $chatbot->faqs()->create([
            'question' => 'What do you do?',
            'answer' => 'We help businesses launch domain-specific AI assistants.',
            'sort_order' => 0,
        ]);

        $response = $this->postJson('/api/public/chat', [
            'embed_token' => $chatbot->embed_token,
            'visitor_token' => 'visitor-123',
            'origin_host' => 'support.example.com',
            'message' => 'What do you do?',
        ]);

        $response->assertOk()
            ->assertJsonPath('reply.role', 'assistant')
            ->assertJsonPath('reply.content', 'We help businesses launch domain-specific AI assistants.')
            ->assertJsonStructure([
                'conversation_token',
                'visitor_token',
                'reply' => ['role', 'content'],
            ]);

        $this->assertDatabaseHas('chatbot_conversations', [
            'chatbot_id' => $chatbot->id,
            'user_id' => $owner->id,
            'visitor_token' => 'visitor-123',
            'origin_host' => 'support.example.com',
            'status' => 'active',
            'last_openai_response_id' => 'resp_123',
        ]);

        $conversationId = \DB::table('chatbot_conversations')->value('id');

        $this->assertDatabaseHas('chatbot_messages', [
            'chatbot_conversation_id' => $conversationId,
            'chatbot_id' => $chatbot->id,
            'user_id' => $owner->id,
            'role' => 'user',
            'content' => 'What do you do?',
        ]);

        $this->assertDatabaseHas('chatbot_messages', [
            'chatbot_conversation_id' => $conversationId,
            'chatbot_id' => $chatbot->id,
            'user_id' => $owner->id,
            'role' => 'assistant',
            'content' => 'We help businesses launch domain-specific AI assistants.',
            'provider' => 'openai',
            'provider_message_id' => 'resp_123',
        ]);

        $this->assertDatabaseHas('chatbot_usage_logs', [
            'chatbot_id' => $chatbot->id,
            'user_id' => $owner->id,
            'event_date' => now()->toDateString(),
            'conversations_count' => 1,
            'messages_count' => 1,
            'tokens_in' => 120,
            'tokens_out' => 24,
        ]);
    }

    public function test_follow_up_request_continues_the_existing_conversation(): void
    {
        Http::fake([
            'https://api.openai.com/v1/responses' => Http::response([
                'id' => 'resp_456',
                'output' => [
                    [
                        'type' => 'message',
                        'role' => 'assistant',
                        'content' => [
                            [
                                'type' => 'output_text',
                                'text' => 'You create a chatbot, copy the embed script, and add it to your site.',
                            ],
                        ],
                    ],
                ],
                'usage' => [
                    'input_tokens' => 90,
                    'output_tokens' => 30,
                ],
            ], 200),
        ]);

        $owner = User::factory()->create();
        $chatbot = Chatbot::factory()->for($owner)->create([
            'domain' => 'support.example.com',
        ]);

        $conversationToken = 'conversation-token-123';

        \DB::table('chatbot_conversations')->insert([
            'chatbot_id' => $chatbot->id,
            'user_id' => $owner->id,
            'visitor_token' => 'visitor-123',
            'conversation_token' => $conversationToken,
            'origin_host' => 'support.example.com',
            'status' => 'active',
            'last_openai_response_id' => 'resp_older',
            'last_message_at' => now()->subMinute(),
            'created_at' => now()->subMinute(),
            'updated_at' => now()->subMinute(),
        ]);

        $response = $this->postJson('/api/public/chat', [
            'embed_token' => $chatbot->embed_token,
            'visitor_token' => 'visitor-123',
            'conversation_token' => $conversationToken,
            'origin_host' => 'support.example.com',
            'message' => 'How do I get started?',
        ]);

        $response->assertOk()
            ->assertJsonPath('conversation_token', $conversationToken)
            ->assertJsonPath('reply.content', 'You create a chatbot, copy the embed script, and add it to your site.');

        $this->assertDatabaseHas('chatbot_conversations', [
            'chatbot_id' => $chatbot->id,
            'conversation_token' => $conversationToken,
            'last_openai_response_id' => 'resp_456',
        ]);

        $this->assertDatabaseHas('chatbot_messages', [
            'role' => 'user',
            'content' => 'How do I get started?',
        ]);

        $this->assertDatabaseHas('chatbot_messages', [
            'role' => 'assistant',
            'content' => 'You create a chatbot, copy the embed script, and add it to your site.',
        ]);

        $this->assertDatabaseHas('chatbot_usage_logs', [
            'chatbot_id' => $chatbot->id,
            'user_id' => $owner->id,
            'event_date' => now()->toDateString(),
            'conversations_count' => 0,
            'messages_count' => 1,
            'tokens_in' => 90,
            'tokens_out' => 30,
        ]);
    }

    public function test_openai_failure_returns_bad_gateway_and_does_not_persist_an_assistant_message(): void
    {
        Http::fake([
            'https://api.openai.com/v1/responses' => Http::response([
                'error' => ['message' => 'Upstream unavailable'],
            ], 500),
        ]);

        $owner = User::factory()->create();
        $chatbot = Chatbot::factory()->for($owner)->create([
            'domain' => 'support.example.com',
        ]);

        $response = $this->postJson('/api/public/chat', [
            'embed_token' => $chatbot->embed_token,
            'visitor_token' => 'visitor-123',
            'origin_host' => 'support.example.com',
            'message' => 'Is anyone there?',
        ]);

        $response->assertStatus(502)
            ->assertJsonPath('message', 'Assistant unavailable right now.');

        $this->assertDatabaseHas('chatbot_messages', [
            'chatbot_id' => $chatbot->id,
            'role' => 'user',
            'content' => 'Is anyone there?',
        ]);

        $this->assertDatabaseMissing('chatbot_messages', [
            'chatbot_id' => $chatbot->id,
            'role' => 'assistant',
            'content' => 'Is anyone there?',
        ]);

        $this->assertDatabaseMissing('chatbot_usage_logs', [
            'chatbot_id' => $chatbot->id,
            'user_id' => $owner->id,
            'event_date' => now()->toDateString(),
        ]);
    }

    public function test_openai_request_contains_chatbot_context_and_previous_response_id(): void
    {
        Http::fake([
            'https://api.openai.com/v1/responses' => Http::response([
                'id' => 'resp_789',
                'output' => [
                    [
                        'type' => 'message',
                        'role' => 'assistant',
                        'content' => [
                            [
                                'type' => 'output_text',
                                'text' => 'Context-aware reply.',
                            ],
                        ],
                    ],
                ],
                'usage' => [
                    'input_tokens' => 50,
                    'output_tokens' => 20,
                ],
            ], 200),
        ]);

        $owner = User::factory()->create();
        $chatbot = Chatbot::factory()->for($owner)->create([
            'domain' => 'support.example.com',
            'instructions' => 'Stay concise.',
            'tone' => 'Friendly',
            'welcome_message' => 'Hi there',
            'fallback_message' => 'Please contact support.',
            'company_context' => ['company' => 'Ceddy AI'],
        ]);

        $chatbot->faqs()->create([
            'question' => 'Can one email create multiple bots?',
            'answer' => 'Yes, one email can create unlimited chatbots.',
            'sort_order' => 0,
        ]);

        \DB::table('chatbot_conversations')->insert([
            'chatbot_id' => $chatbot->id,
            'user_id' => $owner->id,
            'visitor_token' => 'visitor-123',
            'conversation_token' => 'conversation-token-xyz',
            'origin_host' => 'support.example.com',
            'status' => 'active',
            'last_openai_response_id' => 'resp_previous',
            'last_message_at' => now()->subMinute(),
            'created_at' => now()->subMinute(),
            'updated_at' => now()->subMinute(),
        ]);

        $this->postJson('/api/public/chat', [
            'embed_token' => $chatbot->embed_token,
            'visitor_token' => 'visitor-123',
            'conversation_token' => 'conversation-token-xyz',
            'origin_host' => 'support.example.com',
            'message' => 'Can one email create multiple bots?',
        ])->assertOk();

        Http::assertSent(function ($request) {
            $payload = $request->data();

            return $request->url() === 'https://api.openai.com/v1/responses'
                && $payload['previous_response_id'] === 'resp_previous'
                && str_contains($payload['instructions'], 'Stay concise.')
                && str_contains($payload['instructions'], 'Friendly')
                && str_contains($payload['instructions'], 'Please contact support.')
                && str_contains($payload['instructions'], 'Ceddy AI')
                && str_contains($payload['instructions'], 'Can one email create multiple bots?')
                && $payload['input'] === 'Can one email create multiple bots?';
        });
    }
}
