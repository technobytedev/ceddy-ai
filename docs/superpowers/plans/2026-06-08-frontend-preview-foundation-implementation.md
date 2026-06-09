# Frontend Preview Foundation Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Build the first working slice of the frontend preview so all planned user/admin preview URLs exist and render navigable Inertia pages with demo-aware UI scaffolding.

**Architecture:** Add authenticated preview routes that render real Inertia pages, expose demo-mode context through shared props, and back the pages with a centralized preview data layer. Keep the route map and page props close to final production shapes so later backend wiring replaces preview data instead of rewriting the UI.

**Tech Stack:** Laravel 13, Inertia.js v3, React 19, TypeScript, Wayfinder, PHPUnit 12

---

## File Structure

### Existing files to modify

- `routes/web.php`
- `app/Http/Middleware/HandleInertiaRequests.php`
- `resources/js/components/app-sidebar.tsx`
- `resources/js/pages/dashboard.tsx`
- `resources/js/types/auth.ts`
- `resources/js/types/index.ts`
- `tests/Feature/DashboardTest.php`

### New files to create

- `app/Support/Preview/PreviewData.php`
- `resources/js/components/preview/demo-role-switcher.tsx`
- `resources/js/components/preview/page-header.tsx`
- `resources/js/components/preview/stat-card.tsx`
- `resources/js/pages/chatbots/index.tsx`
- `resources/js/pages/chatbots/create.tsx`
- `resources/js/pages/chatbots/show.tsx`
- `resources/js/pages/chatbots/edit.tsx`
- `resources/js/pages/usage.tsx`
- `resources/js/pages/billing.tsx`
- `resources/js/pages/admin/dashboard.tsx`
- `resources/js/pages/admin/users/index.tsx`
- `resources/js/pages/admin/users/show.tsx`
- `resources/js/pages/admin/chatbots/index.tsx`
- `resources/js/pages/admin/chatbots/show.tsx`
- `resources/js/pages/admin/billing.tsx`
- `resources/js/pages/admin/settings.tsx`
- `tests/Feature/Preview/PortalPreviewRoutesTest.php`

### Responsibility map

- `PreviewData.php` owns reusable sample props for user/admin preview pages.
- `routes/web.php` registers the preview route map and injects demo props through closures.
- `HandleInertiaRequests.php` shares demo-mode metadata and effective role with the frontend shell.
- Preview page components render realistic SaaS screens using the shared preview data contract.
- Shared preview UI components keep repeated card/header/switcher markup small and reusable.
- Feature tests verify the new routes are registered and accessible for authenticated users.

### Task 1: Add Failing Route Coverage For Preview Pages

**Files:**
- Create: `tests/Feature/Preview/PortalPreviewRoutesTest.php`

- [ ] **Step 1: Write the failing route smoke tests**

```php
<?php

namespace Tests\Feature\Preview;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PortalPreviewRoutesTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_redirected_from_preview_routes(): void
    {
        $this->get('/chatbots')->assertRedirect(route('login'));
        $this->get('/admin/dashboard')->assertRedirect(route('login'));
    }

    public function test_authenticated_users_can_open_user_preview_routes(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get('/dashboard?demo=1&demo_role=user')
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
}
```

- [ ] **Step 2: Run the new test to verify it fails**

Run: `php artisan test tests/Feature/Preview/PortalPreviewRoutesTest.php`

Expected: FAIL with `404` responses for `/chatbots` and `/admin/dashboard` because the routes and pages do not exist yet.

### Task 2: Add Demo Preview Data And Shared Context

**Files:**
- Create: `app/Support/Preview/PreviewData.php`
- Modify: `app/Http/Middleware/HandleInertiaRequests.php`
- Modify: `resources/js/types/auth.ts`
- Modify: `resources/js/types/index.ts`

- [ ] **Step 1: Add the preview data provider**

