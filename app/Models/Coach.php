<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

#[Fillable(['slug', 'name', 'role', 'telegram', 'photo', 'face', 'cover', 'cover_focus', 'bio', 'experience', 'background',
    'qualifications', 'certificates', 'gallery', 'is_active', 'sort_order'])]
class Coach extends Model
{
    protected function casts(): array
    {
        return [
            'face' => 'array',
            'cover_focus' => 'array',
            'bio' => 'array',
            'experience' => 'array',
            'background' => 'array',
            'qualifications' => 'array',
            'certificates' => 'array',
            'gallery' => 'array',
            'is_active' => 'boolean',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    /** A new, still empty profile, last on the Coaches page. */
    public static function createNamed(string $name): self
    {
        $base = $slug = Str::slug($name) ?: 'coach';
        for ($i = 2; self::where('slug', $slug)->exists(); $i++) {
            $slug = $base.'-'.$i;
        }

        return self::create(['slug' => $slug, 'name' => $name, 'role' => 'Swimming coach', 'sort_order' => (int) self::max('sort_order') + 1]);
    }

    public function availabilities(): HasMany
    {
        return $this->hasMany(CoachAvailability::class)->orderBy('start_time');
    }

    public function timeOffs(): HasMany
    {
        return $this->hasMany(CoachTimeOff::class)->orderBy('date');
    }

    /**
     * What the weekly hours and time off forms need.
     *
     * @return array{coach: array<string, string>, weekdays: list<string>, timeOff: Collection<int, array<string, mixed>>}
     */
    public function toScheduleArray(): array
    {
        return [
            'coach' => $this->only(['slug', 'name']),
            'weekdays' => CoachAvailability::WEEKDAYS,
            'timeOff' => $this->timeOffs()->whereDate('date', '>=', today())->get()->map(fn (CoachTimeOff $off) => [
                'id' => $off->id, 'date' => $off->date->format('Y-m-d'),
                'start' => $off->start_time ? substr($off->start_time, 0, 5) : null,
                'end' => $off->end_time ? substr($off->end_time, 0, 5) : null,
                'reason' => $off->reason,
            ]),
        ];
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(CoachPayment::class)->orderByDesc('paid_on')->orderByDesc('id');
    }

    /** Oldest first. */
    public function rates(): HasMany
    {
        return $this->hasMany(CoachRate::class)->orderBy('starts_on');
    }

    /**
     * What the coach earns for a session of this many minutes on a day (Y-m-d): the rate of that day. A day before
     * the first rate gets the first one. Null while there is no rate for this length.
     */
    public function payFor(int $minutes, string $date): ?float
    {
        [$started, $later] = $this->rates->partition(fn (CoachRate $rate) => $rate->starts_on->format('Y-m-d') <= $date);
        $amount = $started->last()?->amounts[$minutes]
            ?? $later->first(fn (CoachRate $rate) => isset($rate->amounts[$minutes]))?->amounts[$minutes];

        return $amount === null ? null : round((float) $amount, 2);
    }

    public function user(): HasOne
    {
        return $this->hasOne(User::class);
    }

    /** The shape the public pages use (same fields as the original coaches-data.js). */
    public function toPublicArray(): array
    {
        return [
            'id' => $this->slug,
            'name' => $this->name,
            'role' => $this->role,
            'telegram' => $this->telegram,
            'photo' => $this->photo,
            'face' => $this->face,
            'cover' => $this->cover,
            'coverFocus' => $this->cover_focus,
            'bio' => $this->bio ?? [],
            'experience' => $this->experience ?? [],
            'background' => $this->background ?? [],
            'qualifications' => $this->qualifications ?? [],
            'certificates' => $this->certificates ?? [],
            'gallery' => $this->gallery ?? [],
        ];
    }
}
