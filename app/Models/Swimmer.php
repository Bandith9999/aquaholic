<?php

namespace App\Models;

use Closure;
use Database\Factories\SwimmerFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Validation\Rule;

/** Someone a user account books lessons for: the account owner or their child. Added by the user, or by an admin or coach for them. */
#[Fillable(['is_owner', 'name', 'birth_year', 'level', 'notes'])]
class Swimmer extends Model
{
    /** @use HasFactory<SwimmerFactory> */
    use HasFactory;

    /** The same levels as on the enquiry form. */
    public const LEVELS = ['Beginner / new to swimming', 'Some water confidence', 'Can swim independently', 'Looking to improve technique', 'Adult learner'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['is_owner' => 'boolean'];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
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
            'birth_year' => ['nullable', 'integer', 'between:1920,'.now()->year],
            'level' => ['nullable', Rule::in(self::LEVELS)],
            'notes' => ['nullable', 'string', 'max:1000'],
        ];
    }

    public function ageText(): ?string
    {
        return $this->birth_year ? (string) (now()->year - $this->birth_year) : null;
    }

    /** @return array<string, mixed> */
    public function toFormArray(): array
    {
        return [...$this->only(['id', 'is_owner', 'name', 'birth_year', 'level', 'notes']), 'age' => $this->ageText()];
    }
}