```php
<?php

namespace App\Support\Preview;

class PreviewData
{
    public static function shared(string $role = 'user'): array
    {
        return [
            'role' => $role,
            'roles' => ['user', 'admin'],
        ];
    }

    public static function userDashboard(): array
    {
        return [
            'stats' => [
                ['label' => 'Total Chatbots', 'value' => '4'],
                ['label' => 'Active Chatbots', 'value' => '3'],
                ['label' => 'Monthly Conversations', 'value' => '1,284'],
            ],
            'recentChatbots' => [
                ['name' => 'Support Bot', 'domain' => 'ceddyai.com', 'status' => 'active'],
                ['name' => 'Sales Bot', 'domain' => 'pricing.ceddyai.com', 'status' => 'draft'],
            ],
        ];
    }

    public static function adminDashboard(): array
    {
        return [
            'stats' => [
                ['label' => 'Total Users', 'value' => '248'],
                ['label' => 'Active Chatbots', 'value' => '612'],
                ['label' => 'MRR Preview', 'value' => '$8,420'],
            ],
            'recentUsers' => [
                ['name' => 'Acme Inc', 'email' => 'ops@acme.test'],
                ['name' => 'Northwind', 'email' => 'hello@northwind.test'],
            ],
        ];
    }
}
```

- [ ] **Step 2: Share demo-mode context through Inertia**

```php
<?php

namespace App\Http\Middleware;

use App\Support\Preview\PreviewData;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    protected $rootView = 'app';

    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    public function share(Request $request): array
    {
        $demoEnabled = $request->boolean('demo');
        $demoRole = $request->string('demo_role')->toString();
        $effectiveRole = in_array($demoRole, ['admin', 'user'], true)
            ? $demoRole
            : ($request->user()?->role ?? 'user');

        return [
            ...parent::share($request),
            'name' => config('app.name'),
            'auth' => [
                'user' => $request->user(),
                'demo' => [
                    'enabled' => $demoEnabled,
                    'role' => $effectiveRole,
                    'context' => PreviewData::shared($effectiveRole),
                ],
            ],
            'sidebarOpen' => ! $request->hasCookie('sidebar_state') || $request->cookie('sidebar_state') === 'true',
        ];
    }
}
```

- [ ] **Step 3: Update frontend auth types**

```ts
export type User = {
    id: number;
    name: string;
    email: string;
    role?: 'admin' | 'user';
    status?: 'active' | 'inactive' | 'suspended';
    avatar?: string;
    email_verified_at: string | null;
    two_factor_enabled?: boolean;
    created_at: string;
    updated_at: string;
    [key: string]: unknown;
};

export type DemoContext = {
    enabled: boolean;
    role: 'admin' | 'user';
    context: {
        role: 'admin' | 'user';
        roles: Array<'admin' | 'user'>;
    };
};

export type Auth = {
    user: User;
    demo: DemoContext;
};
```

- [ ] **Step 4: Re-export the new types**

```ts
export type * from './auth';
export type * from './navigation';
export type * from './ui';
```

### Task 3: Register Real Preview Routes

**Files:**
- Modify: `routes/web.php`

- [ ] **Step 1: Replace the single-route authenticated group with the preview route map**

