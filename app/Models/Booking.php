<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A booking request from the website. Only confirmed bookings block a coach's time. */
#[Fillable(['ref', 'lesson_type_id', 'coach_id', 'date', 'start_time', 'length', 'status',
    'customer_name', 'contact', 'swimmer_age', 'notes'])]
class Booking extends Model
{
    public const STATUSES = ['pending', 'confirmed', 'cancelled'];

    protected function casts(): array
    {
        return ['date' => 'date:Y-m-d'];
    }

    public function coach(): BelongsTo
    {
        return $this->belongsTo(Coach::class);
    }

    public function lessonType(): BelongsTo
    {
        return $this->belongsTo(LessonType::class);
    }
}
