<?php

namespace App\Support;

use App\Models\SitePage;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

/**
 * Editable website content: the pages, sections and fields in config/site-content.php,
 * merged with what an admin has saved. Text is stored in English and Khmer.
 */
class SiteContent
{
    private const TRANSLATED = ['text', 'textarea', 'lines'];

    /** @return array<string, array{label: string, description?: string, sections: array<string, mixed>}> */
    public static function pages(): array
    {
        return config('site-content');
    }

    public static function exists(string $page): bool
    {
        return array_key_exists($page, self::pages());
    }

    /**
     * Values for the dashboard editor: text as ['en' => ..., 'km' => ...].
     *
     * @return array<string, array<string, mixed>>
     */
    public static function editorValues(string $page): array
    {
        $stored = SitePage::where('key', $page)->value('content') ?? [];
        $values = [];
        foreach (self::pages()[$page]['sections'] as $sectionKey => $section) {
            foreach ($section['fields'] as $fieldKey => $field) {
                $raw = $stored[$sectionKey][$fieldKey] ?? self::defaultValue($field);
                $values[$sectionKey][$fieldKey] = self::normalise($field, $raw);
            }
        }

        return $values;
    }

    /**
     * Content for the website (English text, Khmer as a separate lookup for the language switch).
     *
     * @return array{content: array<string, array<string, mixed>>, translations: array<string, string>}
     */
    public static function forSite(string $page): array
    {
        $translations = [];
        $content = [];
        $values = self::editorValues($page);
        foreach (self::pages()[$page]['sections'] as $sectionKey => $section) {
            foreach ($values[$sectionKey] as $fieldKey => $value) {
                $content[$sectionKey][$fieldKey] = self::english($section['fields'][$fieldKey], $value, $translations);
            }
        }

        return ['content' => $content, 'translations' => $translations];
    }

    /**
     * The note under the prices, which parents also see when they book and on their receipt.
     *
     * @return array{en: string, km: string}
     */
    public static function lessonNote(): array
    {
        return self::editorValues('pricing')['prices']['note'];
    }

    /**
     * Save the editor form. New pictures go to public/uploads/pages/<page>; replaced ones are deleted.
     *
     * @throws ValidationException
     */
    public static function save(string $page, Request $request): void
    {
        $errors = [];
        $content = [];
        // new pictures arrive as files, apart from the other fields: put them back in their place
        $input = array_replace_recursive($request->input('content', []), $request->allFiles()['content'] ?? []);
        foreach (self::pages()[$page]['sections'] as $sectionKey => $section) {
            foreach ($section['fields'] as $fieldKey => $field) {
                $path = "content.$sectionKey.$fieldKey";
                $content[$sectionKey][$fieldKey] = self::clean($field, $input[$sectionKey][$fieldKey] ?? null, $path, $page, $request, $errors);
            }
        }
        if ($errors) {
            throw ValidationException::withMessages($errors);
        }

        $record = SitePage::firstOrNew(['key' => $page]);
        $before = self::uploads($record->content ?? []);
        $record->content = $content;
        $record->save();

        foreach (array_diff($before, self::uploads($content)) as $old) {
            PublicUpload::delete($old);
        }
    }

    /** @param  array<string, mixed>  $field */
    private static function defaultValue(array $field): mixed
    {
        if ($field['type'] === 'list') {
            return array_map(fn (array $item) => collect($field['fields'])
                ->map(fn (array $sub, string $key) => self::normalise($sub, $item[$key] ?? self::defaultValue($sub)))
                ->all(), $field['default'] ?? []);
        }

        return $field['default'] ?? (in_array($field['type'], ['images'], true) ? [] : '');
    }

    /**
     * Give a stored or default value the shape its field type expects.
     *
     * @param  array<string, mixed>  $field
     */
    private static function normalise(array $field, mixed $raw): mixed
    {
        return match ($field['type']) {
            'text', 'textarea', 'lines' => is_array($raw)
                ? ['en' => (string) ($raw['en'] ?? ''), 'km' => (string) ($raw['km'] ?? '')]
                : ['en' => (string) $raw, 'km' => ''],
            'images' => array_values(array_filter(array_map('strval', (array) $raw), 'strlen')),
            'list' => array_values(array_map(fn ($item) => collect($field['fields'])
                ->map(fn (array $sub, string $key) => self::normalise($sub, is_array($item) ? ($item[$key] ?? self::defaultValue($sub)) : ''))
                ->all(), is_array($raw) ? $raw : [])),
            default => (string) ($raw ?? ''),
        };
    }

