<?php

namespace App\Http\Middleware;

use App\Models\Swimmer;
use App\Support\SiteContent;
use App\Support\SocialSignIn;
use App\Support\TelegramBot;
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
                'user' => fn () => $request->user('web') ? [
                    'id' => $request->user('web')->id,
                    'name' => $request->user('web')->name,
                    'username' => $request->user('web')->username,
                    'role' => $request->user('web')->role,
                    'telegram' => TelegramBot::isReady() ? [
                        'isConnected' => $request->user('web')->telegram_chat_id !== null, 'isOn' => ! $request->user('web')->telegram_stopped,
                        'username' => $request->user('web')->telegram_username, 'isShown' => $request->user('web')->coach?->telegram !== null,
                    ] : null,
                    'coach' => $request->user('web')->coach?->only(['slug', 'name', 'role', 'photo', 'face']),
                ] : null,
            ],
            // the signed-in account's own notifications, for the bell in the dashboard header
            'notifications' => fn () => $request->user('web') && $request->is('dashboard', 'dashboard/*') ? [
                'unread' => $request->user('web')->unreadNotifications()->count(),
                'items' => $request->user('web')->notifications()->limit(15)->get()->map(fn (DatabaseNotification $n) => [
                    'id' => $n->id, 'kind' => $n->data['kind'], 'title' => $n->data['title'], 'body' => $n->data['body'],
                    'read' => $n->read_at !== null, 'at' => $n->created_at->toIso8601String(),
                ]),
            ] : null,
            'swimLevels' => fn () => $request->user('web') && $request->is('dashboard', 'dashboard/*') ? Swimmer::LEVELS : null,
            // the signed-in swimmer, and which sign-in buttons work (public pages only)
            'account' => fn () => $request->is('dashboard', 'dashboard/*') ? null : [
                'customer' => ($customer = $request->user('customer')) ? [...$customer->only(['name', 'contact', 'phone', 'photo']), 'role' => $customer->role(), 'isSetUp' => $customer->isSetUp(), 'asksOldPassword' => $customer->asksOldPassword()] : null,
                'providers' => SocialSignIn::ready(),
            ],
            'site' => fn () => $request->is('dashboard', 'dashboard/*') ? null : SiteContent::forSite('site'),
            // for the booking form, the receipt, and the pictures admins send
            'lessonNote' => fn () => $request->is('book', 'account') || $request->user('web')?->isAdmin() ? SiteContent::lessonNote() : null,
            'flash' => [
                'success' => fn () => $request->session()->get('success'),
            ],
        ];
    }
}
