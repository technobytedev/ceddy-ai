<?php

namespace Database\Factories;

use App\Models\SubscriptionPlan;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SubscriptionPlan>
 */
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
