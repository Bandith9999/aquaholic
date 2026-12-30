<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\User;
use App\Support\TelegramBot;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** What people do in the club's Telegram bot: press START, send /stop, or block it. The answer is the bot's reply. */
class TelegramWebhookController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        abort_unless(TelegramBot::isReady()
            && hash_equals(TelegramBot::webhookSecret(), (string) $request->header('X-Telegram-Bot-Api-Secret-Token')), 403);

        if ($request->input('my_chat_member.new_chat_member.status') === 'kicked') { // blocked
            TelegramBot::accountsIn($request->integer('my_chat_member.chat.id'))->each->disconnectTelegram();
        }

        $text = $request->input('message.text');
        if ($request->input('message.chat.type') !== 'private' || ! is_string($text)) {
            return response()->json([]);
        }
        $chatId = $request->integer('message.chat.id');

        return response()->json(['method' => 'sendMessage', ...$this->reply($chatId, trim($text), TelegramBot::name($request->input('message.from.username')))]);
    }

    /** @return array<string, mixed> */
    private function reply(int $chatId, string $text, ?string $username): array
    {
        if (preg_match('/^\/start\s+([\w-]{1,64})$/', $text, $found)) {
            $account = TelegramBot::connect($found[1], $chatId, $username);

            return match (true) {
                $account instanceof User => TelegramBot::message($chatId, TelegramBot::title('confirmed', 'Connected')."\n\n".'👤 '.e($account->name)."\n".'/stop to turn off', 'Dashboard', route('dashboard.index')),
                $account instanceof Customer => TelegramBot::message($chatId, TelegramBot::title('confirmed', 'Connected')."\n\n".'👤 '.e($account->name)."\n".'/stop to turn off'),
                $account === false => TelegramBot::message($chatId, 'This Telegram belongs to a staff account. Please use another Telegram for a parent account.', 'Dashboard', route('dashboard.index')),
                default => TelegramBot::message($chatId, 'This link is too old. Press Connect Telegram on our website again.'),
            };
        }

        $accounts = TelegramBot::accountsIn($chatId);
        if ($accounts->isEmpty()) {
            return TelegramBot::message($chatId, 'To get messages here, log in on our website and press Connect Telegram.');
        }
        $accounts->whereInstanceOf(User::class)->each->update(['telegram_username' => $username]);
        if (in_array($text, ['/start', '/stop'], true)) {
            $accounts->each->update(['telegram_stopped' => $text === '/stop']);
        }
        $answer = $accounts->every->telegram_stopped
            ? '🔕 Messages off. /start to turn on'
            : '🔔 Messages on. /stop to turn off';

        return $accounts->contains(fn (Customer|User $account) => $account instanceof User)
            ? TelegramBot::message($chatId, $answer, 'Dashboard', route('dashboard.index'))
            : TelegramBot::message($chatId, $answer);
    }
}
