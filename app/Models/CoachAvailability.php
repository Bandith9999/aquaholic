<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** One block of a coach's usual weekly hours, e.g. Saturday 08:00–12:00. */
#[Fillable(['coach_id', 'weekday', 'start_time', 'end_time'])]
class CoachAvailability extends Model
{
    public const WEEKDAYS = ['mon', 'tue', 'wed', 'thu', 'fri', 'sat', 'sun'];

    public function coach(): BelongsTo
    {
        return $this->belongsTo(Coach::class);
    }
}
