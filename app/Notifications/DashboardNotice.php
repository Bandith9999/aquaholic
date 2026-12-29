<?php

namespace App\Notifications;

use App\Models\User;
use App\Support\TelegramBot;
use Illuminate\Notifications\Notification;

/** One line under the bell in the dashboard header, and a Telegram message for staff who connected the bot. */
class DashboardNotice extends Notification
{
    /**
     * @param  string  $kind  new, confirmed, done, cancelled or enquiry (sets the colour)
     * @param  string|null  $telegram  the message for Telegram, when it is not just the title and the body
     */
    public function __construct(public string $kind, public string $title, public string $body, public string $url, public ?string $telegram = null) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return $notifiable instanceof User && $notifiable->getsTelegram() && TelegramBot::isReady() ? ['database', TelegramChannel::class] : ['database'];
    }

    /** @return array<string, string> */
    public function toArray(object $notifiable): array
    {
        return ['kind' => $this->kind, 'title' => $this->title, 'body' => $this->body, 'url' => $this->url];
    }
}
