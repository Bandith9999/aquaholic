<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Enquiry;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/** Admin: questions sent from the Contact page, and their answers for Community questions on that page. */
class EnquiryController extends Controller
{
    private const GROUPS = ['new', 'published', 'handled'];

    public function index(Request $request): Response
    {
        $search = trim($request->string('search')->limit(100, '')->toString());
        $show = in_array($request->query('show'), self::GROUPS, true) ? $request->query('show') : 'all';
        $found = Enquiry::query()->when($search !== '', fn (Builder $q) => $q->search($search));

        return Inertia::render('dashboard/enquiries', [
            'filters' => ['search' => $search, 'show' => $show],
            'counts' => ['all' => (clone $found)->count(), ...collect(self::GROUPS)->mapWithKeys(fn (string $group) => [$group => (clone $found)->inGroup($group)->count()])],
            'enquiries' => $found->when($show !== 'all', fn (Builder $q) => $q->inGroup($show))
                ->orderBy('is_handled')->latest()->latest('id')->paginate(25)->withQueryString()
                ->through(fn (Enquiry $e) => [
                    ...$e->only(['id', 'name', 'contact', 'swimmer_age', 'level', 'lesson_type', 'session_length', 'message', 'question', 'answer', 'is_handled']),
                    'isPublished' => $e->published_at !== null,
                    'created' => $e->created_at->format('Y-m-d H:i'),
                ]),
        ]);
    }

    public function update(Request $request, Enquiry $enquiry): RedirectResponse
    {
        $enquiry->update($request->validate(['is_handled' => ['required', 'boolean']]));

        return back();
    }

    /** The question as visitors read it can differ from what was sent, e.g. without a child's name. */
    public function answer(Request $request, Enquiry $enquiry): RedirectResponse
    {
        $data = $request->validate([
            'question' => ['required', 'string', 'max:2000'],
            'answer' => ['required', 'string', 'max:3000'],
            'publish' => ['required', 'boolean'],
        ]);
        $enquiry->update([
            'question' => $data['question'],
            'answer' => $data['answer'],
            'published_at' => $data['publish'] ? ($enquiry->published_at ?? now()) : null,
            'is_handled' => true,
        ]);

        return back()->with('success', $data['publish'] ? 'The question and answer are on the Contact page.' : 'Answer saved. It is not on the website.');
    }

    public function destroy(Enquiry $enquiry): RedirectResponse
    {
        $enquiry->delete();

        return back()->with('success', 'Question deleted.');
    }
}
