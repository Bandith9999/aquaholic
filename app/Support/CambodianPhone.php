<?php

namespace App\Support;

/** Cambodian mobile numbers, however they are written: 012 345 678, 012-345-678, +855 12 345 678, ០១២ ៣៤៥ ៦៧៨. */
class CambodianPhone
{
    /** Cellcard, Smart, Metfone, Cootel, Seatel and qb. */
    private const PREFIXES = ['010', '011', '012', '013', '014', '015', '016', '017', '018', '031', '038', '060', '061', '066', '067', '068', '069',
        '070', '071', '076', '077', '078', '079', '080', '081', '083', '084', '085', '086', '087', '088', '089',
        '090', '092', '093', '095', '096', '097', '098', '099'];

    /** These always have 7 digits after the prefix; the others have 6 or 7. */
    private const LONG_PREFIXES = ['018', '031', '038', '071', '076', '088', '096', '097'];

    /** The number as 012345678, or null when it is not a Cambodian mobile number. */
    public static function normalize(?string $text): ?string
    {
        $text = strtr((string) $text, ['០' => '0', '១' => '1', '២' => '2', '៣' => '3', '៤' => '4', '៥' => '5', '៦' => '6', '៧' => '7', '៨' => '8', '៩' => '9']);
        if (! preg_match('/^\+?[\d\s().-]+$/', trim($text))) {
            return null;
        }
        $phone = '0'.preg_replace('/^(00855|855)?0?/', '', preg_replace('/\D/', '', $text));
        $prefix = substr($phone, 0, 3);
        $lengths = in_array($prefix, self::LONG_PREFIXES, true) ? [10] : [9, 10];

        return in_array($prefix, self::PREFIXES, true) && in_array(strlen($phone), $lengths, true) ? $phone : null;
    }
}
