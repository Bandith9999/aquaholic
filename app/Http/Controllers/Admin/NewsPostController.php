<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\NewsPost;
use App\Support\PublicUpload;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/** Admin: club news. Photos are saved in public/uploads/news. */
class NewsPostController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('dashboard/news/index', [
            'posts' => NewsPost::orderByRaw('published_on IS NULL')->orderByDesc('published_on')->orderBy('sort_order')->get()
                ->map(fn (NewsPost $p) => [
                    'id' => $p->id, 'slug' => $p->slug, 'title' => $p->title, 'tag' => $p->tag, 'image' => $p->image,
                    'date' => $p->published_on?->format('Y-m-d'), 'isPublished' => $p->is_published,
                ]),
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('dashboard/news/edit', ['post' => null]);
    }

    public function store(Request $request): RedirectResponse
    {
        $post = new NewsPost;
        $this->save($request, $post);

        return redirect()->route('dashboard.news.index')->with('success', 'News post published.');
    }

    public function edit(NewsPost $newsPost): Response
    {
        return Inertia::render('dashboard/news/edit', ['post' => [
            ...$newsPost->toPublicArray(),
            'key' => $newsPost->id,
            'isPublished' => $newsPost->is_published,
            'sortOrder' => $newsPost->sort_order,
        ]]);
    }

    public function update(Request $request, NewsPost $newsPost): RedirectResponse
    {
        $this->save($request, $newsPost);

        return redirect()->route('dashboard.news.index')->with('success', 'News post saved.');
    }

    public function destroy(NewsPost $newsPost): RedirectResponse
    {
        PublicUpload::delete($newsPost->image);
        collect($newsPost->gallery ?? [])->pluck('image')->each(fn (string $path) => PublicUpload::delete($path));
        $newsPost->delete();

        return back()->with('success', 'News post deleted.');
    }

    private function save(Request $request, NewsPost $post): void
    {
        $maxKb = config('aquaholic.uploads.max_kb');
        $data = $request->validate([
            'title' => ['required', 'string', 'max:160'],
            'slug' => ['nullable', 'string', 'max:80', 'alpha_dash', Rule::unique('news_posts', 'slug')->ignore($post->id)],
            'tag' => ['nullable', 'string', 'max:40'],
            'date' => ['nullable', 'date_format:Y-m-d'],
            'summary' => ['required', 'string', 'max:500'],
            'body' => ['required', 'string', 'max:20000'], // paragraphs separated by a blank line
            'alt' => ['nullable', 'string', 'max:160'],
            'image_url' => ['nullable', 'url', 'max:500'],
            'image_file' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:'.$maxKb],
            'gallery' => ['nullable', 'array'], 'gallery.*.image' => ['required', 'string'], 'gallery.*.caption' => ['nullable', 'string', 'max:150'],
            'new_gallery' => ['nullable', 'array', 'max:24'], 'new_gallery.*.file' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:'.$maxKb],
            'new_gallery.*.caption' => ['nullable', 'string', 'max:150'],
            'is_published' => ['boolean'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
        ]);

        $image = $post->image;
        if ($request->hasFile('image_file')) {
            PublicUpload::delete($post->image);
            $image = PublicUpload::store($request->file('image_file'), 'news', $data['title']);
        } elseif (! empty($data['image_url']) && $data['image_url'] !== $post->image) {
            PublicUpload::delete($post->image);
            $image = $data['image_url'];
        }

        $post->fill([
            'gallery' => $this->savedGallery($request, $post, $data),
            'title' => $data['title'],
            'slug' => ($data['slug'] ?? null) ?: ($post->slug ?: $this->uniqueSlug($data['title'])),
            'tag' => $data['tag'] ?? null,
            'published_on' => $data['date'] ?? null,
            'summary' => $data['summary'],
            'body' => array_values(array_filter(array_map('trim', preg_split('/\R\s*\R/', $data['body'])), 'strlen')),
            'alt' => $data['alt'] ?? null,
            'image' => $image,
            'is_published' => $request->boolean('is_published', true),
            'sort_order' => $data['sort_order'] ?? 0,
        ])->save();
    }

    /**
     * Keep the listed photos the post already has, delete the removed ones, and add new uploads.
     *
     * @param  array<string, mixed>  $data
     * @return list<array{image: string, caption: string}>
     */
    private function savedGallery(Request $request, NewsPost $post, array $data): array
    {
        $current = collect($post->gallery ?? []);
        $keep = collect($data['gallery'] ?? [])
            ->filter(fn (array $item) => $current->contains('image', $item['image']))
            ->map(fn (array $item) => ['image' => $item['image'], 'caption' => trim($item['caption'] ?? '')])
            ->values();
        $current->pluck('image')->diff($keep->pluck('image'))->each(fn (string $path) => PublicUpload::delete($path));

        foreach ($request->file('new_gallery') ?? [] as $i => $upload) {
            $keep->push([
                'image' => PublicUpload::store($upload['file'], 'news/gallery', $data['title']),
                'caption' => trim($data['new_gallery'][$i]['caption'] ?? ''),
            ]);
        }

        return $keep->all();
    }

    private function uniqueSlug(string $title): string
    {
        $base = Str::slug($title) ?: 'post';
        $slug = $base;
        for ($i = 2; NewsPost::where('slug', $slug)->exists(); $i++) {
            $slug = $base.'-'.$i;
        }

        return $slug;
    }
}
