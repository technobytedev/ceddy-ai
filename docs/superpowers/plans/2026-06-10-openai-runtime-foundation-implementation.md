# OpenAI Runtime Foundation Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Add a real public OpenAI-backed chat runtime with exact-host validation, persistent anonymous conversations, and usage logging.

**Architecture:** Add a new API route and a thin `PublicChatController`, then move runtime behavior into focused support classes for domain validation, conversation management, OpenAI orchestration, and usage logging. Persist conversation and message records in new runtime tables, and call OpenAI through Laravel's HTTP client using config-backed credentials mapped from the existing `OPEN_AI_KEY`.

**Tech Stack:** Laravel 13, PHP 8.3, Laravel HTTP client, MySQL, PHPUnit 12, OpenAI Responses API

---

## Workspace Notes

- This repository does **not** currently have `routes/api.php` configured. The plan includes adding the file and wiring it in `bootstrap/app.php`.
- This repository does **not** currently include an OpenAI PHP SDK. The plan uses Laravel's built-in HTTP client against the official OpenAI Responses API.
- In this workspace, PHP CLI does not have the SQLite driver enabled. Run PHP tests with MySQL env overrides:

```powershell
$env:DB_CONNECTION='mysql'
$env:DB_HOST='127.0.0.1'
$env:DB_PORT='3306'
$env:DB_DATABASE='ceddy_ai_testing'
$env:DB_USERNAME='root'
$env:DB_PASSWORD=''
```

- Run test commands **sequentially**, not in parallel, so migrations do not collide in the shared MySQL test database.

## File Structure

### Existing files to modify

- `bootstrap/app.php`
- `config/services.php`
- `.env.example`
- `app/Models/Chatbot.php`
- `app/Models/User.php`

### New files to create

- `routes/api.php`
- `database/migrations/2026_06_10_000008_create_chatbot_conversations_table.php`
- `database/migrations/2026_06_10_000009_create_chatbot_messages_table.php`
- `app/Models/ChatbotConversation.php`
- `app/Models/ChatbotMessage.php`
- `app/Http/Requests/PublicChatRequest.php`
- `app/Http/Controllers/Api/PublicChatController.php`
- `app/Support/Runtime/DomainValidator.php`
- `app/Support/Runtime/ConversationManager.php`
- `app/Support/Runtime/OpenAiChatRuntime.php`
- `app/Support/Runtime/UsageLogger.php`
- `tests/Feature/Runtime/PublicChatRuntimeTest.php`
- `tests/Feature/Database/RuntimeSchemaTest.php`
- `tests/Unit/Runtime/DomainValidatorTest.php`
- `tests/Unit/Runtime/UsageLoggerTest.php`

### Responsibility map

- `api.php` exposes the public runtime endpoint.
- `PublicChatRequest` validates request shape and limits.
- `PublicChatController` coordinates the public runtime flow and returns JSON responses.
- `ChatbotConversation` and `ChatbotMessage` store persistent anonymous conversation data.
- `DomainValidator` enforces exact-host matching.
- `ConversationManager` resolves or creates conversations and persists turns.
- `OpenAiChatRuntime` builds prompt context and calls OpenAI via Laravel HTTP.
- `UsageLogger` updates `chatbot_usage_logs` after successful assistant replies.
- `PublicChatRuntimeTest` verifies end-to-end runtime behavior.
- `RuntimeSchemaTest`, `DomainValidatorTest`, and `UsageLoggerTest` verify focused schema and service rules.

## Task 1: Write failing feature tests for the public chat runtime

**Files:**
- Create: `tests/Feature/Runtime/PublicChatRuntimeTest.php`

- [ ] **Step 1: Write the failing feature test file**

