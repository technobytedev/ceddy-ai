<?php

namespace Tests\Feature\Database;

use App\Models\SubscriptionPlan;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class DatabaseSeederTest extends TestCase
{
    use LazilyRefreshDatabase;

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
