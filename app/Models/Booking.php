<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/** A booking request from the website. Only confirmed bookings block a coach's time. */
#[Fillable(['ref', 'lesson_type_id', 'coach_id', 'customer_id', 'swimmer_id', 'date', 'start_time', 'length', 'location', 'status',
    'cancelled_by', 'cancel_reason', 'handled_by_id', 'handled_at',
    'customer_name', 'contact', 'swimmer_age', 'notes', 'report_note', 'report_photos', 'report_approved_at'])]
class Booking extends Model
{
    public const STATUSES = ['pending', 'confirmed', 'done', 'cancelled'];

    /** Lesson dates and times are saved in the club's local time. */
    public const TIMEZONE = 'Asia/Phnom_Penh';

    public const CANCELLED_BY = ['swimmer', 'coach', 'club'];

    protected function casts(): array
    {
        return ['date' => 'date:Y-m-d', 'handled_at' => 'datetime', 'report_photos' => 'array', 'report_approved_at' => 'datetime'];
    }

    public function coach(): BelongsTo
    {
        return $this->belongsTo(Coach::class);
    }

    public function lessonType(): BelongsTo
    {
        return $this->belongsTo(LessonType::class)->withTrashed(); // deleted types keep their bookings
    }

    /** The signed-in swimmer who sent the request, if any. */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function swimmer(): BelongsTo
    {
        return $this->belongsTo(Swimmer::class);
    }

    /** Who swims: the chosen swimmer, or the name typed on the form. */
    public function swimmerName(): string
    {
        return $this->swimmer?->name ?? $this->customer_name;
    }

    /** The account that last confirmed, cancelled, reopened or finished this booking. */
    public function handledBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'handled_by_id');
    }

    /** A new unused reference, like the ones made on the website: AQ-261231-XZU. */
    public static function newRef(string $date): string
    {
        do {
            $ref = 'AQ-'.date('ymd', strtotime($date)).'-'.Str::upper(Str::random(3));
        } while (self::where('ref', $ref)->exists());

        return $ref;
    }

    public function startMinute(): int
    {
        return self::minuteOfDay($this->start_time);
    }

    public function endsAt(): Carbon
    {
        return Carbon::parse($this->date->format('Y-m-d').' '.$this->start_time, self::TIMEZONE)->addMinutes($this->length);
    }

    /** Coach notes an admin has to approve before the user sees them. Lessons without a user account have nobody to send to. */
    #[Scope]
    protected function noteWaiting(Builder $query): void
    {
        $query->where('status', 'done')->whereNotNull('customer_id')->whereNotNull('report_note')->whereNull('report_approved_at');
    }

    /** 'waiting' for an admin, 'approved' so the user sees it, or null when there is no note for a user. */
    public function noteStatus(): ?string
    {
        if ($this->status !== 'done' || $this->customer_id === null || $this->report_note === null) {
            return null;
        }

        return $this->report_approved_at ? 'approved' : 'waiting';
    }

    /** Where the report photos are kept on the private disk. */
    public function reportFolder(): string
    {
        return 'booking-reports/'.$this->id;
    }

    /**
     * Why this coach can't take the lesson, or null when the time is free. Swimmers may share
     * a group lesson: same lesson type, start and length.
     */
    public function clashFor(Coach $coach): ?string
    {
        $start = $this->startMinute();
        $end = $start + $this->length;

        $clash = self::with('lessonType')->where('coach_id', $coach->id)->whereIn('status', ['confirmed', 'done'])
            ->whereDate('date', $this->date)->whereKeyNot($this->id)->get()
            ->first(function (Booking $other) use ($start, $end) {
                $sameGroup = $other->lesson_type_id === $this->lesson_type_id && $this->lessonType->ratio !== '1:1'
                    && $other->startMinute() === $start && $other->length === $this->length;

                return ! $sameGroup && $other->startMinute() < $end && $start < $other->startMinute() + $other->length;
            });
        if ($clash) {
            return $coach->name.' already has a lesson at '.substr($clash->start_time, 0, 5).' ('.$clash->swimmerName().').';
        }

        $isAway = $coach->timeOffs()->whereDate('date', $this->date)->get()->contains(fn (CoachTimeOff $off) => $off->start_time === null
            || (self::minuteOfDay($off->start_time) < $end && $start < self::minuteOfDay($off->end_time)));

        return $isAway ? $coach->name.' has time off then.' : null;
    }

    /**
     * The shape the dashboard uses. Who cancelled or handled it is for admins only.
     *
     * @return array<string, mixed>
     */
    public function toDashboardArray(bool $forAdmin): array
    {
        return [
            'id' => $this->id, 'ref' => $this->ref, 'status' => $this->status,
            'date' => $this->date->format('Y-m-d'), 'start' => substr($this->start_time, 0, 5), 'length' => $this->length,
            'endsAt' => $this->endsAt()->toIso8601String(),
            'location' => $this->location,
            'lesson' => $this->lessonType ? $this->lessonType->name.' '.$this->lessonType->ratio : '',
            'coach' => $this->coach?->slug, 'coachName' => $this->coach?->name,
            // who swam, or everyone on the account while nobody is chosen
            'swimmerId' => $this->swimmer_id, 'customerId' => $this->customer_id,
            'swimmers' => collect($this->swimmer ? [$this->swimmer] : $this->customer?->swimmers)
                ->map(fn (Swimmer $s) => ['id' => $s->id, 'name' => $s->name, 'level' => $s->level()])->values()->all(),
            'customer' => $this->swimmerName(), 'bookedBy' => $this->swimmer && ! $this->swimmer->is_owner ? $this->customer_name : null, 'contact' => $this->contact, 'age' => $this->swimmer_age, 'notes' => $this->notes,
            'reportNote' => $this->report_note, 'noteStatus' => $this->noteStatus(),
            'reportPhotos' => array_map(fn (string $name) => route('dashboard.bookings.report.photo', [$this->id, $name], false), $this->report_photos ?? []),
            ...($forAdmin ? [
                'cancelledBy' => $this->cancelled_by, 'cancelReason' => $this->cancel_reason,
                'handledBy' => $this->handledBy?->name, 'handledAt' => $this->handled_at?->toIso8601String(),
            ] : []),
        ];
    }

    private static function minuteOfDay(string $time): int
    {
        [$hours, $minutes] = explode(':', $time);

        return (int) $hours * 60 + (int) $minutes;
    }
}
