<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Collection;

/** Private, Sibling, Small group, Group: ratio and single-session prices per swimmer (US$). */
#[Fillable(['slug', 'name', 'name_km', 'ratio', 'prices', 'sort_order'])]
class LessonType extends Model
{
    use SoftDeletes;

    protected function casts(): array
    {
        return ['prices' => 'array'];
    }

    /**
     * Choices for the dashboard's new booking form.
     *
     * @return array{lessonTypes: Collection<int, array{slug: string, name: string, ratio: string, totals: array<int, float|null>}>, lengths: list<int>}
     */
    public static function bookingChoices(): array
    {
        $lengths = SessionLength::minutes();

        return [
            'lessonTypes' => self::orderBy('sort_order')->get()->map(fn (self $lesson) => [...$lesson->only(['slug', 'name', 'ratio']),
                'totals' => collect($lengths)->mapWithKeys(fn (int $minutes) => [$minutes => $lesson->totalFor($minutes)])->all()]),
            'lengths' => $lengths,
        ];
    }

    /** How many swimmers one coach takes, e.g. 3 for 1:3. */
    public function places(): int
    {
        return (int) explode(':', $this->ratio)[1];
    }

    /** What the parent pays for the whole lesson: the price of one swimmer times the swimmers. Null when the length has no price. */
    public function totalFor(int $minutes): ?float
    {
        $price = $this->prices[$minutes] ?? null;

        return $price === null ? null : (float) $price * $this->places();
    }

    public function toPublicArray(): array
    {
        return [
            'id' => $this->slug,
            'name' => $this->name,
            'ratio' => $this->ratio,
            'prices' => collect($this->prices)->map(fn ($p) => (int) $p)->all(),
        ];
    }
}
