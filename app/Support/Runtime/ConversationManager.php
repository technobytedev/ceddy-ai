<?php

namespace App\Support\Runtime;

use App\Models\Chatbot;
use App\Models\ChatbotConversation;
use App\Models\ChatbotMessage;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Collection;

class ConversationManager
{
    public function resolve(Chatbot $chatbot, string $visitorToken, ?string $conversationToken, string $originHost): ChatbotConversation
    {
        if (blank($conversationToken)) {
            return $chatbot->conversations()->create([
                'user_id' => $chatbot->user_id,
                'visitor_token' => $visitorToken,
                'origin_host' => $originHost,
                'status' => 'active',
                'last_message_at' => now(),
            ]);
        }

        $conversation = $chatbot->conversations()
            ->where('visitor_token', $visitorToken)
            ->where('conversation_token', $conversationToken)
            ->first();

        if ($conversation === null) {
            throw new ModelNotFoundException();
        }

        return $conversation;
    }

    public function storeUserMessage(ChatbotConversation $conversation, string $message): ChatbotMessage
    {
        return $this->storeMessage($conversation, [
            'role' => 'user',
            'content' => $message,
        ]);
    }

    public function storeAssistantMessage(ChatbotConversation $conversation, array $reply): ChatbotMessage
    {
        $message = $this->storeMessage($conversation, [
            'role' => 'assistant',
            'content' => $reply['content'],
            'provider' => 'openai',
            'provider_message_id' => $reply['response_id'],
            'input_tokens' => $reply['input_tokens'],
            'output_tokens' => $reply['output_tokens'],
            'metadata' => [
                'response_id' => $reply['response_id'],
            ],
        ]);

        $conversation->forceFill([
            'last_openai_response_id' => $reply['response_id'],
            'last_message_at' => now(),
        ])->save();

        return $message;
    }

    public function recentMessages(ChatbotConversation $conversation, int $limit = 12): Collection
    {
        return $conversation->messages()
            ->latest('id')
            ->limit($limit)
            ->get()
            ->reverse()
            ->values();
    }

    private function storeMessage(ChatbotConversation $conversation, array $attributes): ChatbotMessage
    {
        $conversation->forceFill([
            'last_message_at' => now(),
        ])->save();

        return $conversation->messages()->create([
            'chatbot_id' => $conversation->chatbot_id,
            'user_id' => $conversation->user_id,
            ...$attributes,
        ]);
    }
}
