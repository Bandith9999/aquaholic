<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PaymentSetting;
use App\Support\PublicUpload;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** Admin: the bank account and the ABA links parents pay with, under the prices (LessonTypeController shows the page). */
class PaymentSettingController extends Controller
{
    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:60', 'regex:/[A-Za-z]/'],
            'account' => ['required', 'string', 'max:30', 'regex:/^\d[\d ]{4,}\d$/'],
            'rows' => ['required', 'array', 'list', 'max:72'],
            'rows.*.amount' => ['required', 'integer', 'min:1', 'max:30000', 'distinct'],
            'rows.*.link' => ['nullable', 'string', 'max:300', 'distinct', 'regex:~^https://([a-z0-9-]+\.)*(ababank\.com|payway\.com\.kh)/\S+$~i'],
            'rows.*.file' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:'.config('aquaholic.uploads.max_kb')],
            'rows.*.remove_qr' => ['nullable', 'boolean'],
        ], [
            'name.regex' => 'Write the account name in English letters, as ABA shows it.',
            'account.regex' => 'Write the account number with digits only.',
            'rows.*.link.regex' => 'This is not an ABA link. It starts with https://pay.ababank.com/',
            'rows.*.link.distinct' => 'This link is used for two amounts. Each amount needs its own link.',
            'rows.*.file' => 'The QR must be a picture (JPG, PNG or WebP) under 8 MB.',
        ], ['name' => 'account name', 'account' => 'account number']);

        $old = DB::transaction(function () use ($data, $request) {
            $settings = PaymentSetting::lockForUpdate()->first() ?? PaymentSetting::current();
            [$links, $old] = [$settings->links, []]; // links of prices that are not used now stay, for lessons booked before
            foreach ($data['rows'] as $i => $row) {
                $before = $settings->for($row['amount']);
                $link = $row['link'] ?? null;
                $file = $request->file("rows.$i.file");
                // the QR belongs to its link, so another link never keeps the old one
                $qr = match (true) {
                    $file !== null => PublicUpload::store($file, 'pay', 'aba-'.$row['amount']),
                    ($row['remove_qr'] ?? false) || $link !== $before['link'] => null,
                    default => $before['qr'],
                };
                if ($before['qr'] !== $qr) {
                    $old[] = $before['qr'];
                }
                $links[$row['amount']] = ['link' => $link, 'qr' => $qr];
            }
            $settings->fill(['name' => trim($data['name']), 'account' => str_replace(' ', '', $data['account']), 'links' => $links])->save();

            return $old;
        });
        array_map(PublicUpload::delete(...), $old);

        return back()->with('success', 'Payment links saved.');
    }
}
