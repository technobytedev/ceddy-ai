<?php

namespace Tests\Feature\Database;

use App\Models\BillingWebhookEvent;
use App\Models\SubscriptionPlan;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class BillingSchemaTest extends TestCase
{
    use LazilyRefreshDatabase;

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
