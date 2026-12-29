<?php

namespace App\Console\Commands;

use App\Support\ParentTelegram;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Http\Client\ConnectionException;

#[Signature('telegram:webhook {--force : Take over from another address}')]
#[Description('Tell Telegram to send what happens in the bot to this website. Run once on the live site.')]
class SetTelegramWebhook extends Command
{
    public function handle(): int
    {
        if (! ParentTelegram::isReady()) {
            $this->error('Set TELEGRAM_BOT_TOKEN and TELEGRAM_BOT_USERNAME in .env first.');

            return self::FAILURE;
        }
        $url = route('telegram.webhook');

        try {
            $bot = ParentTelegram::call('getMe');
            if ($bot->failed() || strcasecmp((string) $bot->json('result.username'), config('services.telegram.bot_username')) !== 0) {
                $this->error('The token does not belong to @'.config('services.telegram.bot_username').'. '.$bot->json('description'));

                return self::FAILURE;
            }
            $current = (string) ParentTelegram::call('getWebhookInfo')->json('result.url');
            if ($current !== '' && $current !== $url && ! $this->option('force')) {
                $this->error('The bot already works with another address: '.$current.'. Add --force to replace it.');

                return self::FAILURE;
            }
            $answer = ParentTelegram::call('setWebhook', ['url' => $url, 'secret_token' => ParentTelegram::webhookSecret(), 'allowed_updates' => ['message', 'my_chat_member']]);
        } catch (ConnectionException) {
            $this->error('Telegram could not be reached.');

            return self::FAILURE;
        }
        if ($answer->failed()) {
            $this->error('Telegram refused: '.$answer->json('description'));

            return self::FAILURE;
        }
        $this->info('The bot now works with '.$url);

        return self::SUCCESS;
    }
}
