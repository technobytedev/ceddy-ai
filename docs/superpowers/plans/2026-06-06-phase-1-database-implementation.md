# Phase 1 Database Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Build the Phase 1 Ceddy AI database foundation with chatbot ownership, FAQ storage, usage rollups, and future-ready subscription billing tables.

**Architecture:** Extend the existing Laravel starter schema instead of replacing it. Add focused migrations for each concern, introduce small Eloquent models with explicit relationships and casts, then cover the new schema with feature tests, factories, and seeders.

**Tech Stack:** Laravel 13, PHP 8.3, Eloquent ORM, PHPUnit 12, SQLite in-memory testing

---

## File Structure

### Existing files to modify

- `app/Models/User.php`
- `database/factories/UserFactory.php`
- `database/seeders/DatabaseSeeder.php`

### New files to create

- `app/Models/Chatbot.php`
- `app/Models/ChatbotFaq.php`
- `app/Models/ChatbotUsageLog.php`
- `app/Models/SubscriptionPlan.php`
- `app/Models/UserSubscription.php`
- `app/Models/BillingWebhookEvent.php`
- `database/factories/ChatbotFactory.php`
- `database/factories/SubscriptionPlanFactory.php`
- `database/factories/UserSubscriptionFactory.php`
- `database/migrations/2026_06_06_000001_add_phase_one_fields_to_users_table.php`
- `database/migrations/2026_06_06_000002_create_chatbots_table.php`
- `database/migrations/2026_06_06_000003_create_chatbot_faqs_table.php`
- `database/migrations/2026_06_06_000004_create_chatbot_usage_logs_table.php`
- `database/migrations/2026_06_06_000005_create_subscription_plans_table.php`
- `database/migrations/2026_06_06_000006_create_user_subscriptions_table.php`
- `database/migrations/2026_06_06_000007_create_billing_webhook_events_table.php`
- `database/seeders/SubscriptionPlanSeeder.php`
- `tests/Feature/Database/ChatbotSchemaTest.php`
- `tests/Feature/Database/BillingSchemaTest.php`
- `tests/Feature/Database/DatabaseSeederTest.php`

### Responsibility map

- `User.php` owns the account-level relationships and role/status metadata.
- `Chatbot.php`, `ChatbotFaq.php`, and `ChatbotUsageLog.php` model product data owned by a user.
- `SubscriptionPlan.php`, `UserSubscription.php`, and `BillingWebhookEvent.php` model billing catalog, user subscriptions, and webhook persistence.
- Each migration handles one schema concern only.
- Feature tests validate schema behavior through real migrations and model usage.
- Factories and seeders provide local development and test-friendly data setup.

### Task 1: Add User Metadata And Chatbot Core Schema

**Files:**
- Create: `database/migrations/2026_06_06_000001_add_phase_one_fields_to_users_table.php`
- Create: `database/migrations/2026_06_06_000002_create_chatbots_table.php`
- Create: `database/migrations/2026_06_06_000003_create_chatbot_faqs_table.php`
- Create: `tests/Feature/Database/ChatbotSchemaTest.php`
- Modify: `app/Models/User.php`
- Create: `app/Models/Chatbot.php`
- Create: `app/Models/ChatbotFaq.php`

- [ ] **Step 1: Write the failing schema and relationship tests**

