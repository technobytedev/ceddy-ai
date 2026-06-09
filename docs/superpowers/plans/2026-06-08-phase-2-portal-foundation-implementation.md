# Phase 2 Portal Foundation Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Build the role-based portal foundation for Ceddy AI with separate user and admin entry points, protected admin routes, real dashboard pages, role-aware navigation, and initial list pages.

**Architecture:** Keep one authenticated Inertia app shell and split the portal by route groups and backend authorization instead of by duplicate layouts. Use Laravel middleware and Fortify login responses for role-aware access, then layer React/Inertia pages and shared navigation on top of those protected routes.

**Tech Stack:** Laravel 13, Fortify, Inertia React, Wayfinder route helpers, PHPUnit 12, Tailwind CSS, MySQL test database

---

## File Structure

### Existing files to modify

- `bootstrap/app.php`
- `routes/web.php`
- `app/Providers/FortifyServiceProvider.php`
- `app/Http/Middleware/HandleInertiaRequests.php`
- `resources/js/types/auth.ts`
- `resources/js/types/navigation.ts`
- `resources/js/components/app-sidebar.tsx`
- `resources/js/pages/dashboard.tsx`
- `resources/js/routes/index.ts` via Wayfinder generation
- `tests/Feature/DashboardTest.php`

### New backend files to create

- `app/Http/Middleware/EnsureUserIsAdmin.php`
- `app/Http/Responses/LoginResponse.php`
- `app/Http/Controllers/Admin/DashboardController.php`
- `app/Http/Controllers/Admin/UserIndexController.php`
- `app/Http/Controllers/Admin/ChatbotIndexController.php`
- `app/Http/Controllers/User/ChatbotIndexController.php`

### New frontend files to create

- `resources/js/pages/admin/dashboard.tsx`
- `resources/js/pages/admin/users/index.tsx`
- `resources/js/pages/admin/chatbots/index.tsx`
- `resources/js/pages/chatbots/index.tsx`

### New tests to create

- `tests/Feature/Auth/LoginRedirectTest.php`
- `tests/Feature/Admin/AdminAccessTest.php`
- `tests/Feature/Admin/AdminDashboardTest.php`
- `tests/Feature/Admin/AdminUsersIndexTest.php`
- `tests/Feature/Admin/AdminChatbotsIndexTest.php`
- `tests/Feature/User/UserChatbotsIndexTest.php`

### Responsibility map

- `EnsureUserIsAdmin` owns admin-route protection.
- `LoginResponse` owns post-login role redirects.
- Admin controllers own platform-wide dashboard and listing queries.
- User chatbot controller owns owner-scoped chatbot listing queries.
- Shared Inertia middleware and auth types own role exposure to the frontend.
- `app-sidebar.tsx` owns role-aware primary navigation.
- React pages own rendering only; they should consume server-provided props instead of building their own fetch layer in this slice.

### Environment note

This environment’s PHP CLI does not have the SQLite driver enabled, so all verification commands in this plan use the isolated MySQL test database:

```powershell
$env:DB_CONNECTION='mysql'
$env:DB_HOST='127.0.0.1'
$env:DB_PORT='3306'
$env:DB_DATABASE='ceddy_ai_testing'
$env:DB_USERNAME='root'
$env:DB_PASSWORD=''
```

Use those env overrides in every `php artisan test` command below.

### Task 1: Role Access And Login Redirect Foundation

**Files:**
- Create: `app/Http/Middleware/EnsureUserIsAdmin.php`
- Create: `app/Http/Responses/LoginResponse.php`
- Modify: `bootstrap/app.php`
- Modify: `app/Providers/FortifyServiceProvider.php`
- Modify: `app/Http/Middleware/HandleInertiaRequests.php`
- Modify: `resources/js/types/auth.ts`
- Test: `tests/Feature/Auth/LoginRedirectTest.php`
- Test: `tests/Feature/Admin/AdminAccessTest.php`

- [ ] **Step 1: Write the failing login redirect test**

