# Real Chatbot Management Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Turn the current user chatbot preview flow into a real persisted CRUD slice with owner-scoped list, create, edit, and details pages backed by the database.

**Architecture:** Add a dedicated `ChatbotController`, form requests, and policy for owner-scoped chatbot management. Reuse the existing Inertia pages by converting the create and edit previews into real forms, replacing preview data on the list and details pages with database props, and persisting FAQs with a replace-on-save strategy.

**Tech Stack:** Laravel 13, Inertia.js v3, React 19, TypeScript, Wayfinder, PHPUnit 12, MySQL

---

## File Structure

### Existing files to modify

- `routes/web.php`
- `app/Models/Chatbot.php`
- `resources/js/pages/chatbots/index.tsx`
- `resources/js/pages/chatbots/create.tsx`
- `resources/js/pages/chatbots/edit.tsx`
- `resources/js/pages/chatbots/show.tsx`
- `resources/js/pages/chatbots/preview.tsx`
- `resources/js/components/app-sidebar.tsx`
- `resources/js/types/auth.ts`
- `tests/Feature/Preview/PortalPreviewRoutesTest.php`

### New files to create

- `app/Http/Controllers/ChatbotController.php`
- `app/Http/Requests/StoreChatbotRequest.php`
- `app/Http/Requests/UpdateChatbotRequest.php`
- `app/Policies/ChatbotPolicy.php`
- `resources/js/types/chatbots.ts`
- `tests/Feature/Chatbots/ChatbotManagementTest.php`

### Responsibility map

- `ChatbotController.php` owns owner-scoped list, create form, store, show, edit form, and update actions.
- `StoreChatbotRequest.php` and `UpdateChatbotRequest.php` validate form payloads and normalize FAQ rows.
- `ChatbotPolicy.php` restricts view and update access to the owning user.
- `Chatbot.php` handles slug generation and keeps ownership/embed token under backend control.
- `chatbots.ts` defines frontend prop and form row types for the real chatbot pages.
- `ChatbotManagementTest.php` verifies real create, view, update, FAQ persistence, and cross-user denial behavior.

## Task 1: Write failing feature tests for real chatbot management

**Files:**
- Create: `tests/Feature/Chatbots/ChatbotManagementTest.php`

- [ ] **Step 1: Add owner-scoped CRUD feature tests**

```php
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

        $response->assertRedirect(route('chatbots.show', $chatbot));
        $this->assertNotNull($chatbot);
        $this->assertSame('Customer Support Bot', $chatbot->name);
        $this->assertSame('support.example.com', $chatbot->domain);
        $this->assertFalse($chatbot->is_active);
        $this->assertCount(2, $chatbot->faqs);
        $this->assertSame(['What do you do?', 'How do I start?'], $chatbot->faqs()->orderBy('sort_order')->pluck('question')->all());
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
        $this->assertTrue($chatbot->is_active);
        $this->assertCount(2, $chatbot->faqs);
        $this->assertSame(['New first question', 'New second question'], $chatbot->faqs()->orderBy('sort_order')->pluck('question')->all());
    }

    public function test_user_cannot_view_or_edit_another_users_chatbot(): void
    {
        $owner = User::factory()->create();
        $intruder = User::factory()->create();
        $chatbot = Chatbot::factory()->for($owner)->create();

        $this->actingAs($intruder)->get(route('chatbots.show', $chatbot))->assertForbidden();
        $this->actingAs($intruder)->get(route('chatbots.edit', $chatbot))->assertForbidden();
        $this->actingAs($intruder)->put(route('chatbots.update', $chatbot), [
            'name' => 'Intruder Update',
            'domain' => 'hijack.example.com',
            'faqs' => [],
        ])->assertForbidden();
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
```

- [ ] **Step 2: Run the new feature tests to verify they fail**

Run: `php artisan test tests/Feature/Chatbots/ChatbotManagementTest.php`

Expected: FAIL because `chatbots.store`, `chatbots.update`, policy protection, and real page/query behavior do not exist yet.

## Task 2: Add policy, requests, and controller for owner-scoped CRUD

**Files:**
- Create: `app/Http/Controllers/ChatbotController.php`
- Create: `app/Http/Requests/StoreChatbotRequest.php`
- Create: `app/Http/Requests/UpdateChatbotRequest.php`
- Create: `app/Policies/ChatbotPolicy.php`