```php
<?php

namespace Tests\Feature\Runtime;

use App\Models\Chatbot;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class PublicChatRuntimeTest extends TestCase
{
    use RefreshDatabase;

    public function test_unknown_embed_token_returns_not_found(): void
    {
        $this->postJson('/api/public/chat', [
            'embed_token' => 'missing-embed-token',
            'visitor_token' => 'visitor-123',
            'origin_host' => 'support.example.com',
            'message' => 'Hello?',
        ])->assertNotFound();
    }

    public function test_domain_mismatch_returns_forbidden(): void
    {
        $owner = User::factory()->create();
        $chatbot = Chatbot::factory()->for($owner)->create([
            'domain' => 'support.example.com',
        ]);

        $this->postJson('/api/public/chat', [
            'embed_token' => $chatbot->embed_token,
            'visitor_token' => 'visitor-123',
            'origin_host' => 'sales.example.com',
            'message' => 'Can you help me?',
        ])->assertForbidden();
    }

    public function test_valid_request_creates_a_new_conversation_and_persists_messages(): void
    {
        Http::fake([
            'https://api.openai.com/v1/responses' => Http::response([
                'id' => 'resp_123',
                'output' => [
                    [
                        'type' => 'message',
                        'role' => 'assistant',
                        'content' => [
                            [
                                'type' => 'output_text',
                                'text' => 'We help businesses launch domain-specific AI assistants.',
                            ],
                        ],
                    ],
                ],
                'usage' => [
                    'input_tokens' => 120,
                    'output_tokens' => 24,
                ],
            ], 200),
        ]);

        $owner = User::factory()->create();
        $chatbot = Chatbot::factory()->for($owner)->create([
            'domain' => 'support.example.com',
            'instructions' => 'Answer from the provided chatbot knowledge only.',
            'company_context' => ['company' => 'Ceddy AI'],
        ]);

        $chatbot->faqs()->create([
            'question' => 'What do you do?',
            'answer' => 'We help businesses launch domain-specific AI assistants.',
            'sort_order' => 0,
        ]);

        $response = $this->postJson('/api/public/chat', [
            'embed_token' => $chatbot->embed_token,
            'visitor_token' => 'visitor-123',
            'origin_host' => 'support.example.com',
            'message' => 'What do you do?',
        ]);

        $response->assertOk()
            ->assertJsonPath('reply.role', 'assistant')
            ->assertJsonPath('reply.content', 'We help businesses launch domain-specific AI assistants.')
            ->assertJsonStructure([
                'conversation_token',
                'visitor_token',
                'reply' => ['role', 'content'],
            ]);

        $this->assertDatabaseHas('chatbot_conversations', [
            'chatbot_id' => $chatbot->id,
            'user_id' => $owner->id,
            'visitor_token' => 'visitor-123',
            'origin_host' => 'support.example.com',
            'status' => 'active',
            'last_openai_response_id' => 'resp_123',
        ]);

        $conversationId = \DB::table('chatbot_conversations')->value('id');

        $this->assertDatabaseHas('chatbot_messages', [
            'chatbot_conversation_id' => $conversationId,
            'chatbot_id' => $chatbot->id,
            'user_id' => $owner->id,
            'role' => 'user',
            'content' => 'What do you do?',
        ]);

        $this->assertDatabaseHas('chatbot_messages', [
            'chatbot_conversation_id' => $conversationId,
            'chatbot_id' => $chatbot->id,
            'user_id' => $owner->id,
            'role' => 'assistant',
            'content' => 'We help businesses launch domain-specific AI assistants.',
            'provider' => 'openai',
            'provider_message_id' => 'resp_123',
        ]);

        $this->assertDatabaseHas('chatbot_usage_logs', [
            'chatbot_id' => $chatbot->id,
            'user_id' => $owner->id,
            'event_date' => now()->toDateString(),
            'conversations_count' => 1,
            'messages_count' => 1,
            'tokens_in' => 120,
            'tokens_out' => 24,
        ]);
    }

    public function test_follow_up_request_continues_the_existing_conversation(): void
    {
        Http::fake([
            'https://api.openai.com/v1/responses' => Http::response([
                'id' => 'resp_456',
                'output' => [
                    [
                        'type' => 'message',
                        'role' => 'assistant',
                        'content' => [
                            [
                                'type' => 'output_text',
                                'text' => 'You create a chatbot, copy the embed script, and add it to your site.',
                            ],
                        ],
                    ],
                ],
                'usage' => [
                    'input_tokens' => 90,
                    'output_tokens' => 30,
                ],
            ], 200),
        ]);

        $owner = User::factory()->create();
        $chatbot = Chatbot::factory()->for($owner)->create([
            'domain' => 'support.example.com',
        ]);

        $conversationToken = 'conversation-token-123';

        \DB::table('chatbot_conversations')->insert([
            'chatbot_id' => $chatbot->id,
            'user_id' => $owner->id,
            'visitor_token' => 'visitor-123',
            'conversation_token' => $conversationToken,
            'origin_host' => 'support.example.com',
            'status' => 'active',
            'last_openai_response_id' => 'resp_older',
            'last_message_at' => now()->subMinute(),
            'created_at' => now()->subMinute(),
            'updated_at' => now()->subMinute(),
        ]);

        $response = $this->postJson('/api/public/chat', [
            'embed_token' => $chatbot->embed_token,
            'visitor_token' => 'visitor-123',
            'conversation_token' => $conversationToken,
            'origin_host' => 'support.example.com',
            'message' => 'How do I get started?',
        ]);

        $response->assertOk()
            ->assertJsonPath('conversation_token', $conversationToken)
            ->assertJsonPath('reply.content', 'You create a chatbot, copy the embed script, and add it to your site.');

        $this->assertDatabaseHas('chatbot_conversations', [
            'chatbot_id' => $chatbot->id,
            'conversation_token' => $conversationToken,
            'last_openai_response_id' => 'resp_456',
        ]);

        $this->assertDatabaseHas('chatbot_messages', [
            'role' => 'user',
            'content' => 'How do I get started?',
        ]);

        $this->assertDatabaseHas('chatbot_messages', [
            'role' => 'assistant',
            'content' => 'You create a chatbot, copy the embed script, and add it to your site.',
        ]);

        $this->assertDatabaseHas('chatbot_usage_logs', [
            'chatbot_id' => $chatbot->id,
            'user_id' => $owner->id,
            'event_date' => now()->toDateString(),
            'conversations_count' => 0,
            'messages_count' => 1,
            'tokens_in' => 90,
            'tokens_out' => 30,
        ]);
    }

    public function test_openai_failure_returns_bad_gateway_and_does_not_persist_an_assistant_message(): void
    {
        Http::fake([
            'https://api.openai.com/v1/responses' => Http::response([
                'error' => ['message' => 'Upstream unavailable'],
            ], 500),
        ]);

        $owner = User::factory()->create();
        $chatbot = Chatbot::factory()->for($owner)->create([
            'domain' => 'support.example.com',
        ]);

        $response = $this->postJson('/api/public/chat', [
            'embed_token' => $chatbot->embed_token,
            'visitor_token' => 'visitor-123',
            'origin_host' => 'support.example.com',
            'message' => 'Is anyone there?',
        ]);

        $response->assertStatus(502)
            ->assertJsonPath('message', 'Assistant unavailable right now.');

        $this->assertDatabaseHas('chatbot_messages', [
            'chatbot_id' => $chatbot->id,
            'role' => 'user',
            'content' => 'Is anyone there?',
        ]);

        $this->assertDatabaseMissing('chatbot_messages', [
            'chatbot_id' => $chatbot->id,
            'role' => 'assistant',
            'content' => 'Is anyone there?',
        ]);

        $this->assertDatabaseMissing('chatbot_usage_logs', [
            'chatbot_id' => $chatbot->id,
            'user_id' => $owner->id,
            'event_date' => now()->toDateString(),
        ]);
    }

    public function test_openai_request_contains_chatbot_context_and_previous_response_id(): void
    {
        Http::fake([
            'https://api.openai.com/v1/responses' => Http::response([
                'id' => 'resp_789',
                'output' => [
                    [
                        'type' => 'message',
                        'role' => 'assistant',
                        'content' => [
                            [
                                'type' => 'output_text',
                                'text' => 'Context-aware reply.',
                            ],
                        ],
                    ],
                ],
                'usage' => [
                    'input_tokens' => 50,
                    'output_tokens' => 20,
                ],
            ], 200),
        ]);

        $owner = User::factory()->create();
        $chatbot = Chatbot::factory()->for($owner)->create([
            'domain' => 'support.example.com',
            'instructions' => 'Stay concise.',
            'tone' => 'Friendly',
            'welcome_message' => 'Hi there',
            'fallback_message' => 'Please contact support.',
            'company_context' => ['company' => 'Ceddy AI'],
        ]);

        $chatbot->faqs()->create([
            'question' => 'Can one email create multiple bots?',
            'answer' => 'Yes, one email can create unlimited chatbots.',
            'sort_order' => 0,
        ]);

        \DB::table('chatbot_conversations')->insert([
            'chatbot_id' => $chatbot->id,
            'user_id' => $owner->id,
            'visitor_token' => 'visitor-123',
            'conversation_token' => 'conversation-token-xyz',
            'origin_host' => 'support.example.com',
            'status' => 'active',
            'last_openai_response_id' => 'resp_previous',
            'last_message_at' => now()->subMinute(),
            'created_at' => now()->subMinute(),
            'updated_at' => now()->subMinute(),
        ]);

        $this->postJson('/api/public/chat', [
            'embed_token' => $chatbot->embed_token,
            'visitor_token' => 'visitor-123',
            'conversation_token' => 'conversation-token-xyz',
            'origin_host' => 'support.example.com',
            'message' => 'Can one email create multiple bots?',
        ])->assertOk();

        Http::assertSent(function ($request) {
            $payload = $request->data();

            return $request->url() === 'https://api.openai.com/v1/responses'
                && $payload['previous_response_id'] === 'resp_previous'
                && str_contains($payload['instructions'], 'Stay concise.')
                && str_contains($payload['instructions'], 'Friendly')
                && str_contains($payload['instructions'], 'Please contact support.')
                && str_contains($payload['instructions'], 'Ceddy AI')
                && str_contains($payload['instructions'], 'Can one email create multiple bots?')
                && $payload['input'] === 'Can one email create multiple bots?';
        });
    }
}
```

