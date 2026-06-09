<?php

namespace Tests\Feature\Database;

use App\Models\ChatbotUsageLog;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class ChatbotSchemaTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_users_table_includes_phase_one_metadata_with_defaults(): void
    {
        $userId = DB::table('users')->insertGetId([
            'name' => 'Schema Defaults User',
            'email' => 'schema-defaults@example.com',
            'password' => bcrypt('password'),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $user = DB::table('users')->where('id', $userId)->first();

        $this->assertTrue(
            Schema::hasColumns('users', ['role', 'status', 'last_login_at'])
        );

        $this->assertSame('user', $user->role);
        $this->assertSame('active', $user->status);
        $this->assertNull($user->last_login_at);
    }

    public function test_a_user_can_create_multiple_chatbots_with_unique_slugs_per_user(): void
    {
        $firstUser = User::factory()->create();
        $secondUser = User::factory()->create();

        $supportBot = $firstUser->chatbots()->create([
            'name' => 'Support Bot',
            'slug' => 'support-bot',
            'domain' => 'support.example.com',
        ]);

        $salesBot = $firstUser->chatbots()->create([
            'name' => 'Sales Bot',
            'slug' => 'sales-bot',
            'domain' => 'sales.example.com',
        ]);

        $otherUserBot = $secondUser->chatbots()->create([
            'name' => 'Support Bot',
            'slug' => 'support-bot',
            'domain' => 'support.other-example.com',
        ]);

        $this->assertTrue($supportBot->is($firstUser->chatbots()->where('slug', 'support-bot')->first()));
        $this->assertTrue($salesBot->is($firstUser->chatbots()->where('slug', 'sales-bot')->first()));
        $this->assertTrue($otherUserBot->is($secondUser->chatbots()->where('slug', 'support-bot')->first()));
        $this->assertNotEmpty($supportBot->embed_token);
        $this->assertNotEmpty($salesBot->embed_token);
        $this->assertNotEmpty($otherUserBot->embed_token);
        $this->assertNotSame($supportBot->embed_token, $salesBot->embed_token);
        $this->assertNotSame($supportBot->embed_token, $otherUserBot->embed_token);

        $this->assertCount(2, $firstUser->fresh()->chatbots);
        $this->assertCount(1, $secondUser->fresh()->chatbots);
    }

    public function test_duplicate_chatbot_slugs_for_the_same_user_are_rejected(): void
    {
        $user = User::factory()->create();

        $user->chatbots()->create([
            'name' => 'Support Bot',
            'slug' => 'support-bot',
            'domain' => 'support.example.com',
        ]);

        $this->expectException(QueryException::class);

        $user->chatbots()->create([
            'name' => 'Another Support Bot',
            'slug' => 'support-bot',
            'domain' => 'support-2.example.com',
        ]);
    }

    public function test_chatbot_faq_rows_can_be_retrieved_in_sort_order(): void
    {
        $chatbot = User::factory()
            ->create()
            ->chatbots()
            ->create([
                'name' => 'Support Bot',
                'slug' => 'support-bot',
                'domain' => 'support.example.com',
            ]);

        $chatbot->faqs()->create([
            'question' => 'Second question',
            'answer' => 'Second answer',
            'sort_order' => 2,
        ]);

        $chatbot->faqs()->create([
            'question' => 'First question',
            'answer' => 'First answer',
            'sort_order' => 1,
        ]);

        $this->assertSame(
            ['First question', 'Second question'],
            $chatbot->faqs()->orderBy('sort_order')->pluck('question')->all()
        );
    }

    public function test_chatbot_usage_rollups_can_be_stored_and_queried_by_day(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();

        $chatbot = $user->chatbots()->create([
            'name' => 'Usage Bot',
            'slug' => 'usage-bot',
            'domain' => 'usage.example.com',
        ]);

        $chatbot->usageLogs()->create([
            'user_id' => $otherUser->id,
            'event_date' => '2026-06-06',
            'conversations_count' => 3,
            'messages_count' => 12,
            'tokens_in' => 450,
            'tokens_out' => 600,
            'estimated_cost' => '1.2345',
        ]);

        ChatbotUsageLog::create([
            'chatbot_id' => $chatbot->id,
            'event_date' => '2026-06-07',
            'conversations_count' => 1,
            'messages_count' => 4,
            'tokens_in' => 150,
            'tokens_out' => 200,
            'estimated_cost' => '0.4567',
        ]);

        $usageLogWithMismatchedUser = $chatbot->usageLogs()
            ->whereDate('event_date', '2026-06-06')
            ->first();

        $usageLogWithoutUser = $chatbot->usageLogs()
            ->whereDate('event_date', '2026-06-07')
            ->first();

        $this->assertNotNull($usageLogWithMismatchedUser);
        $this->assertTrue($chatbot->is($usageLogWithMismatchedUser->chatbot));
        $this->assertTrue($user->is($usageLogWithMismatchedUser->user));
        $this->assertSame($user->id, $usageLogWithMismatchedUser->user_id);
        $this->assertSame(3, $usageLogWithMismatchedUser->conversations_count);
        $this->assertSame(12, $usageLogWithMismatchedUser->messages_count);
        $this->assertSame(450, $usageLogWithMismatchedUser->tokens_in);
        $this->assertSame(600, $usageLogWithMismatchedUser->tokens_out);
        $this->assertSame('1.2345', $usageLogWithMismatchedUser->estimated_cost);
        $this->assertSame('2026-06-06', $usageLogWithMismatchedUser->event_date->toDateString());

        $this->assertNotNull($usageLogWithoutUser);
        $this->assertTrue($chatbot->is($usageLogWithoutUser->chatbot));
        $this->assertTrue($user->is($usageLogWithoutUser->user));
        $this->assertSame($user->id, $usageLogWithoutUser->user_id);
        $this->assertSame(1, $usageLogWithoutUser->conversations_count);
        $this->assertSame(4, $usageLogWithoutUser->messages_count);
        $this->assertSame(150, $usageLogWithoutUser->tokens_in);
        $this->assertSame(200, $usageLogWithoutUser->tokens_out);
        $this->assertSame('0.4567', $usageLogWithoutUser->estimated_cost);
        $this->assertSame('2026-06-07', $usageLogWithoutUser->event_date->toDateString());
    }

    public function test_reassigning_a_chatbot_usage_log_updates_the_stored_user_ownership(): void
    {
        $firstUser = User::factory()->create();
        $secondUser = User::factory()->create();

        $firstChatbot = $firstUser->chatbots()->create([
            'name' => 'First Usage Bot',
            'slug' => 'first-usage-bot',
            'domain' => 'first-usage.example.com',
        ]);

        $secondChatbot = $secondUser->chatbots()->create([
            'name' => 'Second Usage Bot',
            'slug' => 'second-usage-bot',
            'domain' => 'second-usage.example.com',
        ]);

        $usageLog = ChatbotUsageLog::create([
            'chatbot_id' => $firstChatbot->id,
            'event_date' => '2026-06-08',
            'conversations_count' => 2,
            'messages_count' => 8,
            'tokens_in' => 320,
            'tokens_out' => 410,
            'estimated_cost' => '0.7890',
        ]);

        $usageLog->update([
            'chatbot_id' => $secondChatbot->id,
        ]);

        $usageLog = $usageLog->fresh();

        $this->assertNotNull($usageLog);
        $this->assertSame($secondChatbot->id, $usageLog->chatbot_id);
        $this->assertSame($secondUser->id, $usageLog->user_id);
        $this->assertTrue($secondChatbot->is($usageLog->chatbot));
        $this->assertTrue($secondUser->is($usageLog->user));
    }

    public function test_an_existing_chatbot_owner_cannot_be_reassigned(): void
    {
        $firstUser = User::factory()->create();
        $secondUser = User::factory()->create();

        $chatbot = $firstUser->chatbots()->create([
            'name' => 'Locked Ownership Bot',
            'slug' => 'locked-ownership-bot',
            'domain' => 'locked-ownership.example.com',
        ]);

        $chatbot->update([
            'user_id' => $secondUser->id,
        ]);

        $chatbot = $chatbot->fresh();

        $this->assertNotNull($chatbot);
        $this->assertSame($firstUser->id, $chatbot->user_id);
        $this->assertTrue($firstUser->is($chatbot->user));
    }
}