```php
<?php

namespace Tests\Feature\Database;

use App\Models\Chatbot;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class ChatbotSchemaTest extends TestCase
{
    use RefreshDatabase;

    public function test_users_table_has_phase_one_account_columns(): void
    {
        expect(Schema::hasColumns('users', [
            'role',
            'status',
            'last_login_at',
        ]))->toBeTrue();
    }

    public function test_user_can_create_multiple_chatbots_with_unique_slug_per_user(): void
    {
        $user = User::factory()->create();

        $first = Chatbot::create([
            'user_id' => $user->id,
            'name' => 'Support Bot',
            'slug' => 'support-bot',
            'domain' => 'example.com',
            'description' => 'Primary support bot',
            'is_active' => true,
            'welcome_message' => 'Hello there',
            'fallback_message' => 'Sorry, I do not know that yet.',
            'tone' => 'friendly',
            'model' => 'gpt-4.1-mini',
            'instructions' => 'Answer using FAQ and company context.',
            'company_context' => ['company' => 'Ceddy AI'],
            'widget_settings' => ['position' => 'bottom-right'],
            'embed_token' => 'embed_token_support_bot',
        ]);

        $second = Chatbot::create([
            'user_id' => $user->id,
            'name' => 'Sales Bot',
            'slug' => 'sales-bot',
            'domain' => 'sales.example.com',
            'description' => null,
            'is_active' => true,
            'welcome_message' => null,
            'fallback_message' => null,
            'tone' => null,
            'model' => null,
            'instructions' => null,
            'company_context' => null,
            'widget_settings' => null,
            'embed_token' => 'embed_token_sales_bot',
        ]);

        $this->assertCount(2, $user->chatbots);
        $this->assertTrue($first->user->is($user));
        $this->assertTrue($second->user->is($user));
    }

    public function test_chatbot_can_store_multiple_faq_entries_in_sort_order(): void
    {
        $chatbot = Chatbot::factory()->create();

        $chatbot->faqs()->createMany([
            [
                'question' => 'What do you do?',
                'answer' => 'We build AI chatbots.',
                'sort_order' => 2,
                'is_active' => true,
            ],
            [
                'question' => 'Where are you based?',
                'answer' => 'We operate online.',
                'sort_order' => 1,
                'is_active' => true,
            ],
        ]);

        $orderedQuestions = $chatbot->faqs()->orderBy('sort_order')->pluck('question')->all();

        $this->assertSame([
            'Where are you based?',
            'What do you do?',
        ], $orderedQuestions);
    }
}
```

- [ ] **Step 2: Run the test to verify it fails**

Run: `php artisan test tests/Feature/Database/ChatbotSchemaTest.php`

Expected: FAIL because the new tables, columns, models, and factory do not exist yet.

- [ ] **Step 3: Implement the minimal migrations and models to satisfy the tests**

```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('role')->default('user')->after('password');
            $table->string('status')->default('active')->after('role');
            $table->timestamp('last_login_at')->nullable()->after('remember_token');
            $table->index(['role', 'status']);
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropIndex(['role', 'status']);
            $table->dropColumn(['role', 'status', 'last_login_at']);
        });
    }
};
```

```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('chatbots', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('slug');
            $table->string('domain');
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->text('welcome_message')->nullable();
            $table->text('fallback_message')->nullable();
            $table->string('tone')->nullable();
            $table->string('model')->nullable();
            $table->text('instructions')->nullable();
            $table->json('company_context')->nullable();
            $table->json('widget_settings')->nullable();
            $table->string('embed_token')->unique();
            $table->timestamp('last_trained_at')->nullable();
            $table->timestamps();

            $table->unique(['user_id', 'slug']);
            $table->index(['user_id', 'is_active']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('chatbots');
    }
};
```

```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('chatbot_faqs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('chatbot_id')->constrained()->cascadeOnDelete();
            $table->string('question');
            $table->text('answer');
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['chatbot_id', 'sort_order']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('chatbot_faqs');
    }
};
```

```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Chatbot extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'name',
        'slug',
        'domain',
        'description',
        'is_active',
        'welcome_message',
        'fallback_message',
        'tone',
        'model',
        'instructions',
        'company_context',
        'widget_settings',
        'embed_token',
        'last_trained_at',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'company_context' => 'array',
            'widget_settings' => 'array',
            'last_trained_at' => 'datetime',
        ];
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function faqs(): HasMany
    {
        return $this->hasMany(ChatbotFaq::class);
    }
}
```

```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ChatbotFaq extends Model
{
    use HasFactory;

    protected $fillable = [
        'chatbot_id',
        'question',
        'answer',
        'sort_order',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function chatbot()
    {
        return $this->belongsTo(Chatbot::class);
    }
}
```

```php
<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Fortify\Contracts\PasskeyUser;
use Laravel\Fortify\PasskeyAuthenticatable;
use Laravel\Fortify\TwoFactorAuthenticatable;

#[Fillable([
    'name',
    'email',
    'password',
    'role',
    'status',
    'last_login_at',
])]
#[Hidden(['password', 'two_factor_secret', 'two_factor_recovery_codes', 'remember_token'])]
class User extends Authenticatable implements PasskeyUser
{
    use HasFactory, Notifiable, PasskeyAuthenticatable, TwoFactorAuthenticatable;

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'two_factor_confirmed_at' => 'datetime',
            'last_login_at' => 'datetime',
        ];
    }

    public function chatbots(): HasMany
    {
        return $this->hasMany(Chatbot::class);
    }

    public function subscriptions(): HasMany
    {
        return $this->hasMany(UserSubscription::class);
    }
}
```