- [ ] **Step 2: Run the new feature tests to verify they fail**

Run:

```powershell
$env:DB_CONNECTION='mysql'; $env:DB_HOST='127.0.0.1'; $env:DB_PORT='3306'; $env:DB_DATABASE='ceddy_ai_testing'; $env:DB_USERNAME='root'; $env:DB_PASSWORD=''; php artisan test tests/Feature/Runtime/PublicChatRuntimeTest.php
```

Expected: FAIL because `/api/public/chat` is not registered, the runtime tables do not exist, and the controller/services are not implemented yet.

## Task 2: Add the runtime persistence schema and models

**Files:**
- Create: `tests/Feature/Database/RuntimeSchemaTest.php`
- Create: `database/migrations/2026_06_10_000008_create_chatbot_conversations_table.php`
- Create: `database/migrations/2026_06_10_000009_create_chatbot_messages_table.php`
- Create: `app/Models/ChatbotConversation.php`
- Create: `app/Models/ChatbotMessage.php`
- Modify: `app/Models/Chatbot.php`
- Modify: `app/Models/User.php`

- [ ] **Step 1: Write the failing schema and relationship test**

```php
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
```

- [ ] **Step 2: Run the schema test to verify it fails**

Run:

```powershell
$env:DB_CONNECTION='mysql'; $env:DB_HOST='127.0.0.1'; $env:DB_PORT='3306'; $env:DB_DATABASE='ceddy_ai_testing'; $env:DB_USERNAME='root'; $env:DB_PASSWORD=''; php artisan test tests/Feature/Database/RuntimeSchemaTest.php
```