```php
<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LoginRedirectTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_users_are_redirected_to_the_admin_dashboard_after_login(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
        ]);

        $response = $this->post(route('login.store'), [
            'email' => $admin->email,
            'password' => 'password',
        ]);

        $response->assertRedirect(route('admin.dashboard', absolute: false));
    }

    public function test_normal_users_are_redirected_to_the_user_dashboard_after_login(): void
    {
        $user = User::factory()->create([
            'role' => 'user',
        ]);

        $response = $this->post(route('login.store'), [
            'email' => $user->email,
            'password' => 'password',
        ]);

        $response->assertRedirect(route('dashboard', absolute: false));
    }
}
```

- [ ] **Step 2: Write the failing admin access test**

```php
<?php

namespace Tests\Feature\Admin;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_normal_users_cannot_access_admin_dashboard(): void
    {
        $user = User::factory()->create([
            'role' => 'user',
        ]);

        $response = $this->actingAs($user)->get(route('admin.dashboard'));

        $response->assertForbidden();
    }

    public function test_admin_users_can_access_admin_dashboard(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
        ]);

        $response = $this->actingAs($admin)->get(route('admin.dashboard'));

        $response->assertOk();
    }
}
```

- [ ] **Step 3: Run the tests to verify the red state**

Run:

```powershell
$env:DB_CONNECTION='mysql'; $env:DB_HOST='127.0.0.1'; $env:DB_PORT='3306'; $env:DB_DATABASE='ceddy_ai_testing'; $env:DB_USERNAME='root'; $env:DB_PASSWORD=''; php artisan test tests/Feature/Auth/LoginRedirectTest.php tests/Feature/Admin/AdminAccessTest.php
```

Expected:

- FAIL because `admin.dashboard` does not exist yet
- FAIL because login still redirects to the shared dashboard
- FAIL because admin-only middleware is not registered

- [ ] **Step 4: Add the minimal backend role infrastructure**

```php
<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserIsAdmin
{
    public function handle(Request $request, Closure $next): Response
    {
        abort_unless($request->user()?->role === 'admin', Response::HTTP_FORBIDDEN);

        return $next($request);
    }
}
```

```php
<?php

namespace App\Http\Responses;

use Laravel\Fortify\Contracts\LoginResponse as LoginResponseContract;

class LoginResponse implements LoginResponseContract
{
    public function toResponse($request)
    {
        $user = $request->user();

        return redirect()->intended(
            $user?->role === 'admin'
                ? route('admin.dashboard', absolute: false)
                : route('dashboard', absolute: false),
        );
    }
}
```

```php
// bootstrap/app.php
->withMiddleware(function (Middleware $middleware): void {
    $middleware->encryptCookies(except: ['appearance', 'sidebar_state']);

    $middleware->alias([
        'admin' => \App\Http\Middleware\EnsureUserIsAdmin::class,
    ]);

    $middleware->web(append: [
        HandleAppearance::class,
        HandleInertiaRequests::class,
        AddLinkHeadersForPreloadedAssets::class,
    ]);
})
```

```php
// app/Providers/FortifyServiceProvider.php
use App\Http\Responses\LoginResponse;
use Laravel\Fortify\Contracts\LoginResponse as LoginResponseContract;

public function register(): void
{
    $this->app->singleton(LoginResponseContract::class, LoginResponse::class);
}
```

```php
// app/Http/Middleware/HandleInertiaRequests.php
'auth' => [
    'user' => $request->user()
        ? $request->user()->only([
            'id',
            'name',
            'email',
            'role',
            'status',
            'email_verified_at',
            'created_at',
            'updated_at',
        ])
        : null,
],
```

```ts
// resources/js/types/auth.ts
export type User = {
    id: number;
    name: string;
    email: string;
    role: 'admin' | 'user';
    status: 'active' | 'inactive' | 'suspended';
    avatar?: string;
    email_verified_at: string | null;
    two_factor_enabled?: boolean;
    created_at: string;
    updated_at: string;
    [key: string]: unknown;
};
```

- [ ] **Step 5: Run the tests again**

Run:

```powershell
$env:DB_CONNECTION='mysql'; $env:DB_HOST='127.0.0.1'; $env:DB_PORT='3306'; $env:DB_DATABASE='ceddy_ai_testing'; $env:DB_USERNAME='root'; $env:DB_PASSWORD=''; php artisan test tests/Feature/Auth/LoginRedirectTest.php tests/Feature/Admin/AdminAccessTest.php
```

