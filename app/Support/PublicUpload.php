<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

/**
 * Saves uploaded images directly in public/uploads/<folder>, so they are served
 * as plain files (e.g. /uploads/coaches/puch-ab12cd.jpg) without storage:link.
 */
class PublicUpload
{
    public static function store(UploadedFile $file, string $folder, ?string $name = null): string
    {
        $dir = public_path('uploads/'.$folder);
        File::ensureDirectoryExists($dir);

        $base = Str::slug($name ?: pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME)) ?: 'image';
        $filename = $base.'-'.Str::lower(Str::random(6)).'.'.strtolower($file->guessExtension() ?: 'jpg');
        $file->move($dir, $filename);

        return '/uploads/'.$folder.'/'.$filename;
    }

    /** Remove a file this class saved earlier. Paths outside public/uploads are left alone. */
    public static function delete(?string $path): void
    {
        if (! $path || ! str_starts_with($path, '/uploads/') || str_contains($path, '..')) {
            return;
        }
        File::delete(public_path(ltrim($path, '/')));
    }
}