Expected: FAIL because the runtime tables and relationships do not exist yet.

- [ ] **Step 3: Add the new runtime migrations**

`database/migrations/2026_06_10_000008_create_chatbot_conversations_table.php`

```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('chatbot_conversations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->foreignId('chatbot_id')->constrained()->cascadeOnDelete();
            $table->string('visitor_token', 120);
            $table->uuid('conversation_token')->unique();
            $table->string('origin_host');
            $table->string('status')->default('active');
            $table->string('last_openai_response_id')->nullable();
            $table->timestamp('last_message_at')->nullable();
            $table->timestamps();

            $table->index(['chatbot_id', 'visitor_token']);
            $table->index(['user_id', 'last_message_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('chatbot_conversations');
    }
};
```

`database/migrations/2026_06_10_000009_create_chatbot_messages_table.php`

```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('chatbot_messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('chatbot_conversation_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->foreignId('chatbot_id')->constrained()->cascadeOnDelete();
            $table->string('role', 20);
            $table->longText('content');
            $table->string('provider')->nullable();
            $table->string('provider_message_id')->nullable();
            $table->unsignedInteger('input_tokens')->nullable();
            $table->unsignedInteger('output_tokens')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamps();

            $table->index(['chatbot_conversation_id', 'id']);
            $table->index(['chatbot_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('chatbot_messages');
    }
};
```

