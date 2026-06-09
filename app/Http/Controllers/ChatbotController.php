<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreChatbotRequest;
use App\Http\Requests\UpdateChatbotRequest;
use App\Models\Chatbot;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ChatbotController extends Controller
{
    public function index(Request $request): Response
    {
        $chatbots = $request->user()
            ->chatbots()
            ->withCount('faqs')
            ->latest()
            ->get()
            ->map(fn (Chatbot $chatbot) => [
                'id' => $chatbot->id,
                'name' => $chatbot->name,
                'slug' => $chatbot->slug,
                'domain' => $chatbot->domain,
                'status' => $chatbot->is_active ? 'active' : 'draft',
                'faq_count' => $chatbot->faqs_count,
                'updated_at' => $chatbot->updated_at?->diffForHumans(),
            ])
            ->values()
            ->all();

        return Inertia::render('chatbots/index', [
            'chatbots' => $chatbots,
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('chatbots/create', [
            'chatbot' => [
                'name' => '',
                'domain' => '',
                'welcome_message' => '',
                'fallback_message' => '',
                'tone' => '',
                'instructions' => '',
                'company_context' => '',
                'faqs' => [
                    ['question' => '', 'answer' => ''],
                ],
            ],
        ]);
    }

    public function store(StoreChatbotRequest $request): RedirectResponse
    {
        $chatbot = $request->user()->chatbots()->create([
            'name' => $request->validated('name'),
            'domain' => $request->validated('domain'),
            'welcome_message' => $request->validated('welcome_message'),
            'fallback_message' => $request->validated('fallback_message'),
            'tone' => $request->validated('tone'),
            'instructions' => $request->validated('instructions'),
            'company_context' => $request->validated('company_context'),
            'is_active' => false,
        ]);

        $this->syncFaqs($chatbot, $request->validated('faqs', []));

        return to_route('chatbots.show', $chatbot);
    }

    public function show(Chatbot $chatbot): Response
    {
        $this->authorize('view', $chatbot);

        $chatbot->load(['faqs' => fn ($query) => $query->orderBy('sort_order')]);

        return Inertia::render('chatbots/show', [
            'chatbot' => [
                'id' => $chatbot->id,
                'name' => $chatbot->name,
                'slug' => $chatbot->slug,
                'domain' => $chatbot->domain,
                'status' => $chatbot->is_active ? 'active' : 'draft',
                'embed_script' => "<script src=\"https://cdn.ceddyai.test/widget.js\" data-chatbot=\"{$chatbot->embed_token}\"></script>",
                'welcome_message' => $chatbot->welcome_message,
                'fallback_message' => $chatbot->fallback_message,
                'tone' => $chatbot->tone,
                'instructions' => $chatbot->instructions,
                'company_context' => $this->stringifyCompanyContext($chatbot->company_context),
                'faq_count' => $chatbot->faqs->count(),
                'faqs' => $chatbot->faqs->map(fn ($faq) => [
                    'question' => $faq->question,
                    'answer' => $faq->answer,
                ])->values()->all(),
                'updated_at' => $chatbot->updated_at?->diffForHumans(),
            ],
        ]);
    }

    public function edit(Chatbot $chatbot): Response
    {
        $this->authorize('update', $chatbot);

        $chatbot->load(['faqs' => fn ($query) => $query->orderBy('sort_order')]);

        return Inertia::render('chatbots/edit', [
            'chatbot' => [
                'id' => $chatbot->id,
                'name' => $chatbot->name,
                'domain' => $chatbot->domain,
                'welcome_message' => $chatbot->welcome_message ?? '',
                'fallback_message' => $chatbot->fallback_message ?? '',
                'tone' => $chatbot->tone ?? '',
                'instructions' => $chatbot->instructions ?? '',
                'company_context' => $this->stringifyCompanyContext($chatbot->company_context),
                'status' => $chatbot->is_active ? 'active' : 'draft',
                'is_active' => $chatbot->is_active,
                'faqs' => $chatbot->faqs->map(fn ($faq) => [
                    'question' => $faq->question,
                    'answer' => $faq->answer,
                ])->values()->all() ?: [
                    ['question' => '', 'answer' => ''],
                ],
            ],
        ]);
    }

    public function update(UpdateChatbotRequest $request, Chatbot $chatbot): RedirectResponse
    {
        $this->authorize('update', $chatbot);

        $chatbot->update([
            'name' => $request->validated('name'),
            'domain' => $request->validated('domain'),
            'welcome_message' => $request->validated('welcome_message'),
            'fallback_message' => $request->validated('fallback_message'),
            'tone' => $request->validated('tone'),
            'instructions' => $request->validated('instructions'),
            'company_context' => $request->validated('company_context'),
            'is_active' => $request->boolean('is_active'),
        ]);

        $this->syncFaqs($chatbot, $request->validated('faqs', []));

        return to_route('chatbots.show', $chatbot);
    }

    private function syncFaqs(Chatbot $chatbot, array $faqs): void
    {
        $cleanFaqs = collect($faqs)
            ->filter(fn (array $faq) => $faq['question'] !== '' && $faq['answer'] !== '')
            ->values();

        $chatbot->faqs()->delete();

        $cleanFaqs->each(function (array $faq, int $index) use ($chatbot): void {
            $chatbot->faqs()->create([
                'question' => $faq['question'],
                'answer' => $faq['answer'],
                'sort_order' => $index,
                'is_active' => true,
            ]);
        });
    }

    private function stringifyCompanyContext(mixed $companyContext): string
    {
        if (is_array($companyContext)) {
            return json_encode($companyContext, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) ?: '';
        }

        return (string) ($companyContext ?? '');
    }
}
