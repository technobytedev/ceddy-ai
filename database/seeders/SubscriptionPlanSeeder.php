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