- [ ] **Step 4: Add the conversation and message models plus relations**

`app/Models/ChatbotConversation.php`

```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

#[Fillable([
    'chatbot_id',
    'user_id',
    'visitor_token',
    'conversation_token',
    'origin_host',
    'status',
    'last_openai_response_id',
    'last_message_at',
])]
class ChatbotConversation extends Model
{
    protected $attributes = [
        'status' => 'active',
    ];

    protected static function booted(): void
    {
        static::creating(function (self $conversation): void {
            if (blank($conversation->conversation_token)) {
                $conversation->conversation_token = (string) Str::uuid();
            }
        });
    }

    protected function casts(): array
    {
        return [
            'last_message_at' => 'datetime',
        ];
    }

    public function chatbot(): BelongsTo
    {
        return $this->belongsTo(Chatbot::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function messages(): HasMany
    {
        return $this->hasMany(ChatbotMessage::class);
    }
}
```

`app/Models/ChatbotMessage.php`

```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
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
])]
class ChatbotMessage extends Model
{
    protected function casts(): array
    {
        return [
            'metadata' => 'array',
        ];
    }

    public function conversation(): BelongsTo
    {
        return $this->belongsTo(ChatbotConversation::class, 'chatbot_conversation_id');
    }

    public function chatbot(): BelongsTo
    {
        return $this->belongsTo(Chatbot::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
```

Modify `app/Models/Chatbot.php`

```php
use Illuminate\Database\Eloquent\Relations\HasMany;

public function conversations(): HasMany
{
    return $this->hasMany(ChatbotConversation::class);
}

public function messages(): HasMany
{
    return $this->hasMany(ChatbotMessage::class);
}
```

Modify `app/Models/User.php`

```php
use Illuminate\Database\Eloquent\Relations\HasMany;

public function chatbotConversations(): HasMany
{
    return $this->hasMany(ChatbotConversation::class);
}

public function chatbotMessages(): HasMany
{
    return $this->hasMany(ChatbotMessage::class);
}
```

- [ ] **Step 5: Run the schema test to verify it passes**

Run:

```powershell
$env:DB_CONNECTION='mysql'; $env:DB_HOST='127.0.0.1'; $env:DB_PORT='3306'; $env:DB_DATABASE='ceddy_ai_testing'; $env:DB_USERNAME='root'; $env:DB_PASSWORD=''; php artisan test tests/Feature/Database/RuntimeSchemaTest.php
```

Expected: PASS

## Task 3: Add API routing, config, request validation, and controller shell

**Files:**
- Create: `routes/api.php`
- Create: `app/Http/Requests/PublicChatRequest.php`
- Create: `app/Http/Controllers/Api/PublicChatController.php`
- Modify: `bootstrap/app.php`
- Modify: `config/services.php`
- Modify: `.env.example`

- [ ] **Step 1: Implement API bootstrap and public route**

Create `routes/api.php`

```php
<?php

use App\Http\Controllers\Api\PublicChatController;
use Illuminate\Support\Facades\Route;

Route::middleware('throttle:30,1')->group(function () {
    Route::post('public/chat', [PublicChatController::class, 'store']);
});
```

