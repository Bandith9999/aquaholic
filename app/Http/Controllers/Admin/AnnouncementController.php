<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Announcement;
use App\Models\Booking;
use App\Models\Customer;
use App\Support\ParentTelegram;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/** Admin: write to all parents on Telegram, and see what was sent. */
class AnnouncementController extends Controller
{
    private const SECONDS = 25; // what is left goes with the hourly job (announcements:send)

    public function index(): Response
    {
        return Inertia::render('dashboard/announcements', [
            'announcements' => Announcement::with('user')->latest()->latest('id')->paginate(25)
                ->through(fn (Announcement $a) => [
                    'id' => $a->id, 'message' => $a->message, 'by' => $a->user?->name, 'sentCount' => $a->sent_count, 'isFinished' => $a->finished_at !== null,
                    'created' => $a->created_at->timezone(Booking::TIMEZONE)->format('Y-m-d H:i'),
                ]),
            'audience' => ParentTelegram::isReady() ? Announcement::audience() : 0,
            'parents' => Customer::whereNull('disabled_at')->count(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate(['message' => ['required', 'string', 'max:3000']], ['message.required' => 'Write a message.']);
        if (! ParentTelegram::isReady() || Announcement::audience() === 0) {
            throw ValidationException::withMessages(['message' => 'No parent has connected Telegram yet.']);
        }

        $announcement = Announcement::create(['user_id' => $request->user()->id, 'message' => $data['message']]);
        defer(fn () => $announcement->deliver(self::SECONDS))->always();

        return back()->with('success', 'Announcement is being sent.');
    }
}
