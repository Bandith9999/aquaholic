<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** The signed-in user's own notifications (the list itself is shared by HandleInertiaRequests). */
class NotificationController extends Controller
{
    /** Mark one as read and go to what it is about. */
    public function open(Request $request, string $notification): RedirectResponse
    {
        $notice = $request->user()->notifications()->findOrFail($notification);
        $notice->markAsRead();

        return redirect($notice->data['url']);
    }

    public function readAll(Request $request): RedirectResponse
    {
        $request->user()->unreadNotifications()->update(['read_at' => now()]);

        return back();
    }

    public function destroy(Request $request, string $notification): RedirectResponse
    {
        $request->user()->notifications()->findOrFail($notification)->delete();

        return back();
    }
}
