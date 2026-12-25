<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/** A lesson enquiry sent from the Contact page. */
#[Fillable(['name', 'contact', 'swimmer_age', 'level', 'lesson_type', 'session_length', 'message', 'is_handled'])]
class Enquiry extends Model
{
    protected function casts(): array
    {
        return ['is_handled' => 'boolean'];
    }
}