Modify `bootstrap/app.php`

```php
return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
```

- [ ] **Step 2: Add runtime configuration mapped from `OPEN_AI_KEY`**

Modify `config/services.php`

```php
'openai' => [
    'key' => env('OPEN_AI_KEY'),
    'base_url' => env('OPEN_AI_BASE_URL', 'https://api.openai.com/v1'),
    'model' => env('OPEN_AI_MODEL', 'gpt-4.1-mini'),
    'timeout' => (int) env('OPEN_AI_TIMEOUT', 30),
    'max_output_tokens' => (int) env('OPEN_AI_MAX_OUTPUT_TOKENS', 500),
    'temperature' => (float) env('OPEN_AI_TEMPERATURE', 0.3),
],
```

Modify `.env.example`

```dotenv
OPEN_AI_KEY=
OPEN_AI_BASE_URL=https://api.openai.com/v1
OPEN_AI_MODEL=gpt-4.1-mini
OPEN_AI_TIMEOUT=30
OPEN_AI_MAX_OUTPUT_TOKENS=500
OPEN_AI_TEMPERATURE=0.3
```

- [ ] **Step 3: Add the public request and controller shell**

Create `app/Http/Requests/PublicChatRequest.php`

```php
<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class PublicChatRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'embed_token' => ['required', 'string', 'max:255'],
            'visitor_token' => ['required', 'string', 'max:120'],
            'conversation_token' => ['nullable', 'string', 'max:80'],
            'origin_host' => ['required', 'string', 'max:255'],
            'message' => ['required', 'string', 'max:5000'],
        ];
    }
}
```

Create `app/Http/Controllers/Api/PublicChatController.php`

```php
<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\PublicChatRequest;
use App\Models\Chatbot;
use Illuminate\Http\JsonResponse;

class PublicChatController extends Controller
{
    public function store(PublicChatRequest $request): JsonResponse
    {
        $chatbot = Chatbot::query()
            ->where('embed_token', $request->validated('embed_token'))
            ->first();

        if ($chatbot === null) {
            return response()->json([
                'message' => 'Chatbot not found.',
            ], 404);
        }

        return response()->json([
            'message' => 'Not implemented yet.',
        ], 501);
    }
}
```

- [ ] **Step 4: Run the feature test again to verify partial progress**

Run:

```powershell
$env:DB_CONNECTION='mysql'; $env:DB_HOST='127.0.0.1'; $env:DB_PORT='3306'; $env:DB_DATABASE='ceddy_ai_testing'; $env:DB_USERNAME='root'; $env:DB_PASSWORD=''; php artisan test tests/Feature/Runtime/PublicChatRuntimeTest.php
```

Expected:
- `test_unknown_embed_token_returns_not_found` should pass
- `test_domain_mismatch_returns_forbidden` should pass
- success-path tests should still fail with `501` because the OpenAI runtime is not wired yet
- persistence assertions for assistant replies and usage logs should still fail

## Task 4: Add domain validation and conversation management

**Files:**
- Create: `tests/Unit/Runtime/DomainValidatorTest.php`
- Create: `app/Support/Runtime/DomainValidator.php`
- Create: `app/Support/Runtime/ConversationManager.php`
- Modify: `app/Http/Controllers/Api/PublicChatController.php`

- [ ] **Step 1: Write the failing domain validator unit test**

```php
<?php

namespace Tests\Unit\Runtime;

use App\Models\Chatbot;
use App\Models\User;
use App\Support\Runtime\DomainValidator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DomainValidatorTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_matches_the_exact_host_case_insensitively(): void
    {
        $chatbot = Chatbot::factory()->for(User::factory())->create([
            'domain' => 'support.example.com',
        ]);

        $validator = new DomainValidator();

        $this->assertTrue($validator->matches($chatbot, 'SUPPORT.EXAMPLE.COM'));
        $this->assertTrue($validator->matches($chatbot, 'https://support.example.com/widget'));
        $this->assertFalse($validator->matches($chatbot, 'www.example.com'));
        $this->assertFalse($validator->matches($chatbot, 'sales.example.com'));
    }
}
```

