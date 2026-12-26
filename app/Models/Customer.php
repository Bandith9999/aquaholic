<?php

namespace App\Models;

use Database\Factories\CustomerFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;

/** A swimmer or parent who signed up with Google or Telegram. Has no access to the dashboard. */
#[Fillable(['provider', 'provider_id', 'name', 'photo', 'email', 'contact', 'last_login_at', 'disabled_at'])]
#[Hidden(['remember_token'])]
class Customer extends Authenticatable
{
    /** @use HasFactory<CustomerFactory> */
    use HasFactory;

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['last_login_at' => 'datetime', 'disabled_at' => 'datetime'];
    }

    /** There is no password, but Laravel only keeps people signed in when this is a string. */
    public function getAuthPassword(): string
    {
        return '';
    }

    /**
     * By the account's or a swimmer's name, phone, Telegram or (for admins) email.
     * A phone number is found however it is written: 012 345 678, 012345678 or +855 12 345 678.
     */
    #[Scope]
    protected function search(Builder $query, string $text, bool $withEmail = false): void
    {
        $like = '%'.$text.'%';
        $phone = preg_match('/^[\d\s+().-]+$/', $text) ? preg_replace('/^(855|0+)/', '', preg_replace('/\D/', '', $text)) : '';

        $query->where(fn (Builder $q) => $q->where('name', 'like', $like)
            ->orWhere('contact', 'like', $like)
            ->orWhereHas('swimmers', fn (Builder $s) => $s->where('name', 'like', $like))
            ->when($withEmail, fn (Builder $e) => $e->orWhere('email', 'like', $like))
            ->when(strlen($phone) >= 3, fn (Builder $p) => $p->orWhereRaw(
                "replace(replace(replace(replace(replace(contact, ' ', ''), '-', ''), '.', ''), '(', ''), ')', '') like ?", ['%'.$phone.'%'],
            )));
    }

    public function swimmers(): HasMany
    {
        return $this->hasMany(Swimmer::class);
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }
}