Expected:

- Some assertions still fail until the admin routes/controllers are added in Task 2
- Redirect behavior should now be wired correctly

### Task 2: Add User And Admin Route Groups

**Files:**
- Modify: `routes/web.php`
- Create: `app/Http/Controllers/Admin/DashboardController.php`
- Create: `app/Http/Controllers/Admin/UserIndexController.php`
- Create: `app/Http/Controllers/Admin/ChatbotIndexController.php`
- Create: `app/Http/Controllers/User/ChatbotIndexController.php`
- Test: `tests/Feature/DashboardTest.php`
- Test: `tests/Feature/Admin/AdminAccessTest.php`
- Modify: `resources/js/routes/index.ts` via `php artisan wayfinder:generate`

- [ ] **Step 1: Extend the route tests to define the expected pages**

```php
<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_redirected_to_the_login_page(): void
    {
        $response = $this->get(route('dashboard'));

        $response->assertRedirect(route('login'));
    }

    public function test_authenticated_users_can_visit_the_user_dashboard(): void
    {
        $user = User::factory()->create([
            'role' => 'user',
        ]);

        $response = $this->actingAs($user)->get(route('dashboard'));

        $response->assertOk();
    }

    public function test_authenticated_users_can_visit_their_chatbots_index(): void
    {
        $user = User::factory()->create([
            'role' => 'user',
        ]);

        $response = $this->actingAs($user)->get(route('chatbots.index'));

        $response->assertOk();
    }
}
```

- [ ] **Step 2: Run the dashboard and admin-access tests to verify they fail for missing routes/controllers**

Run:

```powershell
$env:DB_CONNECTION='mysql'; $env:DB_HOST='127.0.0.1'; $env:DB_PORT='3306'; $env:DB_DATABASE='ceddy_ai_testing'; $env:DB_USERNAME='root'; $env:DB_PASSWORD=''; php artisan test tests/Feature/DashboardTest.php tests/Feature/Admin/AdminAccessTest.php
```

Expected:

- FAIL because `admin.dashboard` and `chatbots.index` are not defined or not implemented

- [ ] **Step 3: Add the route groups and minimal controllers**

```php
<?php

use App\Http\Controllers\Admin\ChatbotIndexController;
use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\UserIndexController;
use App\Http\Controllers\User\ChatbotIndexController as UserChatbotIndexController;
use Illuminate\Support\Facades\Route;

Route::inertia('/', 'welcome')->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/dashboard', \Inertia\Controller::class)
        ->defaults('component', 'dashboard')
        ->name('dashboard');

    Route::get('/chatbots', UserChatbotIndexController::class)->name('chatbots.index');
});

Route::middleware(['auth', 'verified', 'admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/dashboard', AdminDashboardController::class)->name('dashboard');
    Route::get('/users', UserIndexController::class)->name('users.index');
    Route::get('/chatbots', ChatbotIndexController::class)->name('chatbots.index');
});
```

```php
<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Chatbot;
use App\Models\User;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __invoke(): Response
    {
        return Inertia::render('admin/dashboard', [
            'stats' => [
                'totalUsers' => User::query()->count(),
                'activeUsers' => User::query()->where('status', 'active')->count(),
                'totalChatbots' => Chatbot::query()->count(),
                'activeChatbots' => Chatbot::query()->where('is_active', true)->count(),
            ],
            'recentUsers' => User::query()->latest()->limit(5)->get(['id', 'name', 'email', 'role', 'status', 'created_at']),
            'recentChatbots' => Chatbot::query()->with('user:id,name,email')->latest()->limit(5)->get(),
        ]);
    }
}
```

```php
<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Inertia\Inertia;
use Inertia\Response;

class UserIndexController extends Controller
{
    public function __invoke(): Response
    {
        return Inertia::render('admin/users/index', [
            'users' => User::query()
                ->withCount('chatbots')
                ->latest()
                ->paginate(10)
                ->through(fn (User $user) => [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'role' => $user->role,
                    'status' => $user->status,
                    'chatbots_count' => $user->chatbots_count,
                    'created_at' => $user->created_at,
                ]),
        ]);
    }
}
```

