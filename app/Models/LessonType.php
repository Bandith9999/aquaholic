<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/** Private, Sibling, Small group, Group: ratio and single-session prices per swimmer (US$). */
#[Fillable(['slug', 'name', 'ratio', 'prices', 'sort_order'])]
class LessonType extends Model
{
    protected function casts(): array
    {
        return ['prices' => 'array'];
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