- [ ] **Step 1: Create the chatbot policy**

```php
<?php

namespace App\Policies;

use App\Models\Chatbot;
use App\Models\User;

class ChatbotPolicy
{
    public function view(User $user, Chatbot $chatbot): bool
    {
        return $user->id === $chatbot->user_id;
    }

    public function update(User $user, Chatbot $chatbot): bool
    {
        return $user->id === $chatbot->user_id;
    }
}
```

- [ ] **Step 2: Create the store request**

```php
<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreChatbotRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'domain' => ['required', 'string', 'max:255'],
            'welcome_message' => ['nullable', 'string'],
            'fallback_message' => ['nullable', 'string'],
            'tone' => ['nullable', 'string', 'max:255'],
            'instructions' => ['nullable', 'string'],
            'company_context' => ['nullable', 'string'],
            'faqs' => ['array'],
            'faqs.*.question' => ['nullable', 'string', 'max:255'],
            'faqs.*.answer' => ['nullable', 'string'],
        ];
    }
}
```

- [ ] **Step 3: Create the update request**

```php
<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateChatbotRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'domain' => ['required', 'string', 'max:255'],
            'welcome_message' => ['nullable', 'string'],
            'fallback_message' => ['nullable', 'string'],
            'tone' => ['nullable', 'string', 'max:255'],
            'instructions' => ['nullable', 'string'],
            'company_context' => ['nullable', 'string'],
            'is_active' => ['sometimes', 'boolean'],
            'faqs' => ['array'],
            'faqs.*.question' => ['nullable', 'string', 'max:255'],
            'faqs.*.answer' => ['nullable', 'string'],
        ];
    }
}
```

- [ ] **Step 4: Create the controller with owner-scoped read and write methods**

```php
<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreChatbotRequest;
use App\Http\Requests\UpdateChatbotRequest;
use App\Models\Chatbot;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class ChatbotController extends Controller
{
    public function index(): Response
    {
        $chatbots = request()->user()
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
            ]);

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

        $chatbot->load('faqs');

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
                'company_context' => $chatbot->company_context,
                'faq_count' => $chatbot->faqs->count(),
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
                'company_context' => is_array($chatbot->company_context)
                    ? json_encode($chatbot->company_context, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES)
                    : ($chatbot->company_context ?? ''),
                'status' => $chatbot->is_active ? 'active' : 'draft',
                'is_active' => $chatbot->is_active,
                'faqs' => $chatbot->faqs->map(fn ($faq) => [
                    'question' => $faq->question,
                    'answer' => $faq->answer,
                ])->values()->all(),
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
            ->map(fn (array $faq) => [
                'question' => trim((string) ($faq['question'] ?? '')),
                'answer' => trim((string) ($faq['answer'] ?? '')),
            ])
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
}
```

- [ ] **Step 5: Run the chatbot management tests again**

Run: `php artisan test tests/Feature/Chatbots/ChatbotManagementTest.php`

Expected: FAIL because the routes, policy registration, and model slug behavior are not wired yet.

## Task 3: Wire policy registration, real routes, and slug behavior

**Files:**
- Modify: `routes/web.php`
- Modify: `app/Models/Chatbot.php`

- [ ] **Step 1: Replace preview-only user chatbot routes with controller-backed routes**

```php
use App\Http\Controllers\ChatbotController;

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('chatbots', [ChatbotController::class, 'index'])->name('chatbots.index');
    Route::get('chatbots/create', [ChatbotController::class, 'create'])->name('chatbots.create');
    Route::post('chatbots', [ChatbotController::class, 'store'])->name('chatbots.store');
    Route::get('chatbots/{chatbot}', [ChatbotController::class, 'show'])->name('chatbots.show');
    Route::get('chatbots/{chatbot}/edit', [ChatbotController::class, 'edit'])->name('chatbots.edit');
    Route::put('chatbots/{chatbot}', [ChatbotController::class, 'update'])->name('chatbots.update');

    Route::get('chatbots/{chatbot}/preview', fn (string $chatbot) => Inertia::render('chatbots/preview', [
        'preview' => PreviewData::widgetPreview($chatbot),
    ]))->name('chatbots.preview');
});
```

- [ ] **Step 2: Add server-side slug generation and uniqueness to `Chatbot`**

