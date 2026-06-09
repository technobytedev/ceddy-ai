<?php

namespace Database\Factories;

use App\Models\SubscriptionPlan;
use App\Models\User;
use App\Models\UserSubscription;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<UserSubscription>
 */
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