- [ ] **Step 4: Run the tests to verify the core chatbot schema passes**

Run: `php artisan test tests/Feature/Database/ChatbotSchemaTest.php`

Expected: PASS with all chatbot schema and relationship assertions green.

### Task 2: Add Chatbot Usage Rollups

**Files:**
- Modify: `tests/Feature/Database/ChatbotSchemaTest.php`
- Create: `database/migrations/2026_06_06_000004_create_chatbot_usage_logs_table.php`
- Create: `app/Models/ChatbotUsageLog.php`
- Modify: `app/Models/Chatbot.php`

- [ ] **Step 1: Extend the database test with a failing usage-rollup behavior**

```php
public function test_chatbot_usage_logs_store_one_daily_rollup_per_chatbot(): void
{
    $chatbot = Chatbot::factory()->create();

    $log = $chatbot->usageLogs()->create([
        'user_id' => $chatbot->user_id,
        'event_date' => '2026-06-06',
        'conversations_count' => 3,
        'messages_count' => 12,
        'tokens_in' => 800,
        'tokens_out' => 1200,
        'estimated_cost' => '0.0840',
    ]);

    $this->assertSame('2026-06-06', $log->event_date->toDateString());
    $this->assertSame(1, $chatbot->usageLogs()->count());
}
```

- [ ] **Step 2: Run the targeted test to verify it fails**

Run: `php artisan test tests/Feature/Database/ChatbotSchemaTest.php --filter=usage_logs`

Expected: FAIL because the usage table and relation do not exist yet.

- [ ] **Step 3: Add the usage migration and model**

```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('chatbot_usage_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->foreignId('chatbot_id')->constrained()->cascadeOnDelete();
            $table->date('event_date');
            $table->unsignedInteger('conversations_count')->default(0);
            $table->unsignedInteger('messages_count')->default(0);
            $table->unsignedBigInteger('tokens_in')->default(0);
            $table->unsignedBigInteger('tokens_out')->default(0);
            $table->decimal('estimated_cost', 10, 4)->nullable();
            $table->timestamps();

            $table->unique(['chatbot_id', 'event_date']);
            $table->index(['user_id', 'event_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('chatbot_usage_logs');
    }
};
```

```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ChatbotUsageLog extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'chatbot_id',
        'event_date',
        'conversations_count',
        'messages_count',
        'tokens_in',
        'tokens_out',
        'estimated_cost',
    ];

    protected function casts(): array
    {
        return [
            'event_date' => 'date',
            'estimated_cost' => 'decimal:4',
        ];
    }

    public function chatbot()
    {
        return $this->belongsTo(Chatbot::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
```

```php
public function usageLogs(): HasMany
{
    return $this->hasMany(ChatbotUsageLog::class);
}
```

- [ ] **Step 4: Run the chatbot schema test again**

Run: `php artisan test tests/Feature/Database/ChatbotSchemaTest.php`

Expected: PASS including the new daily usage rollup behavior.

### Task 3: Add Subscription And Billing Persistence

**Files:**
- Create: `tests/Feature/Database/BillingSchemaTest.php`
- Create: `database/migrations/2026_06_06_000005_create_subscription_plans_table.php`
- Create: `database/migrations/2026_06_06_000006_create_user_subscriptions_table.php`
- Create: `database/migrations/2026_06_06_000007_create_billing_webhook_events_table.php`
- Create: `app/Models/SubscriptionPlan.php`
- Create: `app/Models/UserSubscription.php`
- Create: `app/Models/BillingWebhookEvent.php`
- Modify: `app/Models/User.php`

- [ ] **Step 1: Write failing billing schema tests**