```php
<?php

use App\Support\Preview\PreviewData;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::inertia('/', 'welcome')->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('dashboard', fn () => Inertia::render('dashboard', PreviewData::userDashboard()))
        ->name('dashboard');

    Route::get('chatbots', fn () => Inertia::render('chatbots/index', [
        'chatbots' => PreviewData::userChatbots(),
    ]))->name('chatbots.index');

    Route::get('chatbots/create', fn () => Inertia::render('chatbots/create', [
        'chatbot' => PreviewData::chatbotForm(),
    ]))->name('chatbots.create');

    Route::get('chatbots/{chatbot}', fn (string $chatbot) => Inertia::render('chatbots/show', [
        'chatbot' => PreviewData::chatbotDetail($chatbot),
    ]))->name('chatbots.show');

    Route::get('chatbots/{chatbot}/edit', fn (string $chatbot) => Inertia::render('chatbots/edit', [
        'chatbot' => PreviewData::chatbotDetail($chatbot),
    ]))->name('chatbots.edit');

    Route::get('usage', fn () => Inertia::render('usage', [
        'summary' => PreviewData::usageSummary(),
    ]))->name('usage');

    Route::get('billing', fn () => Inertia::render('billing', [
        'billing' => PreviewData::billing(),
    ]))->name('billing');

    Route::prefix('admin')->name('admin.')->group(function () {
        Route::get('dashboard', fn () => Inertia::render('admin/dashboard', PreviewData::adminDashboard()))
            ->name('dashboard');

        Route::get('users', fn () => Inertia::render('admin/users/index', [
            'users' => PreviewData::adminUsers(),
        ]))->name('users.index');

        Route::get('users/{user}', fn (string $user) => Inertia::render('admin/users/show', [
            'user' => PreviewData::adminUserDetail($user),
        ]))->name('users.show');

        Route::get('chatbots', fn () => Inertia::render('admin/chatbots/index', [
            'chatbots' => PreviewData::adminChatbots(),
        ]))->name('chatbots.index');

        Route::get('chatbots/{chatbot}', fn (string $chatbot) => Inertia::render('admin/chatbots/show', [
            'chatbot' => PreviewData::adminChatbotDetail($chatbot),
        ]))->name('chatbots.show');

        Route::get('billing', fn () => Inertia::render('admin/billing', [
            'billing' => PreviewData::adminBilling(),
        ]))->name('billing');

        Route::get('settings', fn () => Inertia::render('admin/settings', [
            'settings' => PreviewData::adminSettings(),
        ]))->name('settings');
    });
});

require __DIR__.'/settings.php';
```

- [ ] **Step 2: Extend `PreviewData` with the route-backed datasets**

```php
public static function userChatbots(): array { /* return 3 preview chatbots */ }
public static function chatbotForm(): array { /* return initial form state */ }
public static function chatbotDetail(string $chatbot): array { /* return detail payload */ }
public static function usageSummary(): array { /* return chart/table summary */ }
public static function billing(): array { /* return plan + invoices preview */ }
public static function adminUsers(): array { /* return preview user rows */ }
public static function adminUserDetail(string $user): array { /* return preview user detail */ }
public static function adminChatbots(): array { /* return preview chatbot rows */ }
public static function adminChatbotDetail(string $chatbot): array { /* return preview chatbot detail */ }
public static function adminBilling(): array { /* return preview platform billing summary */ }
public static function adminSettings(): array { /* return preview settings sections */ }
```

- [ ] **Step 3: Run the route smoke test again**

Run: `php artisan test tests/Feature/Preview/PortalPreviewRoutesTest.php`

Expected: FAIL because the Inertia page components do not exist yet, but the `404` route failures should be gone.

### Task 4: Build Shared Preview UI Components

**Files:**
- Create: `resources/js/components/preview/demo-role-switcher.tsx`
- Create: `resources/js/components/preview/page-header.tsx`
- Create: `resources/js/components/preview/stat-card.tsx`

- [ ] **Step 1: Add a reusable page header**

```tsx
type PageHeaderProps = {
    eyebrow?: string;
    title: string;
    description: string;
    actions?: React.ReactNode;
};

export function PageHeader({ eyebrow, title, description, actions }: PageHeaderProps) {
    return (
        <div className="flex flex-col gap-4 rounded-3xl border border-sidebar-border/70 bg-background/70 p-6 md:flex-row md:items-end md:justify-between">
            <div className="space-y-2">
                {eyebrow ? <p className="text-xs font-semibold uppercase tracking-[0.24em] text-muted-foreground">{eyebrow}</p> : null}
                <div className="space-y-1">
                    <h1 className="font-serif text-3xl tracking-tight text-foreground">{title}</h1>
                    <p className="max-w-2xl text-sm text-muted-foreground">{description}</p>
                </div>
            </div>
            {actions ? <div className="flex items-center gap-3">{actions}</div> : null}
        </div>
    );
}
```

- [ ] **Step 2: Add a compact stat card**

