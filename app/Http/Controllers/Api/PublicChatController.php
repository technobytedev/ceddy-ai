<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\PublicChatRequest;
use App\Models\Chatbot;
use App\Support\Runtime\ConversationManager;
use App\Support\Runtime\DomainValidator;
use App\Support\Runtime\OpenAiChatRuntime;
use App\Support\Runtime\UsageLogger;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\JsonResponse;
use RuntimeException;

class PublicChatController extends Controller
{
    public function __construct(
        private readonly DomainValidator $domainValidator,
        private readonly ConversationManager $conversationManager,
        private readonly OpenAiChatRuntime $openAiChatRuntime,
        private readonly UsageLogger $usageLogger,
    ) {}

    public function store(PublicChatRequest $request): JsonResponse
    {
        $chatbot = Chatbot::query()
            ->with('faqs')
            ->where('embed_token', $request->validated('embed_token'))
            ->first();

        if ($chatbot === null) {
            return response()->json(['message' => 'Chatbot not found.'], 404);
        }

        if (! $this->domainValidator->matches($chatbot, $request->validated('origin_host'))) {
            return response()->json(['message' => 'This chatbot is not available for this domain.'], 403);
        }

        $isNewConversation = blank($request->validated('conversation_token'));

        try {
            $conversation = $this->conversationManager->resolve(
                chatbot: $chatbot,
                visitorToken: $request->validated('visitor_token'),
                conversationToken: $request->validated('conversation_token'),
                originHost: $request->validated('origin_host'),
            );
        } catch (ModelNotFoundException) {
            return response()->json(['message' => 'Conversation not found.'], 404);
        }

        $userMessage = $this->conversationManager->storeUserMessage(
            conversation: $conversation,
            message: $request->validated('message'),
        );

        try {
            $reply = $this->openAiChatRuntime->reply(
                chatbot: $chatbot,
                conversation: $conversation,
                latestMessage: $userMessage->content,
            );
        } catch (RuntimeException) {
            return response()->json([
                'message' => 'Assistant unavailable right now.',
            ], 502);
        }

        $assistantMessage = $this->conversationManager->storeAssistantMessage(
            conversation: $conversation,
            reply: $reply,
        );

        $this->usageLogger->recordSuccessfulReply(
            chatbot: $chatbot,
            isNewConversation: $isNewConversation,
            inputTokens: $reply['input_tokens'],
            outputTokens: $reply['output_tokens'],
        );

        return response()->json([
            'conversation_token' => $conversation->conversation_token,
            'visitor_token' => $request->validated('visitor_token'),
            'reply' => [
                'role' => $assistantMessage->role,
                'content' => $assistantMessage->content,
            ],
        ]);
    }
}
