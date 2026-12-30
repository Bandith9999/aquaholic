<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Models\Concerns\HasTelegram;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'username', 'email', 'password', 'role', 'coach_id', 'disabled_at', 'telegram_chat_id', 'telegram_username', 'telegram_connected_at', 'telegram_stopped'])]
#[Hidden(['password', 'remember_token', 'telegram_chat_id'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, HasTelegram, Notifiable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'disabled_at' => 'datetime',
            'password' => 'hashed',
            'telegram_chat_id' => 'integer',
            'telegram_connected_at' => 'datetime',
            'telegram_stopped' => 'boolean',
        ];
    }

    public function coach(): BelongsTo
    {
        return $this->belongsTo(Coach::class);
    }

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    public function connectTelegram(int $chatId, ?string $username): void
    {
        $this->update(['telegram_chat_id' => $chatId, 'telegram_username' => $username, 'telegram_connected_at' => now(), 'telegram_stopped' => false]);
    }

    public function disconnectTelegram(): void
    {
        $this->update(['telegram_chat_id' => null, 'telegram_username' => null, 'telegram_connected_at' => null]);
    }

    /** Admins manage every coach; a coach manages only their own profile. */
    public function managesCoach(Coach $coach): bool
    {
        return $this->isAdmin() || ($this->coach_id !== null && $this->coach_id === $coach->id);
    }
}
