<?php

namespace App\Support\Runtime;

use App\Models\Chatbot;
use App\Models\ChatbotUsageLog;

class UsageLogger
{
    public function recordSuccessfulReply(Chatbot $chatbot, bool $isNewConversation, int $inputTokens, int $outputTokens): void
    {
        $usageLog = ChatbotUsageLog::query()->firstOrCreate(
            [
                'chatbot_id' => $chatbot->id,
                'event_date' => now()->toDateString(),
            ],
            [
                'user_id' => $chatbot->user_id,
                'conversations_count' => 0,
                'messages_count' => 0,
                'tokens_in' => 0,
                'tokens_out' => 0,
                'estimated_cost' => 0,
            ],
        );

        $usageLog->conversations_count += $isNewConversation ? 1 : 0;
        $usageLog->messages_count += 1;
        $usageLog->tokens_in += $inputTokens;
        $usageLog->tokens_out += $outputTokens;
        $usageLog->save();
    }
}