```tsx
type StatCardProps = {
    label: string;
    value: string;
    hint?: string;
};

export function StatCard({ label, value, hint }: StatCardProps) {
    return (
        <div className="rounded-3xl border border-sidebar-border/70 bg-card p-5 shadow-sm">
            <p className="text-sm text-muted-foreground">{label}</p>
            <p className="mt-3 text-3xl font-semibold tracking-tight">{value}</p>
            {hint ? <p className="mt-2 text-xs text-muted-foreground">{hint}</p> : null}
        </div>
    );
}
```

- [ ] **Step 3: Add the demo role switcher**

```tsx
import { Link, usePage } from '@inertiajs/react';
import { Shield, UserRound } from 'lucide-react';

export function DemoRoleSwitcher() {
    const { auth } = usePage<{ auth: { demo: { enabled: boolean; role: 'admin' | 'user' } } }>().props;

    if (!auth.demo.enabled) {
        return null;
    }

    return (
        <div className="flex items-center gap-2 rounded-full border border-dashed border-sidebar-border/70 bg-background/80 p-1">
            <Link
                href="/dashboard?demo=1&demo_role=user"
                className={`inline-flex items-center gap-2 rounded-full px-3 py-1.5 text-xs font-medium ${auth.demo.role === 'user' ? 'bg-foreground text-background' : 'text-muted-foreground'}`}
            >
                <UserRound className="size-3.5" />
                User
            </Link>
            <Link
                href="/admin/dashboard?demo=1&demo_role=admin"
                className={`inline-flex items-center gap-2 rounded-full px-3 py-1.5 text-xs font-medium ${auth.demo.role === 'admin' ? 'bg-foreground text-background' : 'text-muted-foreground'}`}
            >
                <Shield className="size-3.5" />
                Admin
            </Link>
        </div>
    );
}
```

### Task 5: Replace Placeholder Pages With Real Preview Screens

**Files:**
- Modify: `resources/js/pages/dashboard.tsx`
- Create: `resources/js/pages/chatbots/index.tsx`
- Create: `resources/js/pages/chatbots/create.tsx`
- Create: `resources/js/pages/chatbots/show.tsx`
- Create: `resources/js/pages/chatbots/edit.tsx`
- Create: `resources/js/pages/usage.tsx`
- Create: `resources/js/pages/billing.tsx`
- Create: `resources/js/pages/admin/dashboard.tsx`
- Create: `resources/js/pages/admin/users/index.tsx`
- Create: `resources/js/pages/admin/users/show.tsx`
- Create: `resources/js/pages/admin/chatbots/index.tsx`
- Create: `resources/js/pages/admin/chatbots/show.tsx`
- Create: `resources/js/pages/admin/billing.tsx`
- Create: `resources/js/pages/admin/settings.tsx`

- [ ] **Step 1: Replace the current placeholder dashboard**

```tsx
import { Head } from '@inertiajs/react';
import { DemoRoleSwitcher } from '@/components/preview/demo-role-switcher';
import { PageHeader } from '@/components/preview/page-header';
import { StatCard } from '@/components/preview/stat-card';
import AppLayout from '@/layouts/app-layout';
import { dashboard } from '@/routes';

export default function Dashboard({ stats, recentChatbots }) {
    return (
        <>
            <Head title="Dashboard" />
            <div className="flex flex-1 flex-col gap-6 p-4">
                <PageHeader
                    eyebrow="Preview Mode"
                    title="Your chatbot command center"
                    description="Review performance, recent launches, and the next steps for each bot."
                    actions={<DemoRoleSwitcher />}
                />
                <div className="grid gap-4 md:grid-cols-3">
                    {stats.map((stat) => (
                        <StatCard key={stat.label} label={stat.label} value={stat.value} />
                    ))}
                </div>
                <section className="rounded-3xl border border-sidebar-border/70 bg-card p-6">
                    <h2 className="text-lg font-semibold">Recent chatbots</h2>
                    <div className="mt-4 grid gap-3">
                        {recentChatbots.map((chatbot) => (
                            <div key={chatbot.name} className="rounded-2xl border border-sidebar-border/70 px-4 py-3">
                                <p className="font-medium">{chatbot.name}</p>
                                <p className="text-sm text-muted-foreground">{chatbot.domain}</p>
                            </div>
                        ))}
                    </div>
                </section>
            </div>
        </>
    );
}

Dashboard.layout = (page: React.ReactNode) => (
    <AppLayout breadcrumbs={[{ title: 'Dashboard', href: dashboard() }]}>{page}</AppLayout>
);
```

