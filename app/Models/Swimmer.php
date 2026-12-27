<?php

namespace App\Models;

use Closure;
use Database\Factories\SwimmerFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Validation\Rule;

/** Someone a parent account books lessons for: the account owner or their child. Only admins and coaches add them. */
#[Fillable(['is_owner', 'name', 'age', 'start_level', 'current_level', 'notes'])]
class Swimmer extends Model
{
    /** @use HasFactory<SwimmerFactory> */
    use HasFactory;

    /** Steps of progress, first to last. */
    public const LEVELS = ['Beginner / new to swimming', 'Some water confidence', 'Can swim independently', 'Looking to improve technique'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['is_owner' => 'boolean'];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }

    /** The step they are at now, or null when nobody has set one. */
    public function level(): ?string
    {
        return $this->current_level ?? $this->start_level;
    }

    /** The step this many places from the one they are at, or null when there is none. */
    public function levelAfter(int $places = 1): ?string
    {
        $now = array_search($this->level(), self::LEVELS, true);

        return self::LEVELS[($now === false ? -1 : $now) + $places] ?? null;
    }

    /** Moves to a step and remembers the first one as where they started. */
    public function moveTo(string $level): void
    {
        $this->update(['start_level' => $this->start_level ?? $level, 'current_level' => $level]);
    }

    /**
     * An account has one owner, so only one swimmer can be the owner.
     *
     * @return array<string, list<mixed>>
     */
    public static function rules(Customer $customer, ?self $swimmer = null): array
    {
        return [
            'is_owner' => ['required', 'boolean', function (string $attribute, mixed $value, Closure $fail) use ($customer, $swimmer) {
                if ($value && $customer->swimmers()->where('is_owner', true)->whereKeyNot($swimmer?->id)->exists()) {
                    $fail('The account owner is already added.');
                }
            }],
            'name' => ['required', 'string', 'max:120'],
            'age' => ['nullable', 'integer', 'between:0,110'],
            'start_level' => ['nullable', Rule::in(self::LEVELS)],
            'current_level' => ['nullable', Rule::in(self::LEVELS)],
            'notes' => ['nullable', 'string', 'max:1000'],
        ];
    }

    /** @return array<string, mixed> */
    public function toFormArray(): array
    {
        return $this->only(['id', 'is_owner', 'name', 'age', 'start_level', 'current_level', 'notes']);
    }
}
