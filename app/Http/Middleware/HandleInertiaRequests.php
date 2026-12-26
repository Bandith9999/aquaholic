<?php

namespace App\Http\Middleware;

use App\Support\SiteContent;
use Illuminate\Http\Request;
use Illuminate\Notifications\DatabaseNotification;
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
            'auth' => [
                'user' => fn () => $request->user() ? [
                    'id' => $request->user()->id,
                    'name' => $request->user()->name,
                    'email' => $request->user()->email,
                    'role' => $request->user()->role,
                    'coach' => $request->user()->coach?->only(['slug', 'name', 'role', 'photo', 'face']),
                ] : null,
            ],
            // the signed-in account's own notifications, for the bell in the dashboard header
            'notifications' => fn () => $request->user() && $request->is('dashboard', 'dashboard/*') ? [
                'unread' => $request->user()->unreadNotifications()->count(),
                'items' => $request->user()->notifications()->limit(15)->get()->map(fn (DatabaseNotification $n) => [
                    'id' => $n->id, 'kind' => $n->data['kind'], 'title' => $n->data['title'], 'body' => $n->data['body'],
                    'read' => $n->read_at !== null, 'at' => $n->created_at->toIso8601String(),
                ]),
            ] : null,
            'site' => fn () => $request->is('dashboard', 'dashboard/*', 'login') ? null : SiteContent::forSite('site'),
            'flash' => [
                'success' => fn () => $request->session()->get('success'),
            ],
        ];
    }
}
