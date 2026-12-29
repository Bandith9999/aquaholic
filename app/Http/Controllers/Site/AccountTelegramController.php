<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Auth\CustomerSignInController;
use App\Http\Controllers\Controller;
use App\Support\ParentTelegram;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/** Parents connect the club's Telegram bot, and choose which messages they get. */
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

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate(['kind' => ['required', Rule::in(ParentTelegram::KINDS)], 'on' => ['required', 'boolean']]);
        $customer = $request->user('customer');
        $off = array_diff($customer->telegram_off ?? [], [$data['kind']]);
        $customer->update(['telegram_off' => $request->boolean('on') ? array_values($off) : [...array_values($off), $data['kind']]]);

        return back();
    }

    public function destroy(Request $request): RedirectResponse
    {
        $request->user('customer')->disconnectTelegram();

        return back();
    }
}