```php
<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Chatbot;
use Inertia\Inertia;
use Inertia\Response;

class ChatbotIndexController extends Controller
{
    public function __invoke(): Response
    {
        return Inertia::render('admin/chatbots/index', [
            'chatbots' => Chatbot::query()
                ->with('user:id,name,email')
                ->withCount('faqs')
                ->latest()
                ->paginate(10),
        ]);
    }
}
```

```php
<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Models\Chatbot;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ChatbotIndexController extends Controller
{
    public function __invoke(Request $request): Response
    {
        return Inertia::render('chatbots/index', [
            'chatbots' => Chatbot::query()
                ->whereBelongsTo($request->user())
                ->withCount('faqs')
                ->latest()
                ->paginate(10),
        ]);
    }
}
```

- [ ] **Step 4: Regenerate Wayfinder route helpers**

Run:

```powershell
php artisan wayfinder:generate
```

Expected:

- PASS and update `resources/js/routes/index.ts` plus any generated admin helper files

- [ ] **Step 5: Run the route-focused tests again**

Run:

```powershell
$env:DB_CONNECTION='mysql'; $env:DB_HOST='127.0.0.1'; $env:DB_PORT='3306'; $env:DB_DATABASE='ceddy_ai_testing'; $env:DB_USERNAME='root'; $env:DB_PASSWORD=''; php artisan test tests/Feature/DashboardTest.php tests/Feature/Admin/AdminAccessTest.php tests/Feature/Auth/LoginRedirectTest.php
```

Expected:

- PASS for route protection and redirect behavior
- Frontend page assertions can still be minimal until Tasks 3 and 4 add the real pages

### Task 3: Replace Placeholder Dashboards And Add Role-Aware Navigation

**Files:**
- Modify: `resources/js/components/app-sidebar.tsx`
- Create: `resources/js/pages/admin/dashboard.tsx`
- Modify: `resources/js/pages/dashboard.tsx`
- Modify: `resources/js/types/navigation.ts`
- Test: `tests/Feature/Admin/AdminDashboardTest.php`
- Modify: `tests/Feature/DashboardTest.php`

- [ ] **Step 1: Write the failing dashboard page assertions**

```php
<?php

namespace Tests\Feature\Admin;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class AdminDashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_dashboard_renders_platform_metrics(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
        ]);

        $response = $this->actingAs($admin)->get(route('admin.dashboard'));

        $response->assertInertia(fn (Assert $page) => $page
            ->component('admin/dashboard')
            ->has('stats.totalUsers')
            ->has('stats.activeUsers')
            ->has('stats.totalChatbots')
            ->has('stats.activeChatbots')
            ->has('recentUsers')
            ->has('recentChatbots'));
    }
}
```

```php
public function test_authenticated_users_can_visit_the_user_dashboard(): void
{
    $user = User::factory()->create([
        'role' => 'user',
    ]);

    $response = $this->actingAs($user)->get(route('dashboard'));

    $response->assertInertia(fn (Assert $page) => $page
        ->component('dashboard')
        ->has('stats.totalChatbots')
        ->has('stats.activeChatbots')
        ->has('stats.inactiveChatbots')
        ->has('recentChatbots'));
}
```

- [ ] **Step 2: Run the dashboard tests to verify the red state**

Run:

```powershell
$env:DB_CONNECTION='mysql'; $env:DB_HOST='127.0.0.1'; $env:DB_PORT='3306'; $env:DB_DATABASE='ceddy_ai_testing'; $env:DB_USERNAME='root'; $env:DB_PASSWORD=''; php artisan test tests/Feature/DashboardTest.php tests/Feature/Admin/AdminDashboardTest.php
```

Expected:

- FAIL because the user dashboard still renders placeholders
- FAIL because the admin dashboard page component does not exist yet

- [ ] **Step 3: Build the real dashboard pages and role-aware nav**

