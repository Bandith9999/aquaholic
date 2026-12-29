<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Support\TelegramBot;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** Coaches and admins connect their own Telegram to the club's bot, to get their notifications there. */
class TelegramController extends Controller
{
    /** To the bot, where they press START (TelegramWebhookController). */
    public function connect(Request $request): RedirectResponse
    {
        abort_unless(TelegramBot::isReady(), 404);

        return redirect()->away(TelegramBot::connectUrl($request->user()));
    }

    /** Whether visitors can message this coach from the website. */
    public function update(Request $request): RedirectResponse
    {
        $request->validate(['show' => ['required', 'boolean']]);
        $request->user()->showTelegram($request->boolean('show'));

        return back();
    }

    public function destroy(Request $request): RedirectResponse
    {
        $request->user()->disconnectTelegram();

        return back();
    }
}
