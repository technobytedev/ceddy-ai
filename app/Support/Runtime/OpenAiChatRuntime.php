<?php

namespace App\Support\Runtime;

use App\Models\Chatbot;
use App\Models\ChatbotConversation;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class OpenAiChatRuntime
{
    /**
     * @return array{content:string,response_id:string,input_tokens:int,output_tokens:int}
     */
    public function reply(Chatbot $chatbot, ChatbotConversation $conversation, string $latestMessage): array
    {
        try {
            $response = Http::baseUrl(config('services.openai.base_url'))
                ->withToken(config('services.openai.key'))
                ->acceptJson()
                ->timeout(config('services.openai.timeout'))
                ->post('responses', [
                    'model' => $chatbot->model ?: config('services.openai.model'),
                    'instructions' => $this->instructions($chatbot),
                    'input' => $latestMessage,
                    'previous_response_id' => $conversation->last_openai_response_id,
                    'max_output_tokens' => config('services.openai.max_output_tokens'),
                    'temperature' => config('services.openai.temperature'),
                    'metadata' => [
                        'chatbot_id' => (string) $chatbot->id,
                        'conversation_token' => $conversation->conversation_token,
                    ],
                ]);

            $response->throw();
        } catch (ConnectionException|RequestException $exception) {
            throw new RuntimeException('OpenAI request failed.', previous: $exception);
        }

        $payload = $response->json();
        $content = data_get($payload, 'output.0.content.0.text');

        if (! is_string($content) || trim($content) === '') {
            throw new RuntimeException('OpenAI returned an empty assistant message.');
        }

        return [
            'content' => $content,
            'response_id' => (string) data_get($payload, 'id'),
            'input_tokens' => (int) data_get($payload, 'usage.input_tokens', 0),
            'output_tokens' => (int) data_get($payload, 'usage.output_tokens', 0),
        ];
    }

    private function instructions(Chatbot $chatbot): string
    {
        $faqBlock = $chatbot->faqs
            ->sortBy('sort_order')
            ->map(fn ($faq) => "- Q: {$faq->question}\n  A: {$faq->answer}")
            ->implode("\n");

        $companyContext = is_array($chatbot->company_context)
            ? json_encode($chatbot->company_context, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES)
            : (string) ($chatbot->company_context ?? '');

        return trim(implode("\n\n", array_filter([
            "You are the assistant for {$chatbot->name}.",
            $chatbot->instructions,
            $chatbot->tone ? "Tone: {$chatbot->tone}" : null,
            $chatbot->welcome_message ? "Welcome message: {$chatbot->welcome_message}" : null,
            $chatbot->fallback_message ? "Fallback message: {$chatbot->fallback_message}" : null,
            $companyContext !== '' ? "Company context:\n{$companyContext}" : null,
            $faqBlock !== '' ? "FAQ knowledge:\n{$faqBlock}" : null,
        ])));
    }
}