- [ ] **Step 2: Run the unit test to verify it fails**

Run:

```powershell
$env:DB_CONNECTION='mysql'; $env:DB_HOST='127.0.0.1'; $env:DB_PORT='3306'; $env:DB_DATABASE='ceddy_ai_testing'; $env:DB_USERNAME='root'; $env:DB_PASSWORD=''; php artisan test tests/Unit/Runtime/DomainValidatorTest.php
```

Expected: FAIL because `DomainValidator` does not exist yet.

- [ ] **Step 3: Implement exact-host validation and conversation management**

Create `app/Support/Runtime/DomainValidator.php`

```php
<?php

namespace App\Support\Runtime;

use App\Models\Chatbot;

class DomainValidator
{
    public function matches(Chatbot $chatbot, string $originHost): bool
    {
        return $this->normalize($chatbot->domain) === $this->normalize($originHost);
    }

    private function normalize(string $value): string
    {
        $trimmed = trim(strtolower($value));

        $host = parse_url($trimmed, PHP_URL_HOST);

        return $host !== null ? $host : $trimmed;
    }
}
```

Create `app/Support/Runtime/ConversationManager.php`

```php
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
```

Modify `app/Http/Controllers/Api/PublicChatController.php`

```php
<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\PublicChatRequest;
use App\Models\Chatbot;
use App\Support\Runtime\ConversationManager;
use App\Support\Runtime\DomainValidator;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\JsonResponse;

class PublicChatController extends Controller
{
    public function __construct(
        private readonly DomainValidator $domainValidator,
        private readonly ConversationManager $conversationManager,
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

        $this->conversationManager->storeUserMessage(
            conversation: $conversation,
            message: $request->validated('message'),
        );

        return response()->json([
            'message' => 'Runtime not implemented yet.',
            'conversation_token' => $conversation->conversation_token,
            'visitor_token' => $request->validated('visitor_token'),
        ], 501);
    }
}
```

- [ ] **Step 4: Run the unit and feature tests**

Run:

```powershell
$env:DB_CONNECTION='mysql'; $env:DB_HOST='127.0.0.1'; $env:DB_PORT='3306'; $env:DB_DATABASE='ceddy_ai_testing'; $env:DB_USERNAME='root'; $env:DB_PASSWORD=''; php artisan test tests/Unit/Runtime/DomainValidatorTest.php tests/Feature/Runtime/PublicChatRuntimeTest.php
```

Expected: The exact-host test and conversation persistence behavior should move into place, while assistant reply and usage assertions still fail.

## Task 5: Add the OpenAI runtime service and assistant persistence

**Files:**
- Create: `app/Support/Runtime/OpenAiChatRuntime.php`
- Modify: `app/Http/Controllers/Api/PublicChatController.php`

- [ ] **Step 1: Implement the OpenAI runtime service**

Create `app/Support/Runtime/OpenAiChatRuntime.php`

```php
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
        $response = Http::baseUrl(config('services.openai.base_url'))
            ->withToken(config('services.openai.key'))
            ->acceptJson()
            ->timeout(config('services.openai.timeout'))
            ->post('/responses', [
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

        try {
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
```

- [ ] **Step 2: Wire the controller to call OpenAI and persist the assistant reply**

Modify `app/Http/Controllers/Api/PublicChatController.php`

```php
<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\PublicChatRequest;
use App\Models\Chatbot;
use App\Support\Runtime\OpenAiChatRuntime;
use App\Support\Runtime\ConversationManager;
use App\Support\Runtime\DomainValidator;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\JsonResponse;
use RuntimeException;

class PublicChatController extends Controller
{
    public function __construct(
        private readonly DomainValidator $domainValidator,
        private readonly ConversationManager $conversationManager,
        private readonly OpenAiChatRuntime $openAiChatRuntime,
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
```

- [ ] **Step 3: Run the feature tests again**

Run:

```powershell
$env:DB_CONNECTION='mysql'; $env:DB_HOST='127.0.0.1'; $env:DB_PORT='3306'; $env:DB_DATABASE='ceddy_ai_testing'; $env:DB_USERNAME='root'; $env:DB_PASSWORD=''; php artisan test tests/Feature/Runtime/PublicChatRuntimeTest.php
```

