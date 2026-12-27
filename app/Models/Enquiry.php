<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * A question sent from the Contact page. An admin can answer it and publish both on that page; who asked is never shown.
 * Older ones are lesson enquiries, with the swimmer's age, level and lesson.
 */
#[Fillable(['name', 'contact', 'message', 'question', 'answer', 'published_at', 'is_handled'])]
class Enquiry extends Model
{
    protected function casts(): array
    {
        return ['is_handled' => 'boolean', 'published_at' => 'datetime'];
    }

    /** By who asked, their phone number (with or without spaces), or words in the question or answer. */
    #[Scope]
    protected function search(Builder $query, string $text): void
    {
        $like = '%'.$text.'%';
        $phone = preg_match('/^[\d\s+().-]+$/', $text) ? preg_replace('/^(855|0+)/', '', preg_replace('/\D/', '', $text)) : '';

        $query->where(fn (Builder $q) => $q->whereAny(['name', 'contact', 'message', 'question', 'answer'], 'like', $like)
            ->when(strlen($phone) >= 3, fn (Builder $p) => $p->orWhereRaw("replace(replace(contact, ' ', ''), '-', '') like ?", ['%'.$phone.'%'])));
    }

    /** Every question is in one of these: new, on the website (published), or handled. */
    #[Scope]
    protected function inGroup(Builder $query, string $group): void
    {
        match ($group) {
            'new' => $query->where('is_handled', false)->whereNull('published_at'),
            'published' => $query->whereNotNull('published_at'),
            'handled' => $query->where('is_handled', true)->whereNull('published_at'),
        };
    }

    /** Community questions on the website, newest first. */
    #[Scope]
    protected function published(Builder $query): void
    {
        $query->whereNotNull('published_at')->whereNotNull('question')->whereNotNull('answer')->latest('published_at')->latest('id');
    }
}
