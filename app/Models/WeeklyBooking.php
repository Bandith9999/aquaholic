<?php

namespace App\Models;

use App\Support\MapPlace;
use Database\Factories\WeeklyBookingFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;

/**
 * A lesson at the same day and time every week, without an end. Its lessons are booked some weeks ahead, and every night
 * the next ones are added (lessons:repeat), until an admin or the coach stops it. They all keep the price it was booked for,
 * also when the price list changes, until an admin changes it.
 */
#[Fillable(['coach_id', 'start_time', 'next_date'])]
class WeeklyBooking extends Model
{
    /** @use HasFactory<WeeklyBookingFactory> */
    use HasFactory;

    /** Longer than parents can book ahead (days_ahead), so the time is always taken before they can see it. */
    public const WEEKS_AHEAD = 12;

    /** What every lesson takes over from the one before it. */
    private const SAME = ['lesson_type_id', 'customer_id', 'swimmer_id', 'length', 'location', 'customer_name', 'contact', 'swimmer_name', 'swimmer_age', 'notes', 'handled_by_id'];

    protected function casts(): array
    {
        return ['next_date' => 'date:Y-m-d'];
    }

    public function coach(): BelongsTo
    {
        return $this->belongsTo(Coach::class);
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }

    /** Repeats this saved lesson every week from now on. */
    public static function startFrom(Booking $first): self
    {
        $weekly = self::create(['coach_id' => $first->coach_id, 'start_time' => $first->start_time, 'next_date' => $first->date->copy()->addWeek()]);
        $first->update(['weekly_booking_id' => $weekly->id]);

        return $weekly;
    }

    /**
     * Books the weeks that are not booked yet. A week when the coach is busy or away is left out.
     *
     * @return array{Collection<int, Booking>, Collection<int, Booking>} the lessons that were added, and the ones left out (not saved)
     */
    public function bookAhead(): array
    {
        MapPlace::name($this->bookings()->latest('id')->value('location')); // looks up a map link, so not while the coach is locked

        return DB::transaction(function () {
            $added = new Collection;
            $leftOut = new Collection;
            $coach = Coach::whereKey($this->coach_id)->lockForUpdate()->first();
            $weekly = self::whereKey($this->id)->lockForUpdate()->first(); // not stopped meanwhile
            $last = $weekly?->bookings()->latest('id')->first();
            if (! $coach || ! $last) {
                $weekly?->delete(); // all its lessons were deleted

                return [$added, $leftOut];
            }
            $price = $last->price ?? $last->lessonType?->totalFor((int) $last->length);
            $weekly->bookings()->whereIn('status', ['pending', 'confirmed'])->whereNull('price')->update(['price' => $price]);
            $until = now(Booking::TIMEZONE)->addWeeks(self::WEEKS_AHEAD)->toDateString();
            for ($date = $weekly->next_date->copy(); $date->toDateString() <= $until; $date->addWeek()) {
                $lesson = new Booking([...$last->only(self::SAME), 'weekly_booking_id' => $weekly->id, 'coach_id' => $coach->id, 'ref' => Booking::newRef($date->toDateString()),
                    'date' => $date->toDateString(), 'start_time' => $weekly->start_time, 'status' => 'confirmed', 'handled_at' => now()]);
                $lesson->price = $price;
                if ($lesson->startsAt()->isPast() || $lesson->clashFor($coach) !== null) {
                    $leftOut->push($lesson);

                    continue;
                }
                $lesson->save();
                $added->push($lesson);
            }
            $weekly->update(['next_date' => $date]);

            return [$added, $leftOut];
        }, attempts: 3);
    }

    /** The new price for all its lessons, also the ones booked later. Finished lessons keep the price they were counted with. */
    public function changePrice(float $price): void
    {
        self::whereKey($this->id)->lockForUpdate()->first();
        $this->bookings()->whereIn('status', ['pending', 'confirmed'])->get()->each(fn (Booking $lesson) => $lesson->changePrice($price));
        $this->bookings()->where('status', 'cancelled')->update(['price' => $price]); // the last one passes its price on
    }

    /** No more lessons after this one. The later ones that were booked already are removed; cancelled and finished ones stay. */
    public function stopAfter(Booking $lesson): void
    {
        DB::transaction(function () use ($lesson) {
            self::whereKey($this->id)->lockForUpdate()->first();
            $this->bookings()->whereIn('status', ['pending', 'confirmed'])->whereDate('date', '>', $lesson->date)->get()
                ->reject(fn (Booking $later) => $later->startsAt()->isPast())->each(fn (Booking $later) => $later->delete());
            $this->delete();
        }, attempts: 3);
    }
}
