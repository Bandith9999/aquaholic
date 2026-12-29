<?php

/*
| Club settings used by the booking and pricing pages.
*/
return [
    'telegram' => env('AQUA_TELEGRAM', 'aquaholicswimclub'),

    'booking' => [
        'step' => 30,           // minutes between start times
        'days_ahead' => 42,     // how far ahead people can book
        'min_notice_hours' => 12,
    ],

    // where parents pay, until an admin saves it on Lessons and prices (App\Models\PaymentSetting): one ABA link for each
    // total price (US$). The QR is made from it. A price without a link shows the account instead.
    'payment' => [
        'name' => 'OWN MANITH',
        'account' => '003481801',
        'aba_id' => '50A49C7A2952', // in the address these links lead to
        'links' => [
            20 => 'https://pay.ababank.com/oRF8/jqsd1ri1',
            25 => 'https://pay.ababank.com/oRF8/4da4j693',
            30 => 'https://pay.ababank.com/oRF8/ydhy69lk',
            36 => 'https://pay.ababank.com/oRF8/r9pe8oiu',
            40 => 'https://pay.ababank.com/oRF8/nq3kgjlv',
            45 => 'https://pay.ababank.com/oRF8/mzl9slyq',
            50 => 'https://pay.ababank.com/oRF8/4upf5m5r',
            60 => 'https://pay.ababank.com/oRF8/lm5jq6xe',
            70 => 'https://pay.ababank.com/oRF8/3805wm6p',
        ],
    ],

    // uploaded images go straight into public/uploads (no storage:link needed)
    'uploads' => [
        'max_kb' => 8192,
    ],
];
