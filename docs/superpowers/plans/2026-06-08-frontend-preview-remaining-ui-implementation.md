# Frontend Preview Remaining UI Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Finish the remaining UI-first preview surfaces so the product includes public pricing, in-app widget preview, and stronger demo-mode framing across the shell.

**Architecture:** Extend the current preview route map with one public pricing page and one authenticated widget-preview page, then reuse the centralized `PreviewData` provider for pricing plans and sample chat transcripts. Add lightweight shell cues so demo mode is obvious and navigation between preview flows feels intentional.

**Tech Stack:** Laravel 13, Inertia.js v3, React 19, TypeScript, Wayfinder, PHPUnit 12

---

## File Structure

### Existing files to modify

- `routes/web.php`
- `app/Support/Preview/PreviewData.php`
- `resources/js/components/app-sidebar-header.tsx`
- `resources/js/pages/chatbots/show.tsx`
- `resources/js/pages/billing.tsx`
- `resources/js/pages/welcome.tsx`
- `tests/Feature/Preview/PortalPreviewRoutesTest.php`

### New files to create

- `resources/js/components/preview/demo-status-banner.tsx`
- `resources/js/components/preview/widget-preview.tsx`
- `resources/js/pages/pricing.tsx`
- `resources/js/pages/chatbots/preview.tsx`

### Responsibility map

- `PreviewData.php` gains pricing and widget-preview sample payloads.
- `routes/web.php` registers the new preview routes.
- `demo-status-banner.tsx` makes demo state visible in the shell.
- `widget-preview.tsx` centralizes the chat widget preview UI.
- `pricing.tsx` and `chatbots/preview.tsx` provide the remaining preview destinations.
- Tests verify the new URLs are reachable.

### Task 1: Add failing route coverage for pricing and widget preview

**Files:**
- Modify: `tests/Feature/Preview/PortalPreviewRoutesTest.php`

- [ ] **Step 1: Add failing route tests for the remaining preview pages**

```php
public function test_guests_can_open_the_public_pricing_preview(): void
{
    $this->get('/pricing')->assertOk();
}

public function test_authenticated_users_can_open_the_widget_preview_route(): void
{
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get('/chatbots/support-bot/preview')
        ->assertOk();
}
```

- [ ] **Step 2: Run the test to verify it fails**

Run: `php artisan test tests/Feature/Preview/PortalPreviewRoutesTest.php`

Expected: FAIL with `404` for `/pricing` and `/chatbots/support-bot/preview`.

### Task 2: Extend preview data and routes

**Files:**
- Modify: `app/Support/Preview/PreviewData.php`
- Modify: `routes/web.php`

- [ ] **Step 1: Add pricing and widget-preview payloads to `PreviewData`**

```php
public static function pricing(): array { /* plan cards + feature grid */ }
public static function widgetPreview(string $chatbot): array { /* transcript + suggestions + branding */ }
```

- [ ] **Step 2: Register `/pricing` and `/chatbots/{chatbot}/preview`**

```php
Route::get('pricing', fn () => Inertia::render('pricing', [
    'pricing' => PreviewData::pricing(),
]))->name('pricing');

Route::get('chatbots/{chatbot}/preview', fn (string $chatbot) => Inertia::render('chatbots/preview', [
    'preview' => PreviewData::widgetPreview($chatbot),
]))->name('chatbots.preview');
```

- [ ] **Step 3: Run the route test again**

Run: `php artisan test tests/Feature/Preview/PortalPreviewRoutesTest.php`

Expected: route failures gone, page-component failures next if any.

### Task 3: Build the remaining preview UI components and pages

**Files:**
- Create: `resources/js/components/preview/demo-status-banner.tsx`
- Create: `resources/js/components/preview/widget-preview.tsx`
- Create: `resources/js/pages/pricing.tsx`
- Create: `resources/js/pages/chatbots/preview.tsx`
- Modify: `resources/js/pages/chatbots/show.tsx`
- Modify: `resources/js/pages/billing.tsx`
- Modify: `resources/js/pages/welcome.tsx`

- [ ] **Step 1: Add a shell-level demo banner**

```tsx
// compact banner showing preview mode, active role, and links to switch or exit
```

- [ ] **Step 2: Add the reusable widget preview component**

```tsx
// floating launcher, open chat panel, sample messages, suggested prompts
```

- [ ] **Step 3: Add the public pricing page**

```tsx
// hero, plan cards, feature comparison, CTA section
```

- [ ] **Step 4: Add the chatbot widget preview page**

```tsx
// page header + widget-preview component + embed guidance
```

- [ ] **Step 5: Link existing pages into the new preview flow**

```tsx
// chatbot details links to widget preview
// billing links to pricing comparison
// welcome page links to pricing
```

### Task 4: Surface demo status in the shell and regenerate routes

**Files:**
- Modify: `resources/js/components/app-sidebar-header.tsx`

- [ ] **Step 1: Render the demo banner in the authenticated shell**

```tsx
// show only when preview/demo mode is active
```

- [ ] **Step 2: Regenerate Wayfinder routes**

Run: `php artisan wayfinder:generate --with-form --no-interaction`

Expected: route helpers for `pricing` and `chatbots.preview`.

### Task 5: Verify the remaining preview slice

**Files:**
- Modify: `tests/Feature/Preview/PortalPreviewRoutesTest.php`

- [ ] **Step 1: Run focused backend tests**

Run: `php artisan test tests/Feature/Preview/PortalPreviewRoutesTest.php tests/Feature/DashboardTest.php`

Expected: PASS

- [ ] **Step 2: Run frontend type verification**

Run: `npm run types:check`

Expected: PASS
