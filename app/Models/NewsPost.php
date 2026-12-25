<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['slug', 'tag', 'published_on', 'image', 'alt', 'gallery', 'title', 'summary', 'body', 'is_published', 'sort_order'])]
class NewsPost extends Model
{
    protected function casts(): array
    {
        return [
            'published_on' => 'date:Y-m-d',
            'body' => 'array',
            'gallery' => 'array',
            'is_published' => 'boolean',
        ];
    }

    /** Dated posts newest first; undated posts after them, in their set order. */
    public function scopeForSite(Builder $query): Builder
    {
        return $query->where('is_published', true)
            ->orderByRaw('published_on IS NULL')
            ->orderByDesc('published_on')
            ->orderBy('sort_order')
            ->orderBy('id');
    }

    public function toPublicArray(): array
    {
        return [
            'id' => $this->slug,
            'tag' => $this->tag,
            'date' => $this->published_on?->format('Y-m-d') ?? '',
            'image' => $this->image,
            'alt' => $this->alt,
            'gallery' => $this->gallery ?? [],
            'title' => $this->title,
            'summary' => $this->summary,
            'body' => $this->body ?? [],
        ];
    }
}