```php
<?php

namespace Tests\Feature\Database;

use App\Models\BillingWebhookEvent;
use App\Models\SubscriptionPlan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BillingSchemaTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_subscription_belongs_to_user_and_plan(): void
    {
        $user = User::factory()->create();
        $plan = SubscriptionPlan::create([
            'name' => 'Starter',
            'slug' => 'starter',
            'provider' => 'lemonsqueezy',
            'provider_variant_id' => 'variant_starter',
            'price' => '29.00',
            'billing_interval' => 'monthly',
            'is_active' => true,
            'features' => ['chatbots' => 'unlimited'],
        ]);

        $subscription = $user->subscriptions()->create([
            'subscription_plan_id' => $plan->id,
            'provider' => 'lemonsqueezy',
            'provider_customer_id' => 'customer_123',
            'provider_subscription_id' => 'subscription_123',
            'provider_order_id' => 'order_123',
            'status' => 'active',
            'trial_ends_at' => now()->addWeek(),
            'renews_at' => now()->addMonth(),
            'ends_at' => null,
            'cancelled_at' => null,
            'meta' => ['source' => 'test'],
        ]);

        $this->assertTrue($subscription->user->is($user));
        $this->assertTrue($subscription->plan->is($plan));
    }

    public function test_billing_webhook_event_stores_json_payload_and_processing_state(): void
    {
        $event = BillingWebhookEvent::create([
            'provider' => 'lemonsqueezy',
            'event_name' => 'subscription_created',
            'provider_event_id' => 'event_123',
            'payload' => ['data' => ['id' => 'subscription_123']],
            'status' => 'pending',
        ]);

        $this->assertSame('subscription_123', data_get($event->payload, 'data.id'));
        $this->assertNull($event->processed_at);
    }
}
```

- [ ] **Step 2: Run the billing tests to verify they fail**

Run: `php artisan test tests/Feature/Database/BillingSchemaTest.php`

Expected: FAIL because the billing tables and models do not exist yet.

- [ ] **Step 3: Implement the billing migrations and models**

```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('subscription_plans', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->string('provider')->default('lemonsqueezy');
            $table->string('provider_variant_id')->nullable()->unique();
            $table->decimal('price', 10, 2);
            $table->string('billing_interval');
            $table->boolean('is_active')->default(true);
            $table->json('features')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('subscription_plans');
    }
};
```

```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('user_subscriptions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->foreignId('subscription_plan_id')->nullable()->constrained('subscription_plans')->nullOnDelete();
            $table->string('provider')->default('lemonsqueezy');
            $table->string('provider_customer_id')->nullable();
            $table->string('provider_subscription_id')->nullable()->unique();
            $table->string('provider_order_id')->nullable();
            $table->string('status');
            $table->timestamp('trial_ends_at')->nullable();
            $table->timestamp('renews_at')->nullable();
            $table->timestamp('ends_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->json('meta')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('user_subscriptions');
    }
};
```

```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('billing_webhook_events', function (Blueprint $table) {
            $table->id();
            $table->string('provider')->default('lemonsqueezy');
            $table->string('event_name');
            $table->string('provider_event_id')->nullable()->unique();
            $table->json('payload');
            $table->timestamp('processed_at')->nullable();
            $table->string('status')->default('pending');
            $table->text('error_message')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('billing_webhook_events');
    }
};
```

```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SubscriptionPlan extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'slug',
        'provider',
        'provider_variant_id',
        'price',
        'billing_interval',
        'is_active',
        'features',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'price' => 'decimal:2',
            'features' => 'array',
        ];
    }

    public function subscriptions(): HasMany
    {
        return $this->hasMany(UserSubscription::class);
    }
}
```

```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class UserSubscription extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'subscription_plan_id',
        'provider',
        'provider_customer_id',
        'provider_subscription_id',
        'provider_order_id',
        'status',
        'trial_ends_at',
        'renews_at',
        'ends_at',
        'cancelled_at',
        'meta',
    ];

    protected function casts(): array
    {
        return [
            'trial_ends_at' => 'datetime',
            'renews_at' => 'datetime',
            'ends_at' => 'datetime',
            'cancelled_at' => 'datetime',
            'meta' => 'array',
        ];
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function plan()
    {
        return $this->belongsTo(SubscriptionPlan::class, 'subscription_plan_id');
    }
}
```

