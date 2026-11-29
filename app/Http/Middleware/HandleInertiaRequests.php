<?php

namespace App\Http\Middleware;

use App\Contracts\Repositories\LocationRepositoryInterface;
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
        return [
            ...parent::share($request),
            'app' => [
                'name' => config('app.name'),
                'environment' => app()->environment(),
            ],
            // Lightweight station index for the public site's header search.
            'siteStations' => fn () => $request->is('admin', 'admin/*')
                ? null
                : app(LocationRepositoryInterface::class)->all()
                    ->map(fn ($l) => $l->only(['id', 'name', 'region', 'country', 'country_code']))
                    ->values(),
            'auth' => [
                'user' => fn () => $request->user()?->only(['id', 'name', 'email']),
            ],
            'flash' => [
                'success' => fn () => $request->session()->get('success'),
                'error' => fn () => $request->session()->get('error'),
                // Plain device token, present only on the response right after provisioning/rotation.
                'device_token' => fn () => $request->session()->get('device_token'),
            ],
        ];
    }
}
