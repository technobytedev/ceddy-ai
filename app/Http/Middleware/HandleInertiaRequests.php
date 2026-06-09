<?php

namespace App\Http\Middleware;

use App\Support\Preview\PreviewData;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that's loaded on the first page visit.
     *
     * @see https://inertiajs.com/server-side-setup#root-template
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determines the current asset version.
     *
     * @see https://inertiajs.com/asset-versioning
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @see https://inertiajs.com/shared-data
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        $isPreviewRoute = $request->routeIs([
            'dashboard',
            'chatbots.*',
            'usage',
            'billing',
            'admin.*',
        ]);
        $demoEnabled = $request->boolean('demo') || $isPreviewRoute;
        $demoRole = $request->string('demo_role')->toString();
        $effectiveRole = in_array($demoRole, ['admin', 'user'], true)
            ? $demoRole
            : ($request->routeIs('admin.*')
                ? 'admin'
                : ($request->user()?->role ?? 'user'));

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