```tsx
// resources/js/components/app-sidebar.tsx
const userNavItems: NavItem[] = [
    { title: 'Dashboard', href: dashboard(), icon: LayoutGrid },
    { title: 'My Chatbots', href: chatbots.index(), icon: Bot },
];

const adminNavItems: NavItem[] = [
    { title: 'Admin Dashboard', href: admin.dashboard(), icon: LayoutGrid },
    { title: 'Users', href: admin.users.index(), icon: Users },
    { title: 'Chatbots', href: admin.chatbots.index(), icon: Bot },
];

export function AppSidebar() {
    const { auth } = usePage<{
        auth: { user: { role: 'admin' | 'user' } | null };
    }>().props;

    const mainNavItems = auth.user?.role === 'admin' ? adminNavItems : userNavItems;

    // render with role-aware home href and NavMain
}
```

```tsx
// resources/js/pages/dashboard.tsx
import AppLayout from '@/layouts/app-layout';
import { Head } from '@inertiajs/react';
import { dashboard } from '@/routes';

type DashboardProps = {
    stats: {
        totalChatbots: number;
        activeChatbots: number;
        inactiveChatbots: number;
    };
    recentChatbots: Array<{
        id: number;
        name: string;
        domain: string;
        is_active: boolean;
    }>;
};

export default function Dashboard({ stats, recentChatbots }: DashboardProps) {
    return (
        <>
            <Head title="Dashboard" />
            {/* render real stat cards and recent chatbot list */}
        </>
    );
}

Dashboard.layout = {
    breadcrumbs: [{ title: 'Dashboard', href: dashboard() }],
};
```

```tsx
// resources/js/pages/admin/dashboard.tsx
import AppLayout from '@/layouts/app-layout';
import { Head } from '@inertiajs/react';
import { admin } from '@/routes';

type AdminDashboardProps = {
    stats: {
        totalUsers: number;
        activeUsers: number;
        totalChatbots: number;
        activeChatbots: number;
    };
    recentUsers: Array<{ id: number; name: string; email: string; role: string; status: string }>;
    recentChatbots: Array<{ id: number; name: string; domain: string; user: { id: number; name: string; email: string } | null }>;
};

export default function AdminDashboard({ stats, recentUsers, recentChatbots }: AdminDashboardProps) {
    return (
        <>
            <Head title="Admin Dashboard" />
            {/* render platform stat cards and recent activity lists */}
        </>
    );
}

AdminDashboard.layout = {
    breadcrumbs: [{ title: 'Admin Dashboard', href: admin.dashboard() }],
};
```

```ts
// resources/js/types/navigation.ts
export type NavItem = {
    title: string;
    href: NonNullable<InertiaLinkProps['href']>;
    icon?: LucideIcon | null;
    isActive?: boolean;
};
```

- [ ] **Step 4: Run the dashboard tests again**

Run:

```powershell
$env:DB_CONNECTION='mysql'; $env:DB_HOST='127.0.0.1'; $env:DB_PORT='3306'; $env:DB_DATABASE='ceddy_ai_testing'; $env:DB_USERNAME='root'; $env:DB_PASSWORD=''; php artisan test tests/Feature/DashboardTest.php tests/Feature/Admin/AdminDashboardTest.php
```

Expected:

- PASS with the real user and admin dashboards rendering Inertia props

### Task 4: Add User Chatbots And Admin List Pages

**Files:**
- Create: `resources/js/pages/chatbots/index.tsx`
- Create: `resources/js/pages/admin/users/index.tsx`
- Create: `resources/js/pages/admin/chatbots/index.tsx`
- Test: `tests/Feature/User/UserChatbotsIndexTest.php`
- Test: `tests/Feature/Admin/AdminUsersIndexTest.php`
- Test: `tests/Feature/Admin/AdminChatbotsIndexTest.php`

- [ ] **Step 1: Write the failing list-page tests**

```php
<?php

namespace Tests\Feature\User;

use App\Models\Chatbot;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class UserChatbotsIndexTest extends TestCase
{
    use RefreshDatabase;

    public function test_users_only_see_their_own_chatbots(): void
    {
        $user = User::factory()->create(['role' => 'user']);
        $otherUser = User::factory()->create(['role' => 'user']);

        Chatbot::factory()->for($user)->create(['name' => 'My Bot']);
        Chatbot::factory()->for($otherUser)->create(['name' => 'Other Bot']);

        $response = $this->actingAs($user)->get(route('chatbots.index'));

        $response->assertInertia(fn (Assert $page) => $page
            ->component('chatbots/index')
            ->has('chatbots.data', 1)
            ->where('chatbots.data.0.name', 'My Bot'));
    }
}
```