Expected: The runtime request, assistant persistence, OpenAI payload assertion, and `502` behavior should pass. The usage-log assertions may still fail because the logger is not wired yet.

## Task 6: Add usage logging and final verification

**Files:**
- Create: `tests/Unit/Runtime/UsageLoggerTest.php`
- Create: `app/Support/Runtime/UsageLogger.php`
- Modify: `app/Http/Controllers/Api/PublicChatController.php`

- [ ] **Step 1: Write the failing usage logger unit test**

```php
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
```

- [ ] **Step 2: Run the usage logger test to verify it fails**

Run:

```powershell
$env:DB_CONNECTION='mysql'; $env:DB_HOST='127.0.0.1'; $env:DB_PORT='3306'; $env:DB_DATABASE='ceddy_ai_testing'; $env:DB_USERNAME='root'; $env:DB_PASSWORD=''; php artisan test tests/Unit/Runtime/UsageLoggerTest.php
```

Expected: FAIL because `UsageLogger` does not exist yet.

- [ ] **Step 3: Implement the daily usage logger and wire it into the controller**

Create `app/Support/Runtime/UsageLogger.php`

```php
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

        $usageLog->incrementEach([
            'conversations_count' => $isNewConversation ? 1 : 0,
            'messages_count' => 1,
            'tokens_in' => $inputTokens,
            'tokens_out' => $outputTokens,
        ]);
    }
}
```

Modify `app/Http/Controllers/Api/PublicChatController.php`

```php
<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\PublicChatRequest;
use App\Models\Chatbot;
use App\Support\Runtime\UsageLogger;
use App\Support\Runtime\OpenAiChatRuntime;
use App\Support\Runtime\ConversationManager;
use App\Support\Runtime\DomainValidator;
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
```

- [ ] **Step 4: Run the focused backend suite**

Run:

```powershell
$env:DB_CONNECTION='mysql'; $env:DB_HOST='127.0.0.1'; $env:DB_PORT='3306'; $env:DB_DATABASE='ceddy_ai_testing'; $env:DB_USERNAME='root'; $env:DB_PASSWORD=''; php artisan test tests/Feature/Runtime/PublicChatRuntimeTest.php tests/Feature/Database/RuntimeSchemaTest.php tests/Unit/Runtime/DomainValidatorTest.php tests/Unit/Runtime/UsageLoggerTest.php
```

Expected: PASS

- [ ] **Step 5: Run the existing focused regression suite**

Run:

```powershell
$env:DB_CONNECTION='mysql'; $env:DB_HOST='127.0.0.1'; $env:DB_PORT='3306'; $env:DB_DATABASE='ceddy_ai_testing'; $env:DB_USERNAME='root'; $env:DB_PASSWORD=''; php artisan test tests/Feature/Chatbots/ChatbotManagementTest.php tests/Feature/Preview/PortalPreviewRoutesTest.php tests/Feature/DashboardTest.php
```

Expected: PASS

- [ ] **Step 6: Commit**

```bash
git add bootstrap/app.php config/services.php .env.example routes/api.php database/migrations/2026_06_10_000008_create_chatbot_conversations_table.php database/migrations/2026_06_10_000009_create_chatbot_messages_table.php app/Models/Chatbot.php app/Models/User.php app/Models/ChatbotConversation.php app/Models/ChatbotMessage.php app/Http/Requests/PublicChatRequest.php app/Http/Controllers/Api/PublicChatController.php app/Support/Runtime/DomainValidator.php app/Support/Runtime/ConversationManager.php app/Support/Runtime/OpenAiChatRuntime.php app/Support/Runtime/UsageLogger.php tests/Feature/Runtime/PublicChatRuntimeTest.php tests/Feature/Database/RuntimeSchemaTest.php tests/Unit/Runtime/DomainValidatorTest.php tests/Unit/Runtime/UsageLoggerTest.php
git commit -m "feat: add openai runtime foundation"
```
