<?php

namespace App\Support;

use App\Models\Booking;
use App\Models\Customer;
use App\Models\User;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * The club's Telegram bot: lesson messages and announcements to parents, and dashboard notifications to staff. A bot can
 * only write to people who pressed START, so they connect first: the website opens the bot with a one-time code, and the
 * bot sends it back to TelegramWebhookController together with their chat. A Telegram is for a parent or for staff, never both.
 */
class TelegramBot
{
    private const CODE_MINUTES = 15;

    /** In front of a title, for each kind of message. */
    private const ICONS = ['confirmed' => '✅', 'done' => '✅', 'new' => '🔔', 'cancelled' => '❌', 'alert' => '⚠️', 'enquiry' => '💬'];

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
     * For the website: whether they are connected, and did not send /stop. Null without a bot.
     *
     * @return array{isConnected: bool, isOn: bool}|null
     */
    public static function status(Customer $customer): ?array
    {
        return self::isReady() ? ['isConnected' => $customer->telegram_chat_id !== null, 'isOn' => ! $customer->telegram_stopped] : null;
    }

    /** Opens the bot. The code in it is random, works once and only for a short time. */
    public static function connectUrl(Customer|User $account): string
    {
        $code = Str::random(48);
        Cache::put(self::codeKey($code), [$account::class, $account->id], now()->addMinutes(self::CODE_MINUTES));

        return 'https://t.me/'.config('services.telegram.bot_username').'?start='.$code;
    }

    /** The account that asked for this code, now connected to the chat; null for a code that is wrong or too old, false for a parent with the Telegram of staff. */
    public static function connect(string $code, int $chatId, ?string $username): Customer|User|false|null
    {
        $found = Cache::pull(self::codeKey($code));
        $account = is_array($found) ? $found[0]::whereNull('disabled_at')->find($found[1]) : null;
        if (! $account) {
            return null;
        }
        if ($account instanceof Customer && User::where('telegram_chat_id', $chatId)->whereNull('disabled_at')->exists()) {
            return false;
        }
        DB::transaction(function () use ($account, $chatId, $username) {
            self::accountsIn($chatId)->reject(fn (Customer|User $other) => $other->is($account))->each->disconnectTelegram(); // one account for a chat
            $account->connectTelegram($chatId, $username);
        });

        return $account;
    }

    /**
     * Who connected this chat: a parent or someone of the staff. Chats from before they were kept apart can have both.
     *
     * @return Collection<int, Customer|User>
     */
    public static function accountsIn(int $chatId): Collection
    {
        return collect([Customer::firstWhere('telegram_chat_id', $chatId), User::firstWhere('telegram_chat_id', $chatId)])->filter()->values();
    }

    /** A username as Telegram gives it, or null when there is none. */
    public static function name(mixed $username): ?string
    {
        return is_string($username) && preg_match('/^\w{4,64}$/', $username) ? $username : null;
    }

    /** Telegram sends this along with every update, so nobody else can post to the webhook. */
    public static function webhookSecret(): string
    {
        return hash_hmac('sha256', 'telegram-webhook', (string) config('services.telegram.bot_token'));
    }

    /**
     * After the page is answered, so nobody waits for Telegram. Past lessons are not worth a message.
     *
     * @param  list<string>  $when  see text()
     */
    public static function tell(Booking $booking, string $title, ?string $more = null, string $kind = 'confirmed', array $when = []): void
    {
        if (self::isReady() && ! $booking->startsAt()->isPast() && $booking->customer?->getsTelegram()) {
            $customer = $booking->customer;
            $text = self::text($booking, $title, $more, $kind, $when); // now: the lesson may be gone by then
            defer(fn () => self::send($customer, $text))->always();
        }
    }

    public static function moved(Booking $booking, Carbon $previous): void
    {
        self::tell($booking, 'Lesson moved', kind: 'new', when: ['Was '.self::when($previous)]);
    }

    /**
     * A short card: small pictures in place of labels, and only what someone needs at a glance. The button opens the rest.
     *
     * @param  string  $kind  see ICONS
     * @param  list<string>  $when  more lines under the date
     */
    public static function text(Booking $booking, string $title, ?string $more = null, string $kind = 'confirmed', array $when = [], bool $withCoach = true): string
    {
        $place = $booking->place_name ?? (Str::contains((string) $booking->location, '://') ? null : $booking->location);

        return implode("\n", array_filter([
            self::title($kind, $title), '',
            '📅 '.self::when($booking->startsAt()),
            ...array_map(e(...), $when),
            '👤 '.e($booking->swimmerName()),
            $withCoach && $booking->coach ? '🏊 Coach '.e($booking->coach->name) : null,
            $place ? '📍 '.e($place) : null,
            $more ? "\n".e($more) : null,
        ], fn (?string $line) => $line !== null));
    }

    public static function title(string $kind, string $title): string
    {
        return self::ICONS[$kind].' <b>'.e($title).'</b>';
    }

    public static function when(Carbon $time): string
    {
        return $time->format('D j M, g:i A');
    }

    /** Someone changed how this account logs in; the owner hears it, in case it was not them. */
    public static function warn(Customer|User $account, string $title): void
    {
        if (self::isReady() && $account->getsTelegram()) {
            defer(fn () => self::send($account, self::title('alert', $title)."\n\nNot you? Tell us now.", 'Contact', route('contact')))->always();
        }
    }

    /** False when it did not arrive. Someone who blocked the bot is disconnected. */
    public static function send(Customer|User $account, string $text, string $button = 'My lessons', ?string $url = null): bool
    {
        try {
            $response = self::call('sendMessage', self::message($account->telegram_chat_id, $text, $button, $url));
        } catch (ConnectionException) { // its message has the address with the bot's token, so it is not logged
            Log::warning('Telegram could not be reached for a message to '.class_basename($account).' '.$account->id);

            return false;
        }
        if ($response->successful()) {
            return true;
        }
        if ($response->status() === 403) {
            $account->disconnectTelegram();
        } else {
            Log::warning('Telegram refused a message to '.class_basename($account).' '.$account->id.': '.$response->json('description'));
        }

        return false;
    }

    /** @return array<string, mixed> */
    public static function message(int $chatId, string $text, string $button = 'My lessons', ?string $url = null): array
    {
        return ['chat_id' => $chatId, 'text' => $text, 'parse_mode' => 'HTML',
            'reply_markup' => ['inline_keyboard' => [[['text' => $button, 'url' => $url ?? route('account')]]]]];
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