```php
<?php

namespace Tests\Feature\Admin;

use App\Models\Chatbot;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class AdminUsersIndexTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_users_can_view_the_users_index(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $user = User::factory()->create(['role' => 'user']);

        Chatbot::factory()->for($user)->count(2)->create();

        $response = $this->actingAs($admin)->get(route('admin.users.index'));

        $response->assertInertia(fn (Assert $page) => $page
            ->component('admin/users/index')
            ->has('users.data')
            ->where('users.data.0.chatbots_count', fn ($count) => is_int($count)));
    }
}
```

```php
<?php

namespace Tests\Feature\Admin;

use App\Models\Chatbot;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class AdminChatbotsIndexTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_users_can_view_all_chatbots_with_owner_data(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $owner = User::factory()->create(['role' => 'user', 'name' => 'Owner Name']);

        Chatbot::factory()->for($owner)->create(['name' => 'Owner Bot']);

        $response = $this->actingAs($admin)->get(route('admin.chatbots.index'));

        $response->assertInertia(fn (Assert $page) => $page
            ->component('admin/chatbots/index')
            ->has('chatbots.data', 1)
            ->where('chatbots.data.0.name', 'Owner Bot')
            ->where('chatbots.data.0.user.name', 'Owner Name'));
    }
}
```

- [ ] **Step 2: Run the list-page tests to verify they fail**

Run:

```powershell
$env:DB_CONNECTION='mysql'; $env:DB_HOST='127.0.0.1'; $env:DB_PORT='3306'; $env:DB_DATABASE='ceddy_ai_testing'; $env:DB_USERNAME='root'; $env:DB_PASSWORD=''; php artisan test tests/Feature/User/UserChatbotsIndexTest.php tests/Feature/Admin/AdminUsersIndexTest.php tests/Feature/Admin/AdminChatbotsIndexTest.php
```

Expected:

- FAIL because the React page components do not exist yet

- [ ] **Step 3: Add the initial list pages**

```tsx
// resources/js/pages/chatbots/index.tsx
import AppLayout from '@/layouts/app-layout';
import { Head } from '@inertiajs/react';
import { chatbots } from '@/routes';

export default function UserChatbotsIndex({ chatbots: chatbotsPaginator }) {
    return (
        <>
            <Head title="My Chatbots" />
            {/* render owner-scoped chatbot list with status/domain/faq count */}
        </>
    );
}

UserChatbotsIndex.layout = {
    breadcrumbs: [{ title: 'My Chatbots', href: chatbots.index() }],
};
```

```tsx
// resources/js/pages/admin/users/index.tsx
import AppLayout from '@/layouts/app-layout';
import { Head } from '@inertiajs/react';
import { admin } from '@/routes';

export default function AdminUsersIndex({ users }) {
    return (
        <>
            <Head title="Users" />
            {/* render users table with chatbot counts */}
        </>
    );
}

AdminUsersIndex.layout = {
    breadcrumbs: [
        { title: 'Admin Dashboard', href: admin.dashboard() },
        { title: 'Users', href: admin.users.index() },
    ],
};
```

```tsx
// resources/js/pages/admin/chatbots/index.tsx
import AppLayout from '@/layouts/app-layout';
import { Head } from '@inertiajs/react';
import { admin } from '@/routes';

export default function AdminChatbotsIndex({ chatbots }) {
    return (
        <>
            <Head title="Chatbots" />
            {/* render chatbot table with owner/domain/status */}
        </>
    );
}

AdminChatbotsIndex.layout = {
    breadcrumbs: [
        { title: 'Admin Dashboard', href: admin.dashboard() },
        { title: 'Chatbots', href: admin.chatbots.index() },
    ],
};
```

- [ ] **Step 4: Run the list-page tests again**

Run:

```powershell
$env:DB_CONNECTION='mysql'; $env:DB_HOST='127.0.0.1'; $env:DB_PORT='3306'; $env:DB_DATABASE='ceddy_ai_testing'; $env:DB_USERNAME='root'; $env:DB_PASSWORD=''; php artisan test tests/Feature/User/UserChatbotsIndexTest.php tests/Feature/Admin/AdminUsersIndexTest.php tests/Feature/Admin/AdminChatbotsIndexTest.php
```

