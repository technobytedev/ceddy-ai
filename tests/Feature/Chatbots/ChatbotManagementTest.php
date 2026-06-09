<?php

namespace Tests\Feature\Chatbots;

use App\Models\Chatbot;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ChatbotManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    public function test_authenticated_user_can_create_a_chatbot_with_faqs(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post(route('chatbots.store'), [
            'name' => 'Customer Support Bot',
            'domain' => 'support.example.com',
            'welcome_message' => 'Hello there',
            'fallback_message' => 'Please contact support.',
            'tone' => 'Friendly',
            'instructions' => 'Answer from the saved FAQs.',
            'company_context' => 'We build AI agents.',
            'faqs' => [
                ['question' => 'What do you do?', 'answer' => 'We build AI agents.'],
                ['question' => 'How do I start?', 'answer' => 'Create a chatbot and copy the embed script.'],
                ['question' => '', 'answer' => ''],
            ],
        ]);

        $chatbot = Chatbot::query()->where('user_id', $user->id)->first();

        $this->assertNotNull($chatbot);
        $response->assertRedirect(route('chatbots.show', $chatbot));
        $this->assertSame('Customer Support Bot', $chatbot->name);
        $this->assertSame('support.example.com', $chatbot->domain);
        $this->assertSame('Hello there', $chatbot->welcome_message);
        $this->assertSame('Please contact support.', $chatbot->fallback_message);
        $this->assertSame('Friendly', $chatbot->tone);
        $this->assertSame('Answer from the saved FAQs.', $chatbot->instructions);
        $this->assertSame('We build AI agents.', $chatbot->company_context);
        $this->assertFalse($chatbot->is_active);
        $this->assertCount(2, $chatbot->faqs);
        $this->assertSame([
            ['What do you do?', 'We build AI agents.'],
            ['How do I start?', 'Create a chatbot and copy the embed script.'],
        ], $chatbot->faqs()->orderBy('sort_order')->get(['question', 'answer'])->map(fn ($faq) => [$faq->question, $faq->answer])->all());
    }

    public function test_authenticated_user_can_update_their_chatbot_and_replace_faqs(): void
    {
        $user = User::factory()->create();
        $chatbot = Chatbot::factory()->for($user)->create([
            'name' => 'Original Bot',
            'slug' => 'original-bot',
            'domain' => 'old.example.com',
            'is_active' => false,
        ]);

        $chatbot->faqs()->createMany([
            ['question' => 'Old question', 'answer' => 'Old answer', 'sort_order' => 0],
            ['question' => 'Another old question', 'answer' => 'Another old answer', 'sort_order' => 1],
        ]);

        $response = $this->actingAs($user)->put(route('chatbots.update', $chatbot), [
            'name' => 'Updated Bot',
            'domain' => 'new.example.com',
            'welcome_message' => 'Updated hello',
            'fallback_message' => 'Updated fallback',
            'tone' => 'Helpful',
            'instructions' => 'Only answer from current content.',
            'company_context' => 'Updated context',
            'is_active' => true,
            'faqs' => [
                ['question' => 'New first question', 'answer' => 'New first answer'],
                ['question' => 'New second question', 'answer' => 'New second answer'],
            ],
        ]);

        $response->assertRedirect(route('chatbots.show', $chatbot));

        $chatbot = $chatbot->fresh()->load('faqs');

        $this->assertSame('Updated Bot', $chatbot->name);
        $this->assertSame('new.example.com', $chatbot->domain);
        $this->assertSame('Updated hello', $chatbot->welcome_message);
        $this->assertSame('Updated fallback', $chatbot->fallback_message);
        $this->assertSame('Helpful', $chatbot->tone);
        $this->assertSame('Only answer from current content.', $chatbot->instructions);
        $this->assertSame('Updated context', $chatbot->company_context);
        $this->assertTrue($chatbot->is_active);
        $this->assertCount(2, $chatbot->faqs);
        $this->assertSame([
            ['New first question', 'New first answer'],
            ['New second question', 'New second answer'],
        ], $chatbot->faqs()->orderBy('sort_order')->get(['question', 'answer'])->map(fn ($faq) => [$faq->question, $faq->answer])->all());
    }

    public function test_user_can_view_and_edit_their_own_chatbot(): void
    {
        $owner = User::factory()->create();
        $chatbot = Chatbot::factory()->for($owner)->create([
            'name' => 'Owner Support Bot',
            'domain' => 'owner.example.com',
        ]);

        $this->actingAs($owner)->get(route('chatbots.show', $chatbot))
            ->assertOk()
            ->assertSee('Owner Support Bot')
            ->assertSee('owner.example.com');

        $this->actingAs($owner)->get(route('chatbots.edit', $chatbot))
            ->assertOk()
            ->assertSee('Owner Support Bot')
            ->assertSee('owner.example.com');
    }

    public function test_user_cannot_view_or_edit_another_users_chatbot(): void
    {
        $owner = User::factory()->create();
        $intruder = User::factory()->create();
        $chatbot = Chatbot::factory()->for($owner)->create();
        $chatbot->faqs()->create([
            'question' => 'Original question',
            'answer' => 'Original answer',
            'sort_order' => 0,
        ]);
        $originalName = $chatbot->name;
        $originalDomain = $chatbot->domain;
        $originalFaqs = $chatbot->faqs()->orderBy('sort_order')->get(['question', 'answer'])->map(
            fn ($faq) => [$faq->question, $faq->answer]
        )->all();

        $this->actingAs($intruder)->get(route('chatbots.show', $chatbot))->assertForbidden();
        $this->actingAs($intruder)->get(route('chatbots.edit', $chatbot))->assertForbidden();
        $this->actingAs($intruder)->put(route('chatbots.update', $chatbot), [
            'name' => 'Intruder Update',
            'domain' => 'hijack.example.com',
            'faqs' => [],
        ])->assertForbidden();

        $chatbot->refresh();

        $this->assertSame($originalName, $chatbot->name);
        $this->assertSame($originalDomain, $chatbot->domain);
        $this->assertSame(
            $originalFaqs,
            $chatbot->faqs()->orderBy('sort_order')->get(['question', 'answer'])->map(
                fn ($faq) => [$faq->question, $faq->answer]
            )->all()
        );
    }

    public function test_chatbots_index_only_shows_the_authenticated_users_chatbots(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();

        $owned = Chatbot::factory()->for($user)->create(['name' => 'Owned Bot']);
        $foreign = Chatbot::factory()->for($otherUser)->create(['name' => 'Foreign Bot']);

        $response = $this->actingAs($user)->get(route('chatbots.index'));

        $response->assertOk();
        $response->assertSee('Owned Bot');
        $response->assertDontSee('Foreign Bot');
    }
}
