<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SitePage;
use App\Support\SiteContent;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Inertia\Inertia;
use Inertia\Response;

/** Admin: the text and pictures of the website pages (config/site-content.php). */
class SitePageController extends Controller
{
    public function index(): Response
    {
        $saved = SitePage::pluck('updated_at', 'key');

        return Inertia::render('dashboard/website/index', [
            'pages' => collect(SiteContent::pages())->map(fn (array $page, string $key) => [
                'key' => $key,
                'label' => $page['label'],
                'description' => $page['description'] ?? null,
                'sections' => collect($page['sections'])->pluck('label')->all(),
                'url' => $this->publicUrl($key),
                'updated' => $saved->has($key) ? Carbon::parse($saved->get($key))->toIso8601String() : null,
            ])->values(),
        ]);
    }

    public function edit(string $page): Response
    {
        abort_unless(SiteContent::exists($page), 404);
        $definition = SiteContent::pages()[$page];

        return Inertia::render('dashboard/website/edit', [
            'page' => [
                'key' => $page,
                'label' => $definition['label'],
                'description' => $definition['description'] ?? null,
                'url' => $this->publicUrl($page),
            ],
            'sections' => collect($definition['sections'])->map(fn (array $section, string $key) => [
                'key' => $key,
                'label' => $section['label'],
                'hint' => $section['hint'] ?? null,
                'fields' => collect($section['fields'])->map(fn (array $field, string $fieldKey) => [
                    'key' => $fieldKey,
                    ...collect($field)->except('default')->all(),
                    'fields' => isset($field['fields'])
                        ? collect($field['fields'])->map(fn (array $sub, string $subKey) => ['key' => $subKey, ...collect($sub)->except('default')->all()])->values()
                        : null,
                ])->values(),
            ])->values(),
            'content' => SiteContent::editorValues($page),
        ]);
    }

    public function update(Request $request, string $page): RedirectResponse
    {
        abort_unless(SiteContent::exists($page), 404);
        SiteContent::save($page, $request);

        return back()->with('success', SiteContent::pages()[$page]['label'].' saved.');
    }

    private function publicUrl(string $page): string
    {
        return match ($page) {
            'site', 'home' => '/',
            default => '/'.$page,
        };
    }
}
