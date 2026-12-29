<?php

namespace App\Models\Concerns;

/** An account that can connect the club's Telegram bot (App\Support\TelegramBot): a parent or someone of the staff. */
trait HasTelegram
{
    /** Whether the bot writes to them: connected, and not stopped with /stop in the bot. */
    public function getsTelegram(): bool
    {
        return $this->telegram_chat_id !== null && ! $this->telegram_stopped && $this->disabled_at === null;
    }

    public function connectTelegram(int $chatId, ?string $username): void
    {
        $this->update(['telegram_chat_id' => $chatId, 'telegram_connected_at' => now(), 'telegram_stopped' => false]);
    }

    public function disconnectTelegram(): void
    {
        $this->update(['telegram_chat_id' => null, 'telegram_connected_at' => null]);
    }
}