    /**
     * The website value of a field; Khmer text is added to $translations.
     *
     * @param  array<string, mixed>  $field
     * @param  array<string, string>  $translations
     */
    private static function english(array $field, mixed $value, array &$translations): mixed
    {
        if ($field['type'] === 'list') {
            return array_map(fn (array $item) => collect($field['fields'])
                ->map(fn (array $sub, string $key) => self::english($sub, $item[$key], $translations))
                ->all(), $value);
        }
        if (! in_array($field['type'], self::TRANSLATED, true)) {
            return $value;
        }

        if ($field['type'] === 'lines') {
            $en = self::splitLines($value['en']);
            $km = self::splitLines($value['km']);
            foreach ($en as $i => $line) {
                if (($km[$i] ?? '') !== '') {
                    $translations[$line] = $km[$i];
                }
            }

            return $en;
        }

        if ($value['en'] !== '' && $value['km'] !== '') {
            $translations[$value['en']] = $value['km'];
        }

        return $value['en'];
    }

    /** @return list<string> */
    private static function splitLines(string $text): array
    {
        return array_values(array_filter(array_map('trim', preg_split('/\R/u', $text)), 'strlen'));
    }

    /**
     * Check and tidy one submitted value.
     *
     * @param  array<string, mixed>  $field
     * @param  array<string, string>  $errors
     */
    private static function clean(array $field, mixed $value, string $path, string $page, Request $request, array &$errors): mixed
    {
        switch ($field['type']) {
            case 'text':
            case 'textarea':
            case 'lines':
                $limit = $field['type'] === 'text' ? 300 : 5000;
                $value = is_array($value) ? $value : [];

                return [
                    'en' => mb_substr(trim((string) ($value['en'] ?? '')), 0, $limit),
                    'km' => mb_substr(trim((string) ($value['km'] ?? '')), 0, $limit),
                ];

            case 'url':
                $url = trim((string) $value);
                if ($url !== '' && (! filter_var($url, FILTER_VALIDATE_URL) || ! preg_match('#^https?://#i', $url))) {
                    $errors[$path] = $field['label'].': enter a full link starting with https://';
                }

                return $url;

            case 'image':
                return self::picture(is_array($value) ? $value : [], $path, $page, $request, $errors) ?? '';

            case 'images':
                $pictures = [];
                foreach (is_array($value) ? $value : [] as $key => $entry) {
                    $picture = self::picture(is_array($entry) ? $entry : [], "$path.$key", $page, $request, $errors);
                    if ($picture) {
                        $pictures[] = $picture;
                    }
                }

                return array_slice($pictures, 0, 20);

            case 'list':
                $items = [];
                foreach (is_array($value) ? $value : [] as $index => $item) {
                    $row = [];
                    foreach ($field['fields'] as $subKey => $sub) {
                        $row[$subKey] = self::clean($sub, is_array($item) ? ($item[$subKey] ?? null) : null, "$path.$index.$subKey", $page, $request, $errors);
                    }
                    $items[] = $row;
                }

                return array_slice($items, 0, 40);
        }

        return null;
    }

    /**
     * A picture entry is either ['image' => existing path or link] or ['file' => upload].
     *
     * @param  array<string, mixed>  $entry
     * @param  array<string, string>  $errors
     */
    private static function picture(array $entry, string $path, string $page, Request $request, array &$errors): ?string
    {
        $file = $request->file("$path.file");
        if ($file instanceof UploadedFile) {
            $check = Validator::make(['file' => $file], ['file' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:'.config('aquaholic.uploads.max_kb')]]);
            if ($check->fails()) {
                $errors[$path] = 'Picture: '.$check->errors()->first('file');

                return null;
            }

            return PublicUpload::store($file, 'pages/'.$page);
        }

        $image = trim((string) ($entry['image'] ?? ''));

        return preg_match('#^(/assets/|/uploads/|https?://)#i', $image) ? $image : null;
    }

    /**
     * Paths of uploaded pictures inside saved content.
     *
     * @param  array<mixed>  $content
     * @return list<string>
     */
    private static function uploads(array $content): array
    {
        $found = [];
        array_walk_recursive($content, function ($value) use (&$found) {
            if (is_string($value) && str_starts_with($value, '/uploads/pages/')) {
                $found[] = $value;
            }
        });

        return array_values(array_unique($found));
    }
}
