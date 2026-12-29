<?php

namespace App\Notifications;

use App\Models\User;
use App\Support\TelegramBot;

/** Sends a dashboard notice to a staff member's Telegram too, after the page is answered so nobody waits for it. */
class TelegramChannel
{
    public function send(User $user, DashboardNotice $notice): void
    {
        $text = '<b>'.e($notice->title).'</b>'."\n\n".e($notice->body);
        defer(fn () => TelegramBot::send($user, $text, 'Open', url($notice->url)))->always();
    }
}
