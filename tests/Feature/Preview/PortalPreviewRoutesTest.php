<?php

namespace Tests\Feature\Preview;

use App\Models\Chatbot;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PortalPreviewRoutesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    public function test_guests_are_redirected_from_preview_routes(): void
    {
        $this->get('/chatbots')->assertRedirect(route('login'));
        $this->get('/admin/dashboard')->assertRedirect(route('login'));
    }

    public function test_guests_can_open_the_public_pricing_preview(): void
    {
        $this->get('/pricing')->assertOk();
    }

    public function test_authenticated_users_can_open_user_preview_routes(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get('/dashboard')
            ->assertOk();

        $this->actingAs($user)
            ->get('/dashboard?demo=1&demo_role=user')
            ->assertOk();

        $this->actingAs($user)
            ->get('/chatbots')
            ->assertOk();

        $this->actingAs($user)
            ->get('/chatbots?demo=1&demo_role=user')
            ->assertOk();

        $this->actingAs($user)
            ->get('/chatbots/create?demo=1&demo_role=user')
            ->assertOk();

        $this->actingAs($user)
            ->get('/usage?demo=1&demo_role=user')
            ->assertOk();

        $this->actingAs($user)
            ->get('/billing?demo=1&demo_role=user')
            ->assertOk();
    }

    public function test_authenticated_users_can_open_admin_preview_routes_in_demo_mode(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get('/admin/dashboard')
            ->assertOk();

        $this->actingAs($user)
            ->get('/admin/dashboard?demo=1&demo_role=admin')
            ->assertOk();

        $this->actingAs($user)
            ->get('/admin/users?demo=1&demo_role=admin')
            ->assertOk();

        $this->actingAs($user)
            ->get('/admin/chatbots?demo=1&demo_role=admin')
            ->assertOk();

        $this->actingAs($user)
            ->get('/admin/billing?demo=1&demo_role=admin')
            ->assertOk();

        $this->actingAs($user)
            ->get('/admin/settings?demo=1&demo_role=admin')
            ->assertOk();
    }

    public function test_authenticated_users_can_open_the_widget_preview_route(): void
    {
        $user = User::factory()->create();
        $chatbot = Chatbot::factory()->for($user)->create();

        $this->actingAs($user)
            ->get("/chatbots/{$chatbot->id}/preview")
            ->assertOk();
    }
}