```php
protected static function booted(): void
{
    static::creating(function (self $chatbot): void {
        if (blank($chatbot->slug)) {
            $chatbot->slug = self::generateUniqueSlug(
                userId: $chatbot->user_id,
                name: $chatbot->name,
            );
        }

        if (blank($chatbot->embed_token)) {
            do {
                $embedToken = Str::random(40);
            } while (self::query()->where('embed_token', $embedToken)->exists());

            $chatbot->embed_token = $embedToken;
        }
    });

    static::updating(function (self $chatbot): void {
        if ($chatbot->isDirty('name')) {
            $chatbot->slug = self::generateUniqueSlug(
                userId: $chatbot->user_id,
                name: $chatbot->name,
                ignoreId: $chatbot->id,
            );
        }
    });

    static::saving(function (self $chatbot): void {
        if ($chatbot->exists && $chatbot->isDirty('user_id')) {
            $chatbot->user_id = $chatbot->getOriginal('user_id');
        }
    });
}

private static function generateUniqueSlug(int $userId, string $name, ?int $ignoreId = null): string
{
    $base = Str::slug($name);
    $slug = $base;
    $suffix = 2;

    while (self::query()
        ->where('user_id', $userId)
        ->where('slug', $slug)
        ->when($ignoreId !== null, fn ($query) => $query->whereKeyNot($ignoreId))
        ->exists()) {
        $slug = "{$base}-{$suffix}";
        $suffix++;
    }

    return $slug;
}
```

- [ ] **Step 3: Run the chatbot management tests again**

Run: `php artisan test tests/Feature/Chatbots/ChatbotManagementTest.php`

Expected: FAIL because the frontend pages still render preview-only field blocks instead of real Inertia forms and because policy discovery/authorization still needs integration verification.

## Task 4: Add real frontend types and convert create/edit pages to Inertia forms

**Files:**
- Create: `resources/js/types/chatbots.ts`
- Modify: `resources/js/pages/chatbots/create.tsx`
- Modify: `resources/js/pages/chatbots/edit.tsx`

- [ ] **Step 1: Add chatbot frontend types**

```ts
export type ChatbotFaqInput = {
    question: string;
    answer: string;
};

export type ChatbotFormData = {
    id?: number;
    name: string;
    domain: string;
    welcome_message: string;
    fallback_message: string;
    tone: string;
    instructions: string;
    company_context: string;
    is_active?: boolean;
    status?: 'draft' | 'active';
    faqs: ChatbotFaqInput[];
};

export type ChatbotListItem = {
    id: number;
    name: string;
    slug: string;
    domain: string;
    status: 'draft' | 'active';
    faq_count: number;
    updated_at: string | null;
};
```

- [ ] **Step 2: Convert the create page into a real form**

```tsx
import { FormEvent } from 'react';
import { Head, useForm } from '@inertiajs/react';
import { Plus, Trash2 } from 'lucide-react';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { DemoRoleSwitcher } from '@/components/preview/demo-role-switcher';
import { PageHeader } from '@/components/preview/page-header';
import { create as chatbotsCreate, store as chatbotsStore } from '@/routes/chatbots';
import type { ChatbotFormData } from '@/types/chatbots';

export default function CreateChatbot({ chatbot }: { chatbot: ChatbotFormData }) {
    const form = useForm<ChatbotFormData>(chatbot);

    const submit = (event: FormEvent) => {
        event.preventDefault();
        form.post(chatbotsStore().url);
    };

    const addFaq = () => {
        form.setData('faqs', [...form.data.faqs, { question: '', answer: '' }]);
    };

    const updateFaq = (index: number, key: 'question' | 'answer', value: string) => {
        form.setData('faqs', form.data.faqs.map((faq, faqIndex) => (
            faqIndex === index ? { ...faq, [key]: value } : faq
        )));
    };

    const removeFaq = (index: number) => {
        form.setData('faqs', form.data.faqs.filter((_, faqIndex) => faqIndex !== index));
    };

    return (
        <>
            <Head title="Create Chatbot" />
            <form onSubmit={submit} className="flex flex-1 flex-col gap-6 p-4">
                {/* page header */}
                {/* inputs for all chatbot fields */}
                {/* repeatable FAQ rows */}
                <Button type="submit" disabled={form.processing}>Save Draft</Button>
            </form>
        </>
    );
}
```

