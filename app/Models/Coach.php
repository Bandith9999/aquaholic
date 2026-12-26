<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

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

    public function availabilities(): HasMany
    {
        return $this->hasMany(CoachAvailability::class)->orderBy('start_time');
    }

    public function timeOffs(): HasMany
    {
        return $this->hasMany(CoachTimeOff::class)->orderBy('date');
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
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
