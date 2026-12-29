<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Auth\CustomerSignInController;
use App\Http\Controllers\Controller;
use App\Support\ParentTelegram;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/** Parents connect or disconnect the club's Telegram bot. */
class AccountTelegramController extends Controller
{
    /** Shown once after signing up. They can skip it and connect later on My lessons. */
    public function offer(Request $request): Response|RedirectResponse
    {
        $next = in_array($request->query('next'), CustomerSignInController::RETURN_TO, true) ? $request->query('next') : route('account', absolute: false);
        $telegram = ParentTelegram::status($request->user('customer'));

        return $telegram ? Inertia::render('account-telegram', ['telegram' => $telegram, 'next' => $next]) : redirect($next);
    }

    /** To the bot, where they press START (TelegramWebhookController). */
    public function connect(Request $request): RedirectResponse
    {
        abort_unless(ParentTelegram::isReady(), 404);

        return redirect()->away(ParentTelegram::connectUrl($request->user('customer')));
    }

    public function destroy(Request $request): RedirectResponse
    {
        $request->user('customer')->disconnectTelegram();

        return back();
    }
}