```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class BillingWebhookEvent extends Model
{
    use HasFactory;

    protected $fillable = [
        'provider',
        'event_name',
        'provider_event_id',
        'payload',
        'processed_at',
        'status',
        'error_message',
    ];

    protected function casts(): array
    {
        return [
            'payload' => 'array',
            'processed_at' => 'datetime',
        ];
    }
}
```

- [ ] **Step 4: Run the billing tests to verify they pass**

Run: `php artisan test tests/Feature/Database/BillingSchemaTest.php`

Expected: PASS with billing relationships and webhook persistence covered.

### Task 4: Add Factories And Seeders

**Files:**
- Modify: `database/factories/UserFactory.php`
- Create: `database/factories/ChatbotFactory.php`
- Create: `database/factories/SubscriptionPlanFactory.php`
- Create: `database/factories/UserSubscriptionFactory.php`
- Create: `database/seeders/SubscriptionPlanSeeder.php`
- Modify: `database/seeders/DatabaseSeeder.php`
- Create: `tests/Feature/Database/DatabaseSeederTest.php`

- [ ] **Step 1: Write the failing seeder and factory test**

```php
<?php

namespace Tests\Feature\Database;

use App\Models\SubscriptionPlan;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DatabaseSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_database_seeder_creates_default_admin_and_subscription_plans(): void
    {
        $this->seed();

        $this->assertDatabaseHas('users', [
            'email' => 'admin@ceddyai.com',
            'role' => 'admin',
            'status' => 'active',
        ]);

        $this->assertSame([
            'free',
            'pro',
            'starter',
        ], SubscriptionPlan::query()->orderBy('slug')->pluck('slug')->all());
    }
}
```

- [ ] **Step 2: Run the seeder test to verify it fails**

Run: `php artisan test tests/Feature/Database/DatabaseSeederTest.php`

Expected: FAIL because the seeders and new factory defaults do not exist yet.

- [ ] **Step 3: Add the factories and seeders**

```php
<?php

namespace Database\Factories;

use App\Models\Chatbot;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class ChatbotFactory extends Factory
{
    protected $model = Chatbot::class;

    public function definition(): array
    {
        $name = fake()->unique()->company().' Bot';

        return [
            'user_id' => User::factory(),
            'name' => $name,
            'slug' => Str::slug($name),
            'domain' => fake()->domainName(),
            'description' => fake()->sentence(),
            'is_active' => true,
            'welcome_message' => 'Hello, how can I help?',
            'fallback_message' => 'I do not have that answer yet.',
            'tone' => 'helpful',
            'model' => 'gpt-4.1-mini',
            'instructions' => 'Answer from the provided business context.',
            'company_context' => ['company' => fake()->company()],
            'widget_settings' => ['position' => 'bottom-right'],
            'embed_token' => Str::lower(Str::random(32)),
            'last_trained_at' => now(),
        ];
    }
}
```

```php
<?php

namespace Database\Factories;

use App\Models\SubscriptionPlan;
use Illuminate\Database\Eloquent\Factories\Factory;

class SubscriptionPlanFactory extends Factory
{
    protected $model = SubscriptionPlan::class;

    public function definition(): array
    {
        return [
            'name' => 'Starter',
            'slug' => 'starter',
            'provider' => 'lemonsqueezy',
            'provider_variant_id' => fake()->unique()->numerify('variant_###'),
            'price' => '29.00',
            'billing_interval' => 'monthly',
            'is_active' => true,
            'features' => ['chatbots' => 'unlimited'],
        ];
    }
}
```

```php
<?php

namespace Database\Factories;

use App\Models\SubscriptionPlan;
use App\Models\User;
use App\Models\UserSubscription;
use Illuminate\Database\Eloquent\Factories\Factory;

class UserSubscriptionFactory extends Factory
{
    protected $model = UserSubscription::class;

    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'subscription_plan_id' => SubscriptionPlan::factory(),
            'provider' => 'lemonsqueezy',
            'provider_customer_id' => fake()->uuid(),
            'provider_subscription_id' => fake()->uuid(),
            'provider_order_id' => fake()->uuid(),
            'status' => 'active',
            'trial_ends_at' => now()->addWeek(),
            'renews_at' => now()->addMonth(),
            'ends_at' => null,
            'cancelled_at' => null,
            'meta' => ['source' => 'factory'],
        ];
    }
}
```

