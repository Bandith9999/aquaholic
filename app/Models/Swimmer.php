<?php

namespace App\Models;

use Closure;
use Database\Factories\SwimmerFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Validation\Rule;

/** Someone a user account books lessons for: the account owner or their child. Only admins and coaches add them. */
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
