<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PaymentSetting;
use App\Support\AbaLink;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Admin: the bank account and the ABA links parents pay with, all of them or one, on the page with the prices (LessonTypeController). */
class PaymentSettingController extends Controller
{
    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:25', 'regex:/^[A-Za-z][A-Za-z0-9 .&\'-]*$/'],
            'account' => ['required', 'string', 'max:30', 'regex:/^\d[\d ]{4,}\d$/'],
            'rows' => ['required', 'array', 'list', 'max:72'],
            'rows.*.amount' => ['required', 'integer', 'min:1', 'max:30000', 'distinct'],
            'rows.*.link' => ['nullable', 'string', 'max:1000', 'distinct', 'regex:'.AbaLink::PATTERN],
        ], [
            'name.regex' => 'Write the account name in English letters, as ABA shows it.',
            'account.regex' => 'Write the account number with digits only.',
            'rows.*.link.regex' => 'This is not an ABA link. It starts with https://pay.ababank.com/',
            'rows.*.link.distinct' => 'This link is used for two amounts. Each amount needs its own link.',
        ], ['name' => 'account name', 'account' => 'account number']);

        $settings = PaymentSetting::current();
        $account = str_replace(' ', '', $data['account']);
        $isMoved = $account !== $settings->account;
        $typed = array_filter(array_column($data['rows'], 'link', 'amount'));
        $new = array_filter($typed, fn (string $link, int $amount) => $isMoved || $link !== ($settings->links[$amount]['link'] ?? null), ARRAY_FILTER_USE_BOTH);
        $read = AbaLink::read($new);
        $this->refuseWrongLinks($read, array_column($data['rows'], 'amount'), $account);

        DB::transaction(function () use ($data, $account, $isMoved, $typed, $read) {
            $settings = PaymentSetting::lockForUpdate()->first() ?? PaymentSetting::current();
            // links of prices that are not used now stay, for lessons booked before; but not those to another account
            $links = $isMoved ? array_intersect_key($settings->links, $typed) : $settings->links;
            foreach (array_column($data['rows'], 'amount') as $amount) {
                if (! isset($typed[$amount])) {
                    unset($links[$amount]);
                } elseif (isset($read[$amount])) {
                    $links[$amount] = ['link' => $typed[$amount], 'id' => $read[$amount]['id']];
                }
            }
            $settings->fill(['name' => trim($data['name']), 'account' => $account, 'links' => $links])->save();
        });

        return back()->with('success', 'Payment links saved.');
    }

    /**
     * A link says itself how much it charges and who gets it.
     *
     * @param  array<int, array{id: string, account: string, amount: float|null}|string>  $read
     * @param  list<int>  $amounts  of the rows
     */
    private function refuseWrongLinks(array $read, array $amounts, string $account): void
    {
        $errors = [];
        foreach ($read as $amount => $link) {
            $problem = match (true) {
                is_string($link) => $link,
                $link['amount'] === null => 'This link has no amount. Make one for $'.$amount.' in the ABA app.',
                $link['amount'] !== (float) $amount => 'This link charges $'.rtrim(rtrim(number_format($link['amount'], 2, '.', ''), '0'), '.').', not $'.$amount.'.',
                $link['account'] !== $account => 'This link pays account '.$link['account'].', not '.$account.'.',
                default => null,
            };
            if ($problem) {
                $errors['rows.'.array_search($amount, $amounts).'.link'] = $problem;
            }
        }
        if ($errors) {
            throw ValidationException::withMessages($errors);
        }
    }
}
