<?php

namespace App\Models;

use Database\Factories\CustomerFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;

/** A swimmer or parent who signed up with Google or Telegram. Has no access to the dashboard. */
#[Fillable(['provider', 'provider_id', 'name', 'email', 'contact', 'last_login_at'])]
#[Hidden(['remember_token'])]
class Customer extends Authenticatable
{
    /** @use HasFactory<CustomerFactory> */
    use HasFactory;

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['last_login_at' => 'datetime'];
    }

    /** There is no password, but Laravel only keeps people signed in when this is a string. */
    public function getAuthPassword(): string
    {
        return '';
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
