<?php

namespace App\Support;

use App\Models\Booking;
use App\Models\Customer;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * Lesson messages to parents from the club's Telegram bot. A bot can only write to people who pressed START, so
 * parents connect first: the website opens the bot with a one-time code, and the bot sends it back to
 * TelegramWebhookController together with their chat.
 */
class ParentTelegram
{
    /** What parents can turn on and off: a new lesson, the evening before it, and a new time, a new coach or a cancellation. */
    public const KINDS = ['booking', 'reminder', 'change'];

    private const CODE_MINUTES = 15;

    public static function isReady(): bool
    {
        return filled(config('services.telegram.bot_token')) && filled(config('services.telegram.bot_username'));
    }

    /** Where someone goes who just finished signing up: to the page that offers the bot, once, and then on to $next. */
    public static function afterSignUp(Customer $customer, ?string $next): string
    {
        return self::isReady() && $customer->telegram_chat_id === null
            ? route('account.telegram.offer', array_filter(['next' => $next]))
            : ($next ?? route('account'));
    }

    /**
     * For the website: whether they are connected and which messages are on. Null without a bot.
     *
     * @return array{isConnected: bool, on: array<string, bool>}|null
     */
    public static function status(Customer $customer): ?array
    {
        return self::isReady() ? [
            'isConnected' => $customer->telegram_chat_id !== null,
            'on' => collect(self::KINDS)->mapWithKeys(fn (string $kind) => [$kind => ! in_array($kind, $customer->telegram_off ?? [], true)])->all(),
        ] : null;
    }

    /** Opens the bot. The code in it is random, works once and only for a short time. */
    public static function connectUrl(Customer $customer): string
    {
        $code = Str::random(48);
        Cache::put(self::codeKey($code), $customer->id, now()->addMinutes(self::CODE_MINUTES));

        return 'https://t.me/'.config('services.telegram.bot_username').'?start='.$code;
    }

    /** The account that asked for this code, now connected to the chat, or null for a code that is wrong or too old. */
    public static function connect(string $code, int $chatId): ?Customer
    {
        $customer = Customer::whereNull('disabled_at')->find(Cache::pull(self::codeKey($code)));
        if (! $customer) {
            return null;
        }
        DB::transaction(function () use ($customer, $chatId) {
            Customer::where('telegram_chat_id', $chatId)->whereKeyNot($customer->id)->get()->each->disconnectTelegram(); // one account for each chat
            $customer->update(['telegram_chat_id' => $chatId, 'telegram_connected_at' => now()]);
        });

        return $customer;
    }

    /** Telegram sends this along with every update, so nobody else can post to the webhook. */
    public static function webhookSecret(): string
    {
        return hash_hmac('sha256', 'telegram-webhook', (string) config('services.telegram.bot_token'));
    }

    /** After the page is answered, so nobody waits for Telegram. Past lessons are not worth a message. */
    public static function tell(Booking $booking, string $kind, string $title, ?string $more = null): void
    {
        if (self::isReady() && ! $booking->startsAt()->isPast() && $booking->customer?->getsTelegram($kind)) {
            $customer = $booking->customer;
            $text = self::text($booking, $title, $more); // now: the lesson may be gone by then
            defer(fn () => self::send($customer, $text))->always();
        }
    }

    public static function moved(Booking $booking, Carbon $previous): void
    {
        self::tell($booking, 'change', 'Lesson moved to a new time', 'Was: '.$previous->format('D j M, g:i A'));
    }

    public static function text(Booking $booking, string $title, ?string $more = null): string
    {
        $place = $booking->place_name ?? (Str::contains((string) $booking->location, '://') ? null : $booking->location);

        return implode("\n", array_filter([
            '<b>'.e($title).'</b>', '',
            'Swimmer: '.e($booking->swimmerName()),
            'Date: '.$booking->date->format('l j F Y'),
            'Time: '.$booking->startsAt()->format('g:i A').' ('.$booking->length.' min)',
            $booking->coach ? 'Coach: '.e($booking->coach->name) : null,
            $place ? 'Location: '.e($place) : null,
            $more ? e($more) : null,
        ], fn (?string $line) => $line !== null));
    }

    /** False when it did not arrive. Someone who blocked the bot is disconnected. */
    public static function send(Customer $customer, string $text): bool
    {
        try {
            $response = self::call('sendMessage', self::message($customer->telegram_chat_id, $text));
        } catch (ConnectionException) { // its message has the address with the bot's token, so it is not logged
            Log::warning('Telegram could not be reached for a message to parent '.$customer->id);

            return false;
        }
        if ($response->successful()) {
            return true;
        }
        if ($response->status() === 403) {
            $customer->disconnectTelegram();
        } else {
            Log::warning('Telegram refused a message to parent '.$customer->id.': '.$response->json('description'));
        }

        return false;
    }

    /** @return array<string, mixed> */
    public static function message(int $chatId, string $text): array
    {
        return ['chat_id' => $chatId, 'text' => $text, 'parse_mode' => 'HTML',
            'reply_markup' => ['inline_keyboard' => [[['text' => 'My lessons', 'url' => route('account')]]]]];
    }

    /** @param  array<string, mixed>  $data */
    public static function call(string $method, array $data = []): Response
    {
        return Http::timeout(10)->connectTimeout(5)->asJson()->post('https://api.telegram.org/bot'.config('services.telegram.bot_token').'/'.$method, $data);
    }

    private static function codeKey(string $code): string
    {
        return 'telegram-connect:'.hash('sha256', $code);
    }
}
