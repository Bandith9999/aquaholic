<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\Coach;
use App\Models\User;
use App\Support\PublicUpload;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

/** A coach's public profile. Coaches edit their own; admins edit anyone's. */
class CoachProfileController extends Controller
{
    public function edit(Coach $coach): Response
    {
        Gate::authorize('update', $coach);

        return Inertia::render('dashboard/coach-profile', [
            'coach' => [
                ...$coach->toPublicArray(),
                'isActive' => $coach->is_active,
                'sortOrder' => $coach->sort_order,
            ],
        ]);
    }

    public function update(Request $request, Coach $coach): RedirectResponse
    {
        Gate::authorize('update', $coach);
        $max = config('aquaholic.uploads.max_kb');
        $image = ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:'.$max];

        // "@name" or "name" is accepted too, and saved as a link
        $telegram = trim((string) $request->input('telegram'));
        if (preg_match('/^@?([A-Za-z]\w{3,31})$/', $telegram, $match)) {
            $request->merge(['telegram' => 'https://t.me/'.$match[1]]);
        }

        $data = $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'role' => ['required', 'string', 'max:80'],
            'telegram' => ['nullable', 'string', 'max:255', 'regex:#^https://(t|telegram)\.me/\S+$#i'],
            'bio' => ['nullable', 'array'], 'bio.*' => ['nullable', 'string', 'max:2000'],
            'experience' => ['nullable', 'array'], 'experience.*' => ['nullable', 'string', 'max:200'],
            'background' => ['nullable', 'array'], 'background.*' => ['nullable', 'string', 'max:200'],
            'qualifications' => ['nullable', 'array'], 'qualifications.*' => ['nullable', 'string', 'max:200'],
            'face' => ['nullable', 'array'], 'face.x' => ['nullable', 'numeric', 'between:0,100'],
            'face.y' => ['nullable', 'numeric', 'between:0,100'], 'face.zoom' => ['nullable', 'numeric', 'between:1,3'],
            'cover_focus' => ['nullable', 'array'], 'cover_focus.x' => ['nullable', 'numeric', 'between:0,100'],
            'cover_focus.y' => ['nullable', 'numeric', 'between:0,100'],
            'photo_file' => $image, 'remove_photo' => ['boolean'],
            'cover_file' => $image, 'remove_cover' => ['boolean'],
            // existing items to keep, plus new uploads
            'certificates' => ['nullable', 'array'], 'certificates.*.image' => ['required', 'string'], 'certificates.*.title' => ['nullable', 'string', 'max:150'],
            'gallery' => ['nullable', 'array'], 'gallery.*.image' => ['required', 'string'], 'gallery.*.caption' => ['nullable', 'string', 'max:150'],
            'new_certificates' => ['nullable', 'array', 'max:12'], 'new_certificates.*.file' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:'.$max],
            'new_certificates.*.title' => ['nullable', 'string', 'max:150'],
            'new_gallery' => ['nullable', 'array', 'max:24'], 'new_gallery.*.file' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:'.$max],
            'new_gallery.*.caption' => ['nullable', 'string', 'max:150'],
            // admin only
            'is_active' => ['sometimes', 'boolean'], 'sort_order' => ['sometimes', 'integer', 'min:0'],
        ], ['telegram.regex' => 'Enter a Telegram link such as https://t.me/username.']);

        $clean = fn ($list) => array_values(array_filter(array_map('trim', $list ?? []), 'strlen'));
        $folder = 'coaches/'.$coach->slug;

        $attrs = [
            'name' => $data['name'],
            'role' => $data['role'],
            'telegram' => $data['telegram'] ?? null,
            'bio' => $clean($data['bio'] ?? []),
            'experience' => $clean($data['experience'] ?? []),
            'background' => $clean($data['background'] ?? []),
            'qualifications' => $clean($data['qualifications'] ?? []),
            'face' => isset($data['face']['x'], $data['face']['y'])
                ? ['x' => (float) $data['face']['x'], 'y' => (float) $data['face']['y'], 'zoom' => (float) ($data['face']['zoom'] ?? 1)] : null,
            'cover_focus' => isset($data['cover_focus']['x'], $data['cover_focus']['y'])
                ? ['x' => (float) $data['cover_focus']['x'], 'y' => (float) $data['cover_focus']['y']] : null,
        ];

        // single photos: replace or remove
        foreach (['photo' => 'profile', 'cover' => 'cover'] as $field => $name) {
            if ($request->hasFile($field.'_file')) {
                PublicUpload::delete($coach->$field);
                $attrs[$field] = PublicUpload::store($request->file($field.'_file'), $folder, $coach->slug.'-'.$name);
            } elseif ($request->boolean('remove_'.$field)) {
                PublicUpload::delete($coach->$field);
                $attrs[$field] = null;
            }
        }

        // certificates and gallery: keep the listed ones, delete the rest, add new uploads
        foreach (['certificates' => 'title', 'gallery' => 'caption'] as $field => $label) {
            $keep = collect($data[$field] ?? [])
                ->filter(fn ($it) => collect($coach->$field ?? [])->contains('image', $it['image']))
                ->map(fn ($it) => ['image' => $it['image'], $label => trim($it[$label] ?? '')])->values();
            collect($coach->$field ?? [])->pluck('image')->diff($keep->pluck('image'))->each(fn ($p) => PublicUpload::delete($p));
            foreach ($request->file('new_'.$field) ?? [] as $i => $upload) {
                $keep->push([
                    'image' => PublicUpload::store($upload['file'], $folder.'/'.$field),
                    $label => trim($data['new_'.$field][$i][$label] ?? ''),
                ]);
            }
            $attrs[$field] = $keep->all();
        }

        if ($request->user()->isAdmin()) {
            $attrs += array_intersect_key($data, array_flip(['is_active', 'sort_order']));
        }

        // their account has the same name, unless it was given another one
        User::where('coach_id', $coach->id)->where('name', $coach->name)->update(['name' => $attrs['name']]);
        $coach->update($attrs);

        return back()->with('success', 'Profile saved.');
    }
}