- [ ] **Step 2: Add user preview pages with consistent layout**

```tsx
// Each new page should:
// - import Head
// - import AppLayout
// - import PageHeader
// - set a matching breadcrumb using generated route helpers
// - render realistic cards, form shells, and data tables from props
```

- [ ] **Step 3: Add admin preview pages with consistent layout**

```tsx
// Each admin page should:
// - use the same shared app layout
// - render the DemoRoleSwitcher in the header
// - use platform-oriented headings and lists
// - consume preview props from PreviewData
```

- [ ] **Step 4: Run the route smoke tests again**

Run: `php artisan test tests/Feature/Preview/PortalPreviewRoutesTest.php`

Expected: PASS

### Task 6: Update Shell Navigation And Verify The Preview Flow

**Files:**
- Modify: `resources/js/components/app-sidebar.tsx`
- Modify: `tests/Feature/DashboardTest.php`

- [ ] **Step 1: Make the sidebar role-aware**

```tsx
import { usePage } from '@inertiajs/react';
import { CreditCard, LayoutGrid, MessageSquareText, Settings2, Users } from 'lucide-react';

const userNavItems = [
    { title: 'Dashboard', href: dashboard(), icon: LayoutGrid },
    { title: 'My Chatbots', href: chatbotsIndex(), icon: MessageSquareText },
    { title: 'Usage', href: usage(), icon: LayoutGrid },
    { title: 'Billing', href: billing(), icon: CreditCard },
];

const adminNavItems = [
    { title: 'Admin Dashboard', href: adminDashboard(), icon: LayoutGrid },
    { title: 'Users', href: adminUsersIndex(), icon: Users },
    { title: 'Chatbots', href: adminChatbotsIndex(), icon: MessageSquareText },
    { title: 'Billing', href: adminBilling(), icon: CreditCard },
    { title: 'Settings', href: adminSettings(), icon: Settings2 },
];
```

- [ ] **Step 2: Expand dashboard route tests to assert the new preview pages are reachable**

```php
public function test_authenticated_users_can_visit_the_dashboard(): void
{
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(route('dashboard', ['demo' => 1, 'demo_role' => 'user']))
        ->assertOk();

    $this->actingAs($user)
        ->get(route('admin.dashboard', ['demo' => 1, 'demo_role' => 'admin']))
        ->assertOk();
}
```

- [ ] **Step 3: Regenerate Wayfinder routes**

Run: `php artisan wayfinder:generate --no-interaction`

Expected: `resources/js/routes` updates to include the new named routes.

- [ ] **Step 4: Run the targeted test suite**

Run: `php artisan test tests/Feature/Preview/PortalPreviewRoutesTest.php tests/Feature/DashboardTest.php`

Expected: PASS

- [ ] **Step 5: Run frontend verification**

Run: `npm run types:check`

Expected: PASS

- [ ] **Step 6: Commit**

```bash
git add routes/web.php app/Http/Middleware/HandleInertiaRequests.php app/Support/Preview/PreviewData.php resources/js/components/app-sidebar.tsx resources/js/components/preview resources/js/pages/chatbots resources/js/pages/admin resources/js/pages/dashboard.tsx resources/js/pages/usage.tsx resources/js/pages/billing.tsx resources/js/types/auth.ts resources/js/types/index.ts tests/Feature/Preview/PortalPreviewRoutesTest.php tests/Feature/DashboardTest.php
git commit -m "feat: add frontend preview foundation routes"
```
