<?php

namespace App\Support;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Pool;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;

/** What an ABA payment link says about itself. pay.ababank.com sends visitors on to an address with the ABA ID, account and amount. */
class AbaLink
{
    public const PATTERN = '~^https://(pay\.ababank\.com/[\w/-]+|link\.payway\.com\.kh/aba\?\S+)$~i';

    /**
     * Looks up some links at once, without following them.
     *
     * @param  array<int, string>  $links
     * @return array<int, array{id: string, account: string, amount: float|null}|string> under the same keys; a text says what is wrong
     */
    public static function read(array $links): array
    {
        $short = array_filter($links, fn (string $link) => ! str_contains($link, '/aba?'));
        $answers = $short ? Http::pool(fn (Pool $pool) => array_map(
            fn (int $key) => $pool->as((string) $key)->timeout(10)->withOptions(['allow_redirects' => false, ...SocialSignIn::connectionOptions()])->get($short[$key]),
            array_keys($short),
        )) : [];

        $found = [];
        foreach ($links as $key => $link) {
            $answer = $answers[$key] ?? null;
            $found[$key] = match (true) {
                ! isset($short[$key]) => self::details($link),
                $answer instanceof ConnectionException, $answer instanceof Response && $answer->serverError() => 'ABA could not be reached. Please try again.',
                default => self::details($answer instanceof Response ? $answer->header('Location') : ''),
            };
        }

        return $found;
    }

    /** @return array{id: string, account: string, amount: float|null}|string */
    private static function details(string $address): array|string
    {
        parse_str((string) parse_url($address, PHP_URL_QUERY), $query);
        [$id, $account, $amount] = [$query['id'] ?? null, $query['acc'] ?? null, $query['amount'] ?? null];
        if (parse_url($address, PHP_URL_HOST) !== 'link.payway.com.kh' || ! is_string($id) || ! preg_match('/^\w{6,32}$/', $id) || ! is_string($account) || ! ctype_digit($account)) {
            return 'ABA does not know this link. Copy it again from the ABA app.';
        }

        return ['id' => $id, 'account' => $account, 'amount' => is_numeric($amount) ? (float) $amount : null];
    }
}
