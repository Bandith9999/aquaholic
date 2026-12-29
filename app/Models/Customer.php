<?php

namespace App\Models;

use App\Models\Concerns\HasTelegram;
use App\Support\CambodianPhone;
use App\Support\Notify;
use Closure;
use Database\Factories\CustomerFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Support\Facades\DB;

/**
 * A swimmer or parent who signed up with Google or Telegram, or was added by an admin with their phone number.
 * Has no access to the dashboard.
 */
#[Fillable(['provider', 'provider_id', 'name', 'photo', 'email', 'contact', 'phone', 'password', 'last_login_at', 'disabled_at', 'telegram_chat_id', 'telegram_connected_at', 'telegram_stopped'])]
#[Hidden(['password', 'remember_token', 'telegram_chat_id'])]
class Customer extends Authenticatable
{
    /** @use HasFactory<CustomerFactory> */
    use HasFactory, HasTelegram;

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['last_login_at' => 'datetime', 'disabled_at' => 'datetime', 'password' => 'hashed',
            'telegram_chat_id' => 'integer', 'telegram_connected_at' => 'datetime', 'telegram_stopped' => 'boolean'];
    }

    /** New accounts have no password yet, but Laravel only keeps people signed in when this is a string. */
    public function getAuthPassword(): string
    {
        return $this->password ?? '';
    }

    /**
     * False until they add the phone number and password they log in with next time. With Telegram the number
     * is enough: Telegram can share it, and they log in there again. They can still set a password later.
     */
    public function isSetUp(): bool
    {
        return $this->phone !== null && ($this->password !== null || $this->provider === 'telegram');
    }

    /** Not right after signing in with Google or Telegram, for when it is forgotten, or when there is none. */
    public function asksOldPassword(): bool
    {
        return $this->password !== null && ! session()->has('customer_provider');
    }

    /** Added by an admin; the parent has not signed up with the phone number yet. */
    #[Scope]
    protected function unclaimed(Builder $query): void
    {
        $query->whereNull('provider')->whereNull('password');
    }

    public function isUnclaimed(): bool
    {
        return $this->provider === null && $this->password === null;
    }

    /** The account an admin added for this phone number, for the parent who signs up with it. */
    public static function waitingFor(string $phone): ?self
    {
        return self::query()->unclaimed()->whereNull('disabled_at')->firstWhere('phone', $phone);
    }

    /**
     * Hands this account, added by an admin, to the parent who just signed up: they become its owner and
     * the account made by signing up goes away. Anything already on that one moves along.
     */
    public function claimBy(self $signedUp): void
    {
        DB::transaction(function () use ($signedUp) {
            $owner = $this->swimmers()->firstWhere('is_owner', true);
            $sameOwner = $signedUp->swimmers()->firstWhere('is_owner', true);
            if ($owner && $sameOwner) { // an account has one owner
                $sameOwner->bookings()->update(['swimmer_id' => $owner->id]);
                $owner->update(array_filter($sameOwner->only(['age', 'start_level', 'current_level', 'notes']), fn (mixed $value, string $key) => $owner->$key === null, ARRAY_FILTER_USE_BOTH));
                $sameOwner->delete();
            }
            $signedUp->swimmers()->update(['customer_id' => $this->id]);
            $signedUp->bookings()->update(['customer_id' => $this->id]);
            $signedUp->delete();

            $this->update([
                ...$signedUp->only(['provider', 'provider_id', 'name', 'photo', 'email', 'last_login_at']),
                'contact' => str_starts_with((string) $signedUp->contact, '@') ? $signedUp->contact : $this->contact,
            ]);
        });
    }

    /** Whether no other account has this number. While signing up, one an admin added is fine too. */
    public function canUsePhone(string $phone, bool $canClaim = false): bool
    {
        return self::where('phone', $phone)->whereKeyNot($this->id)->doesntExist() || ($canClaim && self::waitingFor($phone));
    }

    /**
     * Finishes signing up with this number. Returns the account that is theirs from now on: the one an admin
     * added for the number, or else this one.
     */
    public function signUpWithPhone(string $phone): self
    {
        $account = self::waitingFor($phone) ?? $this;
        if ($account !== $this) {
            $account->claimBy($this);
            Notify::accountClaimed($account);
        }
        $account->changePhone($phone);
        $account->connectBookings();

        return $account;
    }

    /**
     * A Cambodian mobile number that no other account uses. While signing up, the number of an account
     * an admin added is fine too: it becomes theirs.
     *
     * @return list<mixed>
     */
    public function phoneRules(bool $canClaim = false): array
    {
        return ['bail', 'required', 'string', 'max:30', function (string $attribute, string $value, Closure $fail) use ($canClaim) {
            $phone = CambodianPhone::normalize($value);
            if (! $phone) {
                $fail('Enter a Cambodian mobile number, for example 012 345 678.');
            } elseif (! $this->canUsePhone($phone, $canClaim)) {
                $fail('This phone number is already used by another account.');
            }
        }];
    }

    /** Also used as their contact on the booking form, unless that is a Telegram name. */
    public function changePhone(string $phone): void
    {
        $this->update(['phone' => $phone, 'contact' => str_starts_with((string) $this->contact, '@') ? $this->contact : $phone]);
    }

    /**
     * By the account's or a swimmer's name, phone, Telegram or email.
     * A phone number is found however it is written: 012 345 678, 012345678 or +855 12 345 678.
     */
    #[Scope]
    protected function search(Builder $query, string $text): void
    {
        $like = '%'.$text.'%';
        $phone = preg_match('/^[\d\s+().-]+$/', $text) ? preg_replace('/^(855|0+)/', '', preg_replace('/\D/', '', $text)) : '';

        $query->where(fn (Builder $q) => $q->where('name', 'like', $like)
            ->orWhere('contact', 'like', $like)
            ->orWhereHas('swimmers', fn (Builder $s) => $s->where('name', 'like', $like))
            ->orWhere('email', 'like', $like)
            ->when(strlen($phone) >= 3, fn (Builder $p) => $p->orWhere('phone', 'like', '%'.$phone.'%')->orWhereRaw(
                "replace(replace(replace(replace(replace(contact, ' ', ''), '-', ''), '.', ''), '(', ''), ')', '') like ?", ['%'.$phone.'%'],
            )));
    }

    public function swimmers(): HasMany
    {
        return $this->hasMany(Swimmer::class);
    }

    /** The account owner as a swimmer, added the first time they book for themselves. */
    public function ownSwimmer(string $name, ?string $typedAge = null): Swimmer
    {
        $age = preg_match('/^\s*(\d{1,3})\b/', (string) $typedAge, $found) && $found[1] <= 110 ? (int) $found[1] : null;

        return $this->swimmers()->firstOrCreate(['is_owner' => true], ['name' => $name, 'age' => $age]);
    }

    /** Shown under the name in the website menu: the owner swims, has children who swim, or both. */
    public function role(): string
    {
        $isOwner = $this->swimmers()->pluck('is_owner');

        return match (true) {
            $isOwner->isEmpty() => 'Parent or swimmer',
            $isOwner->doesntContain(true) => 'Parent',
            $isOwner->doesntContain(false) => 'Swimmer',
            default => 'Parent and swimmer',
        };
    }

    /** Lessons booked by phone or added by staff, that have this account's number but no account yet. */
    public function connectBookings(): void
    {
        Swimmer::whereNull('customer_id')->get()
            ->filter(fn (Swimmer $swimmer) => CambodianPhone::normalize((string) $swimmer->contact) === $this->phone)
            ->each(fn (Swimmer $swimmer) => $swimmer->joinAccount($this));
        Booking::whereNull('customer_id')->get()
            ->filter(fn (Booking $booking) => CambodianPhone::normalize($booking->contact) === $this->phone)
            ->each(fn (Booking $booking) => $booking->assignToAccount($this)->save());
    }

    /** Whether a new swimmer with this name is the account owner. */
    public function isOwnName(string $name): bool
    {
        return Swimmer::isSameName($this->name, $name) && $this->swimmers()->where('is_owner', true)->doesntExist();
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }
}
