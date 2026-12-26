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
     * @return array{lessonTypes: Collection<int, array<string, string>>, lengths: list<int>}
     */
    public static function bookingChoices(): array
    {
        return [
            'lessonTypes' => self::orderBy('sort_order')->get()->map->only(['slug', 'name', 'ratio']),
            'lengths' => SessionLength::minutes(),
        ];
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
