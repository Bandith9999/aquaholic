<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Enquiry;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/** Admin: enquiries sent from the Contact page. */
class EnquiryController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('dashboard/enquiries', [
            'enquiries' => Enquiry::orderBy('is_handled')->latest()->paginate(25)
                ->through(fn (Enquiry $e) => [
                    ...$e->only(['id', 'name', 'contact', 'swimmer_age', 'level', 'lesson_type', 'session_length', 'message', 'is_handled']),
                    'created' => $e->created_at->format('Y-m-d H:i'),
                ]),
        ]);
    }

    public function update(Request $request, Enquiry $enquiry): RedirectResponse
    {
        $enquiry->update($request->validate(['is_handled' => ['required', 'boolean']]));

        return back();
    }

    public function destroy(Enquiry $enquiry): RedirectResponse
    {
        $enquiry->delete();

        return back()->with('success', 'Enquiry deleted.');
    }
}
