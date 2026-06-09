<?php

namespace Tests\Unit\Runtime;

use App\Models\Chatbot;
use App\Models\User;
use App\Support\Runtime\UsageLogger;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UsageLoggerTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_creates_or_updates_the_daily_usage_rollup(): void
    {
        $user = User::factory()->create();
        $chatbot = Chatbot::factory()->for($user)->create();

        $logger = new UsageLogger();

        $logger->recordSuccessfulReply($chatbot, true, 120, 24);
        $logger->recordSuccessfulReply($chatbot, false, 90, 30);

        $usageLog = $chatbot->usageLogs()->whereDate('event_date', now())->first();

        $this->assertNotNull($usageLog);
        $this->assertSame(1, $usageLog->conversations_count);
        $this->assertSame(2, $usageLog->messages_count);
        $this->assertSame(210, $usageLog->tokens_in);
        $this->assertSame(54, $usageLog->tokens_out);
        $this->assertSame('0.0000', (string) $usageLog->estimated_cost);
    }
}
