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

    // uploaded images go straight into public/uploads (no storage:link needed)
    'uploads' => [
        'max_kb' => 8192,
    ],
];