- [ ] **Step 3: Convert the edit page into a real form**

```tsx
// mirror the create page structure
// submit with form.put(chatbotsUpdate(chatbot.id).url)
// include an active toggle checkbox bound to is_active
```

- [ ] **Step 4: Run the chatbot management tests again**

Run: `php artisan test tests/Feature/Chatbots/ChatbotManagementTest.php`

Expected: FAIL because the list/details pages and route helpers still expect preview props instead of real database-backed payloads.

## Task 5: Replace preview list/details pages with real chatbot props

**Files:**
- Modify: `resources/js/pages/chatbots/index.tsx`
- Modify: `resources/js/pages/chatbots/show.tsx`
- Modify: `resources/js/pages/chatbots/preview.tsx`
- Modify: `resources/js/components/app-sidebar.tsx`
- Modify: `resources/js/types/auth.ts`

- [ ] **Step 1: Update the list page to use real chatbot IDs and route helpers**

```tsx
import { Head, Link } from '@inertiajs/react';
import { Plus } from 'lucide-react';
import { DemoRoleSwitcher } from '@/components/preview/demo-role-switcher';
import { PageHeader } from '@/components/preview/page-header';
import { create as chatbotsCreate, edit as chatbotsEdit, index as chatbotsIndex, show as chatbotsShow } from '@/routes/chatbots';
import type { ChatbotListItem } from '@/types/chatbots';

export default function ChatbotsIndex({ chatbots }: { chatbots: ChatbotListItem[] }) {
    // same visual layout, but use numeric ids + real backend records
}
```

- [ ] **Step 2: Update the details page to render real chatbot props**

```tsx
type ChatbotDetail = {
    id: number;
    name: string;
    slug: string;
    domain: string;
    status: 'draft' | 'active';
    embed_script: string;
    welcome_message: string | null;
    fallback_message: string | null;
    tone: string | null;
    instructions: string | null;
    company_context: string | null;
    faq_count: number;
    updated_at: string | null;
};

// render detail cards from these saved values
// preview link should use chatbotsPreview(chatbot.id)
```

- [ ] **Step 3: Make the widget preview page accept either numeric ID or slug-backed backend payload**

```tsx
// the page already uses props.preview.chatbot.id
// keep that shape, but ensure route helper calls use the numeric id from the real record
```

- [ ] **Step 4: Keep the sidebar links pointing at the real chatbot routes**

```tsx
// no preview-query changes for the core user chatbot routes
// keep preview query only where demo mode still matters
```

- [ ] **Step 5: Run the chatbot management tests again**

Run: `php artisan test tests/Feature/Chatbots/ChatbotManagementTest.php`

Expected: PASS

## Task 6: Add preview-safe regression coverage and final verification

**Files:**
- Modify: `tests/Feature/Preview/PortalPreviewRoutesTest.php`
- Modify: `tests/Feature/DashboardTest.php`

- [ ] **Step 1: Keep preview smoke tests compatible with the real chatbot routes**

```php
// update any chatbot URL assertions if route model binding now expects numeric ids
// continue using withoutVite() in preview and dashboard tests
```

- [ ] **Step 2: Regenerate Wayfinder helpers**

Run: `php artisan wayfinder:generate --with-form --no-interaction`

Expected: `resources/js/routes/chatbots/index.ts` gains typed `store` and `update` helpers.

- [ ] **Step 3: Run the focused backend suite**

Run: `php artisan test tests/Feature/Chatbots/ChatbotManagementTest.php tests/Feature/Preview/PortalPreviewRoutesTest.php tests/Feature/DashboardTest.php`

Expected: PASS

- [ ] **Step 4: Run frontend verification**

Run: `npm run types:check`

Expected: PASS

- [ ] **Step 5: Commit**

```bash
git add app/Http/Controllers/ChatbotController.php app/Http/Requests/StoreChatbotRequest.php app/Http/Requests/UpdateChatbotRequest.php app/Policies/ChatbotPolicy.php app/Models/Chatbot.php resources/js/pages/chatbots resources/js/types/chatbots.ts routes/web.php tests/Feature/Chatbots/ChatbotManagementTest.php tests/Feature/Preview/PortalPreviewRoutesTest.php tests/Feature/DashboardTest.php
git commit -m "feat: add real user chatbot management"
```
