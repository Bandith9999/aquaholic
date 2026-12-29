<?php

namespace App\Models;

use App\Support\CambodianPhone;
use Closure;
use Database\Factories\SwimmerFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/**
 * Someone who swims: the owner of a parent account or their child. Swimmers booked by hand have no account yet, only a
 * contact, until they are added to one. Only admins and coaches add them.
 */
#[Fillable(['is_owner', 'name', 'contact', 'age', 'start_level', 'current_level', 'notes'])]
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

    /** Whether two names are the same, in either name order. */
    public static function isSameName(string $one, string $other): bool
    {
        $words = fn (string $name) => collect(preg_split('/\s+/u', mb_strtolower(trim($name))))->sort()->values()->all();

        return $words($one) === $words($other);
    }

    /** One way to write a phone number; a Telegram name stays as it is. */
    private static function contactKey(?string $contact): string
    {
        return CambodianPhone::normalize((string) $contact) ?? mb_strtolower(trim((string) $contact));
    }

    /**
     * The swimmers this person may choose: admins all, coaches the ones they have lessons with.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function knownBy(Builder $query, User $user): void
    {
        $query->when(! $user->isAdmin(), fn (Builder $q) => $q->whereHas('bookings', fn (Builder $lessons) => $lessons->whereNotNull('coach_id')->where('coach_id', $user->coach_id)));
    }

    /** The swimmer of a lesson booked by hand without choosing one: found by name and contact, or new. */
    public static function forLesson(Booking $lesson): self
    {
        $name = $lesson->swimmerName();
        $age = trim((string) $lesson->swimmer_age);
        $details = ['name' => $name, 'age' => ctype_digit($age) && (int) $age <= 110 ? (int) $age : null];
        if ($customer = $lesson->customer) {
            return $customer->swimmers()->create([...$details, 'is_owner' => $customer->isOwnName($name)]);
        }

        return self::whereNull('customer_id')->get()
            ->first(fn (self $swimmer) => self::isSameName($swimmer->name, $name) && self::contactKey($swimmer->contact) === self::contactKey($lesson->contact))
            ?? self::create([...$details, 'contact' => $lesson->contact]);
    }

    /**
     * Adds a swimmer without an account to this one, with all their lessons. When the account already has a swimmer
     * with this name they become one. Returns the swimmer who stays.
     */
    public function joinAccount(Customer $customer): self
    {
        return DB::transaction(function () use ($customer) {
            $same = $customer->swimmers()->get()->first(fn (self $swimmer) => self::isSameName($swimmer->name, $this->name));
            $this->bookings()->update(['customer_id' => $customer->id, 'customer_name' => $customer->name, 'swimmer_name' => null, 'swimmer_id' => ($same ?? $this)->id]);
            if ($same) {
                $same->update(array_filter($this->only(['age', 'start_level', 'current_level', 'notes']), fn (mixed $value, string $key) => $same->$key === null, ARRAY_FILTER_USE_BOTH));
                $this->delete();

                return $same;
            }
            $this->forceFill(['customer_id' => $customer->id, 'contact' => null, 'is_owner' => $customer->isOwnName($this->name)])->save();

            return $this;
        });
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
    public static function rules(?Customer $customer, ?self $swimmer = null): array
    {
        return [
            'is_owner' => ['required', 'boolean', function (string $attribute, mixed $value, Closure $fail) use ($customer, $swimmer) {
                if ($value && $customer?->swimmers()->where('is_owner', true)->whereKeyNot($swimmer?->id)->exists()) {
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
