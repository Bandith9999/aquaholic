<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/** What a coach earns per session length from a day on. A change adds a row, so older sessions keep the older rate. Confidential. */
#[Fillable(['coach_id', 'starts_on', 'amounts'])]
class CoachRate extends Model
{
    protected function casts(): array
    {
        return ['starts_on' => 'date:Y-m-d', 'amounts' => 'array'];
    }
}
