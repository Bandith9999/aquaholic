<?php

/*
| Club settings used by the booking and pricing pages.
*/
return [
    'telegram' => env('AQUA_TELEGRAM', 'aquaholicswimclub'),

    'booking' => [
        // true shows an "example schedule" note on the booking page. Set to false once the real hours are in.
        'example' => (bool) env('AQUA_BOOKING_EXAMPLE', true),
        'step' => 30,           // minutes between start times
        'days_ahead' => 42,     // how far ahead people can book
        'min_notice_hours' => 12,
    ],

    // session lengths in minutes
    'lengths' => [30, 45, 60],

    // 10-session package: 10 × single price, minus this many US$ (by session length)
    'package_discounts' => [30 => 10, 45 => 15, 60 => 20],

    // uploaded images go straight into public/uploads (no storage:link needed)
    'uploads' => [
        'max_kb' => 8192,
    ],
];
