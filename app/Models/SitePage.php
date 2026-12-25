<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * Saved content of one editable website page, keyed like config/site-content.php.
 */
#[Fillable(['key', 'content'])]
class SitePage extends Model
{
    protected function casts(): array
    {
        return [
            'content' => 'array',
        ];
    }
}
