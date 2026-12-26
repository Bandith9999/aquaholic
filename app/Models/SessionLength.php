<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/** A session length swimmers can choose, with the discount on a 10-session package (US$). */
#[Fillable(['minutes', 'package_discount'])]
class SessionLength extends Model
{
    /** @return list<int> */
    public static function minutes(): array
    {
        return self::orderBy('minutes')->pluck('minutes')->map(fn ($m) => (int) $m)->all();
    }

    /** @return array<int, int> discount by minutes */
    public static function discounts(): array
    {
        return self::orderBy('minutes')->pluck('package_discount', 'minutes')->map(fn ($d) => (int) $d)->all();
    }
}
