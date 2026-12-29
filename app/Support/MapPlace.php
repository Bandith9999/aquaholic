<?php

namespace App\Support;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Throwable;

/**
 * The short name of the place a Google Maps link leads to: "Sofitel Hotel, Chamkar Mon". The name is in the full
 * address of the link. Links from the Share button are short, so Google is asked where they lead; visitors can
 * type a location, so no other address is ever opened.
 */
class MapPlace
{
    private const SHORT_LINK = '~^https://(maps\.app\.goo\.gl/|goo\.gl/maps/)[\w/-]+~i';

    private const FULL_LINK = '~^https://(www\.google\.[a-z.]{2,6}/maps|google\.[a-z.]{2,6}/maps|maps\.google\.[a-z.]{2,6}/)\S*~i';

    /** Districts of Phnom Penh, as Google and people write them. */
    private const DISTRICTS = '/ខណ្ឌ|\b(Khan\b|Ch[ao]mka[r]? ?Mon|(Doun|Daun) ?Penh|(7|Prampi[r]?) ?Mea?kara|(Toul|Tuol) ?(Kork|Kouk)|Dang ?kao|Mean ?chey|(Russey|Russei|Ruessei) ?Kae?o|Sen ?Sok|Pou? ?Sen ?chey|Chr[ao]*[uo]y? ?Chang ?var|Pr[ae]+k ?Pnov|Chbar ?Ampov|Boeu?ng ?Keng ?Kang|Kamboul)/iu';

    public static function name(?string $location): ?string
    {
        if (! preg_match('~https://\S+~i', (string) $location, $found)) {
            return null;
        }
        $link = $found[0];
        for ($i = 0; $i < 3 && preg_match(self::SHORT_LINK, $link, $short); $i++) {
            $link = self::target($short[0]);
        }

        return preg_match(self::FULL_LINK, $link) ? self::shorten(self::fullName($link)) : null;
    }

    /** Where a short link leads, without going there. Empty when Google does not answer quickly. */
    private static function target(string $link): string
    {
        return once(function () use ($link) { // weekly lessons ask for the same link
            try {
                return Http::timeout(4)->connectTimeout(3)->withoutRedirecting()->withOptions(SocialSignIn::connectionOptions())->get($link)->header('Location');
            } catch (Throwable) {
                return ''; // the lesson is saved without a place name
            }
        });
    }

    private static function fullName(string $link): string
    {
        if (preg_match('~/maps/(?:place|search)/([^/@?]+)~', $link, $found)) {
            return urldecode($found[1]);
        }
        parse_str((string) parse_url($link, PHP_URL_QUERY), $query);
        $text = $query['q'] ?? $query['query'] ?? '';

        return is_string($text) ? $text : '';
    }

    /** The place, and its district when the link has one. The city is left out. */
    private static function shorten(string $name): ?string
    {
        // a bare position (11.55, 104.92 or 11°33'N) or an id is not a name
        if (! mb_check_encoding($name, 'UTF-8') || preg_match('/^[\d\s.,+\-°\'"′″NSEW]*$/u', $name) || str_starts_with($name, 'place_id:')) {
            return null;
        }
        $parts = collect(preg_split('/\s*,\s*/u', $name))
            ->map(fn (string $part) => trim(preg_replace(['/^[23456789CFGHJMPQRVWX]{4,8}\+[23456789CFGHJMPQRVWX]{2,3}\b/', '/\s+\d{5,6}$/', '/[\p{C}\s]+/u'], ['', '', ' '], $part)))
            ->reject(fn (string $part) => $part === '' || preg_match('/^(Cambodia|Kampuchea|កម្ពុជា|(Krong )?Phnom Penh|(រាជធានី)?ភ្នំពេញ|\d+)$/iu', $part))->values();
        $place = $parts->shift();
        if ($place === null) {
            return null;
        }
        $district = preg_replace('/^(Khan|ខណ្ឌ)\s*/iu', '', $parts->first(fn (string $part) => preg_match(self::DISTRICTS, $part)) ?? '');

        return Str::limit($district && ! Str::contains($place, $district, ignoreCase: true) ? $place.', '.$district : $place, 100);
    }
}