Expected:

- PASS with owner scoping and admin-global listings working

### Task 5: Full Portal-Foundation Verification

**Files:**
- Verify: `tests/Feature/Auth/LoginRedirectTest.php`
- Verify: `tests/Feature/Admin/AdminAccessTest.php`
- Verify: `tests/Feature/Admin/AdminDashboardTest.php`
- Verify: `tests/Feature/Admin/AdminUsersIndexTest.php`
- Verify: `tests/Feature/Admin/AdminChatbotsIndexTest.php`
- Verify: `tests/Feature/User/UserChatbotsIndexTest.php`
- Verify: `tests/Feature/DashboardTest.php`

- [ ] **Step 1: Run the focused portal-foundation suite**

Run:

```powershell
$env:DB_CONNECTION='mysql'; $env:DB_HOST='127.0.0.1'; $env:DB_PORT='3306'; $env:DB_DATABASE='ceddy_ai_testing'; $env:DB_USERNAME='root'; $env:DB_PASSWORD=''; php artisan test tests/Feature/Auth/LoginRedirectTest.php tests/Feature/Admin/AdminAccessTest.php tests/Feature/Admin/AdminDashboardTest.php tests/Feature/Admin/AdminUsersIndexTest.php tests/Feature/Admin/AdminChatbotsIndexTest.php tests/Feature/User/UserChatbotsIndexTest.php tests/Feature/DashboardTest.php
```

Expected:

- PASS with all role-based portal tests green

- [ ] **Step 2: Regenerate Wayfinder again after final routes settle**

Run:

```powershell
php artisan wayfinder:generate
```

Expected:

- PASS and update generated route helpers for all new portal routes

- [ ] **Step 3: Run formatting on the changed PHP and TS/TSX files**

Run:

```powershell
vendor\bin\pint --dirty
npm run format
```

Expected:

- PASS with Laravel PHP formatting and repo frontend formatting applied

- [ ] **Step 4: Re-run the focused portal suite after formatting**

Run:

```powershell
$env:DB_CONNECTION='mysql'; $env:DB_HOST='127.0.0.1'; $env:DB_PORT='3306'; $env:DB_DATABASE='ceddy_ai_testing'; $env:DB_USERNAME='root'; $env:DB_PASSWORD=''; php artisan test tests/Feature/Auth/LoginRedirectTest.php tests/Feature/Admin/AdminAccessTest.php tests/Feature/Admin/AdminDashboardTest.php tests/Feature/Admin/AdminUsersIndexTest.php tests/Feature/Admin/AdminChatbotsIndexTest.php tests/Feature/User/UserChatbotsIndexTest.php tests/Feature/DashboardTest.php
```

Expected:

- PASS again, confirming the slice stayed green

- [ ] **Step 5: Run the full Laravel test suite**

Run:

```powershell
$env:DB_CONNECTION='mysql'; $env:DB_HOST='127.0.0.1'; $env:DB_PORT='3306'; $env:DB_DATABASE='ceddy_ai_testing'; $env:DB_USERNAME='root'; $env:DB_PASSWORD=''; php artisan test
```

Expected:

- PASS with no regressions to auth/settings behavior

## Self-Review

Spec coverage check:

- role-based route split: covered in Tasks 1 and 2
- shared shell with role-aware navigation: covered in Task 3
- user and admin dashboards: covered in Task 3
- user chatbots, admin users, and admin chatbots list pages: covered in Task 4
- backend role protection and login redirect behavior: covered in Tasks 1 and 2

Placeholder scan:

- No `TODO`, `TBD`, or unresolved step markers remain.
- Every task includes concrete files, commands, and example code.

Type consistency:

- `role` remains `'admin' | 'user'` across middleware, auth typing, and page logic
- admin routes use `admin.dashboard`, `admin.users.index`, and `admin.chatbots.index`
- user chatbot route uses `chatbots.index`

Environment note:

- This workspace still does not have a usable git repository attached, so commit steps are intentionally omitted.
- Verification commands must use the MySQL test database env overrides because SQLite is unavailable in this PHP CLI.