```php
<?php

namespace Database\Seeders;

use App\Models\SubscriptionPlan;
use Illuminate\Database\Seeder;

class SubscriptionPlanSeeder extends Seeder
{
    public function run(): void
    {
        collect([
            [
                'name' => 'Free',
                'slug' => 'free',
                'provider' => 'lemonsqueezy',
                'provider_variant_id' => null,
                'price' => '0.00',
                'billing_interval' => 'monthly',
                'is_active' => true,
                'features' => ['chatbots' => 'unlimited'],
            ],
            [
                'name' => 'Starter',
                'slug' => 'starter',
                'provider' => 'lemonsqueezy',
                'provider_variant_id' => null,
                'price' => '29.00',
                'billing_interval' => 'monthly',
                'is_active' => true,
                'features' => ['chatbots' => 'unlimited'],
            ],
            [
                'name' => 'Pro',
                'slug' => 'pro',
                'provider' => 'lemonsqueezy',
                'provider_variant_id' => null,
                'price' => '79.00',
                'billing_interval' => 'monthly',
                'is_active' => true,
                'features' => ['chatbots' => 'unlimited'],
            ],
        ])->each(fn (array $plan) => SubscriptionPlan::query()->updateOrCreate(
            ['slug' => $plan['slug']],
            $plan,
        ));
    }
}
```

```php
<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        User::query()->updateOrCreate(
            ['email' => 'admin@ceddyai.com'],
            [
                'name' => 'Ceddy Admin',
                'password' => 'password',
                'role' => 'admin',
                'status' => 'active',
                'email_verified_at' => now(),
            ],
        );

        $this->call(SubscriptionPlanSeeder::class);
    }
}
```

```php
public function definition(): array
{
    return [
        'name' => fake()->name(),
        'email' => fake()->unique()->safeEmail(),
        'email_verified_at' => now(),
        'password' => static::$password ??= Hash::make('password'),
        'role' => 'user',
        'status' => 'active',
        'last_login_at' => null,
        'remember_token' => Str::random(10),
        'two_factor_secret' => null,
        'two_factor_recovery_codes' => null,
        'two_factor_confirmed_at' => null,
    ];
}
```

- [ ] **Step 4: Run the seeder test**

Run: `php artisan test tests/Feature/Database/DatabaseSeederTest.php`

Expected: PASS with default plans and the admin user seeded.

### Task 5: Full Regression Pass For Phase 1 Database Work

**Files:**
- Verify: `tests/Feature/Database/ChatbotSchemaTest.php`
- Verify: `tests/Feature/Database/BillingSchemaTest.php`
- Verify: `tests/Feature/Database/DatabaseSeederTest.php`
- Verify: `app/Models/User.php`
- Verify: `app/Models/Chatbot.php`
- Verify: `app/Models/UserSubscription.php`

- [ ] **Step 1: Run the focused database test suite**

Run: `php artisan test tests/Feature/Database`

Expected: PASS with all new Phase 1 database tests green.

- [ ] **Step 2: Run the full Laravel test suite to catch regressions**

Run: `php artisan test`

Expected: PASS with the existing auth tests still green.

- [ ] **Step 3: Run formatting on the changed PHP files**

Run: `vendor\\bin\\pint --dirty`

Expected: PASS with Laravel formatting applied to changed files.

- [ ] **Step 4: Re-run the focused database suite after formatting**

Run: `php artisan test tests/Feature/Database`

Expected: PASS again, confirming the code stayed green after formatting.

## Self-Review

Spec coverage check:

- User role/status metadata: covered in Task 1
- Chatbot and FAQ schema: covered in Task 1
- Usage rollups: covered in Task 2
- Subscription plans, subscriptions, and webhooks: covered in Task 3
- Seed data for admin and plans: covered in Task 4
- Basic tests validating schema and relationships: covered in Tasks 1 through 5

Placeholder scan:

- No `TODO`, `TBD`, or unresolved references remain in the plan.
- Commands and file paths are concrete.

Type consistency:

- `User::subscriptions()` maps to `UserSubscription`
- `UserSubscription::plan()` maps to `subscription_plan_id`
- `Chatbot::faqs()` and `Chatbot::usageLogs()` match the planned relation names used in tests

Environment note:

- The current workspace is not attached to a git repository, so commit steps are intentionally omitted until git metadata is available again.

