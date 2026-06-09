<?php

namespace Tests\Feature\Database;

use App\Models\Chatbot;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class RuntimeSchemaTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_runtime_tables_exist_with_expected_columns(): void
    {
        $this->assertTrue(Schema::hasTable('chatbot_conversations'));
        $this->assertTrue(Schema::hasTable('chatbot_messages'));

        $this->assertTrue(Schema::hasColumns('chatbot_conversations', [
            'chatbot_id',
            'user_id',
            'visitor_token',
            'conversation_token',
            'origin_host',
            'status',
            'last_openai_response_id',
            'last_message_at',
        ]));

        $this->assertTrue(Schema::hasColumns('chatbot_messages', [
            'chatbot_conversation_id',
            'chatbot_id',
            'user_id',
            'role',
            'content',
            'provider',
            'provider_message_id',
            'input_tokens',
            'output_tokens',
            'metadata',
        ]));
    }

    public function test_chatbot_and_user_have_runtime_relationships(): void
    {
        $user = User::factory()->create();
        $chatbot = Chatbot::factory()->for($user)->create();

        $conversation = $chatbot->conversations()->create([
            'user_id' => $user->id,
            'visitor_token' => 'visitor-123',
            'origin_host' => $chatbot->domain,
            'status' => 'active',
        ]);

        $message = $conversation->messages()->create([
            'chatbot_id' => $chatbot->id,
            'user_id' => $user->id,
            'role' => 'user',
            'content' => 'Hello runtime',
        ]);

        $this->assertSame($chatbot->id, $conversation->chatbot->id);
        $this->assertSame($user->id, $conversation->user->id);
        $this->assertSame($message->id, $conversation->messages()->first()->id);
        $this->assertSame($message->id, $chatbot->messages()->first()->id);
    }
}
