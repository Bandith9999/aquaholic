<?php

namespace App\Support;

use Illuminate\Support\Carbon;

/**
 * The text in a KHQR, Cambodia's shared payment QR (EMV: id, length, value), as ABA writes it for a payment link.
 * Any bank app can scan it: it opens a transfer of this amount to this account.
 */
class Khqr
{
    private const VALID_DAYS = 365;

    public static function text(string $abaId, string $account, string $name, float $amount, ?Carbon $madeAt = null): string
    {
        $madeAt ??= today();
        $text = self::field('00', '01').self::field('01', '12')
            .self::field('29', self::field('00', 'abaakhppxxx@abaa').self::field('01', $account).self::field('02', 'ABA Bank'))
            .self::field('40', self::field('00', 'abaP2P').self::field('01', $abaId).self::field('02', $account))
            .self::field('52', '0000').self::field('53', '840').self::field('54', number_format($amount, 2, '.', ''))
            .self::field('58', 'KH').self::field('59', $name).self::field('60', 'Phnom Penh')
            .self::field('99', self::field('00', (string) $madeAt->getTimestampMs()).self::field('01', (string) $madeAt->copy()->addDays(self::VALID_DAYS)->getTimestampMs()))
            .'6304';

        return $text.self::checksum($text);
    }

    private static function field(string $id, string $value): string
    {
        return $id.str_pad((string) strlen($value), 2, '0', STR_PAD_LEFT).$value;
    }

    /** CRC-16/CCITT-FALSE. */
    private static function checksum(string $text): string
    {
        $crc = 0xFFFF;
        foreach (unpack('C*', $text) as $byte) {
            $crc ^= $byte << 8;
            for ($i = 0; $i < 8; $i++) {
                $crc = ($crc & 0x8000 ? ($crc << 1) ^ 0x1021 : $crc << 1) & 0xFFFF;
            }
        }

        return strtoupper(str_pad(dechex($crc), 4, '0', STR_PAD_LEFT));
    }
}
