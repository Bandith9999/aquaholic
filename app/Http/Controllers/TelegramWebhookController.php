<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Support\ParentTelegram;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** What people do in the club's Telegram bot: press START, send /stop, or block it. The answer is the bot's reply. */
class TelegramWebhookController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        abort_unless(ParentTelegram::isReady()
            && hash_equals(ParentTelegram::webhookSecret(), (string) $request->header('X-Telegram-Bot-Api-Secret-Token')), 403);

        if ($request->input('my_chat_member.new_chat_member.status') === 'kicked') { // blocked
            Customer::firstWhere('telegram_chat_id', $request->integer('my_chat_member.chat.id'))?->disconnectTelegram();
        }

        $text = $request->input('message.text');
        if ($request->input('message.chat.type') !== 'private' || ! is_string($text)) {
            return response()->json([]);
        }
        $chatId = $request->integer('message.chat.id');

        return response()->json(['method' => 'sendMessage', ...ParentTelegram::message($chatId, $this->reply($chatId, trim($text)))]);
    }

    private function reply(int $chatId, string $text): string
    {
        if (preg_match('/^\/start\s+([\w-]{1,64})$/', $text, $found)) {
            $customer = ParentTelegram::connect($found[1], $chatId);

            return $customer
                ? '<b>Connected</b>'."\n\n".'Lesson messages for '.e($customer->name).' will come here. Send /stop to turn them off.'
                : 'This link is too old. Open My lessons on our website and press Connect Telegram again.';
        }

        $customer = Customer::firstWhere('telegram_chat_id', $chatId);
        if (! $customer) {
            return 'To get lesson messages here, open My lessons on our website and press Connect Telegram.';
        }
        if (in_array($text, ['/start', '/stop'], true)) {
            $customer->update(['telegram_off' => $text === '/start' ? null : ParentTelegram::KINDS]);
        }

        return array_diff(ParentTelegram::KINDS, $customer->telegram_off ?? [])
            ? 'Lesson messages are on. Send /stop to turn them off.'
            : 'Lesson messages are off. Send /start to turn them on.';
    }
}
