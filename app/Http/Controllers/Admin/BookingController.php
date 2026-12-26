<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Coach;
use App\Models\LessonType;
use App\Models\SessionLength;
use App\Models\Swimmer;
use App\Support\Notify;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/** Booking requests: admins manage all, coaches confirm or cancel their own. Confirming one blocks that coach's time on the booking page. */
class BookingController extends Controller
{
    public function index(Request $request): Response
    {
        $status = $request->query('status', 'upcoming');

        $bookings = Booking::with(['lessonType', 'coach', 'handledBy', 'swimmer', 'customer.swimmers'])
            ->when($status === 'upcoming', fn ($q) => $q->whereIn('status', ['pending', 'confirmed'])->whereDate('date', '>=', today()))
            ->when($status === 'notes', fn ($q) => $q->noteWaiting())
            ->when(in_array($status, Booking::STATUSES, true), fn ($q) => $q->where('status', $status))
            ->orderBy('date', $status === 'upcoming' ? 'asc' : 'desc')->orderBy('start_time')
            ->paginate(25)->withQueryString();
        Booking::findConflicts($bookings->getCollection());
        $bookings->through(fn (Booking $b) => $b->toDashboardArray(forAdmin: true));

        return Inertia::render('dashboard/bookings', [
            'bookings' => $bookings,
            'status' => $status,
            'assign' => $this->toAssign($request->integer('assign')), // from a notification
            'openNote' => $request->integer('note') ?: null, // from a notification
            'notesWaiting' => Booking::noteWaiting()->count(),
            'coaches' => Coach::orderBy('name')->get(['slug', 'name']),
            ...LessonType::bookingChoices(),
        ]);
    }

    /** @return array<string, mixed>|null the request to choose a coach for, when it is still waiting */
    private function toAssign(int $id): ?array
    {
        $found = Booking::with(['lessonType', 'coach', 'handledBy', 'swimmer', 'customer.swimmers'])->whereKey($id)->where('status', 'pending')->get();
        Booking::findConflicts($found);

        return $found->first()?->toDashboardArray(forAdmin: true);
    }

    /** What to add to the message when confirming left other requests without a coach. */
    private function coachNeeded(Booking $booking, bool $isAdmin): string
    {
        $count = Notify::coachNeeded($booking);
        if ($count === 0) {
            return '';
        }

        return ' '.($count === 1 ? '1 other request' : $count.' other requests').' at this time '.($count === 1 ? 'needs' : 'need').' a new coach'.($isAdmin ? '.' : ': the admin has been told.');
    }

    /** Add a lesson by hand. Admins choose the coach; a coach books only for themselves. */
    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('create', Booking::class);
        $isAdmin = $request->user()->isAdmin();
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'contact' => ['required', 'string', 'max:120'],
            'swimmer_age' => ['nullable', 'string', 'max:60'],
            'lesson_type' => ['required', 'string', Rule::exists('lesson_types', 'slug')->withoutTrashed()],
            'length' => ['required', 'integer', Rule::in(SessionLength::minutes())],
            'date' => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
            'start' => ['required', 'date_format:H:i'],
            'coach' => ['nullable', 'string', Rule::exists('coaches', 'slug'), Rule::requiredIf($isAdmin && $request->input('status') === 'confirmed')],
            'location' => ['nullable', 'string', 'max:1000'],
            'notes' => ['nullable', 'string', 'max:3000'],
            'status' => ['required', Rule::in(['pending', 'confirmed'])],
            'swimmer' => ['nullable', 'integer', Rule::exists('swimmers', 'id')],
        ], ['coach.required' => 'Choose a coach before confirming.']);

        // from a user account's page: the lesson goes on that swimmer's record
        $swimmer = isset($data['swimmer']) ? Swimmer::with('customer')->findOrFail($data['swimmer']) : null;
        if ($swimmer) {
            Gate::authorize('update', $swimmer);
        }

        $coach = $isAdmin ? Coach::where('slug', $data['coach'] ?? null)->first() : $request->user()->coach;
        $booking = new Booking([
            'customer_id' => $swimmer?->customer_id,
            'swimmer_id' => $swimmer?->id,
            'ref' => Booking::newRef($data['date']),
            'lesson_type_id' => LessonType::where('slug', $data['lesson_type'])->value('id'),
            'coach_id' => $coach?->id,
            'date' => $data['date'],
            'start_time' => $data['start'],
            'length' => (int) $data['length'],
            'location' => $data['location'] ?? null,
            'status' => $data['status'],
            'handled_by_id' => $request->user()->id,
            'handled_at' => now(),
            'customer_name' => $swimmer->customer->name ?? $data['name'],
            'contact' => $data['contact'],
            'swimmer_age' => $data['swimmer_age'] ?? null,
            'notes' => $data['notes'] ?? null,
        ]);
        if ($coach && $clash = $booking->clashFor($coach)) {
            throw ValidationException::withMessages(['coach' => $clash]);
        }
        $booking->save();
        if ($swimmer && ! $swimmer->customer->contact) {
            $swimmer->customer->update(['contact' => $data['contact']]);
        }
        Notify::bookingAdded($booking, $request->user());

        return back()->with('success', 'Booking '.$booking->ref.' added.'.$this->coachNeeded($booking, $isAdmin));
    }

    /**
     * Confirm, cancel (by whom and why), or set back to pending: that reopens a cancelled booking,
     * and with a coach assigns the request to them. Only admins choose the coach. Marking a lesson as
     * done is in BookingReportController; an admin undoes it here by setting it back to confirmed.
     */
    public function update(Request $request, Booking $booking): RedirectResponse
    {
        Gate::authorize('update', $booking);
        $isAdmin = $request->user()->isAdmin();
        $status = $request->input('status');
        $data = $request->validate([
            'status' => ['required', Rule::in($isAdmin ? ['pending', 'confirmed', 'cancelled'] : ['confirmed', 'cancelled'])],
            'coach' => ['nullable', 'string', Rule::exists('coaches', 'slug'), Rule::requiredIf($isAdmin && $status === 'confirmed')],
            'cancelled_by' => ['nullable', Rule::in(Booking::CANCELLED_BY), Rule::requiredIf($status === 'cancelled')],
            'cancel_reason' => ['nullable', 'string', 'max:300', Rule::requiredIf($status === 'cancelled')],
        ], [
            'coach.required' => 'Choose a coach before confirming.',
            'cancelled_by.required' => 'Choose who cancelled.',
            'cancel_reason.required' => 'Add a reason.',
        ]);

        $changes = ['status' => $status, 'cancelled_by' => null, 'cancel_reason' => null,
            'handled_by_id' => $request->user()->id, 'handled_at' => now()];
        $coach = $isAdmin ? Coach::where('slug', $data['coach'] ?? null)->first() : $booking->coach;
        if ($coach && $status !== 'cancelled') {
            if ($clash = $booking->clashFor($coach)) {
                throw ValidationException::withMessages(['coach' => $clash]);
            }
            $changes['coach_id'] = $coach->id;
        } elseif ($status === 'cancelled') {
            $changes = [...$changes, 'cancelled_by' => $data['cancelled_by'], 'cancel_reason' => $data['cancel_reason']];
        }
        [$previousStatus, $previousCoachId] = [$booking->status, $booking->coach_id];
        $booking->update($changes);
        Notify::bookingChanged($booking, $request->user(), $previousStatus, $previousCoachId);

        $done = match (true) {
            $status !== 'pending' => $status,
            $coach !== null => 'assigned to '.$coach->name,
            default => 'reopened',
        };

        return back()->with('success', 'Booking '.$booking->ref.' '.$done.'.'.$this->coachNeeded($booking, $isAdmin));
    }

    /** Move a lesson to another day or time. It keeps its coach and status; the others involved are told. */
    public function reschedule(Request $request, Booking $booking): RedirectResponse
    {
        Gate::authorize('update', $booking);
        if (! in_array($booking->status, ['pending', 'confirmed'], true)) {
            throw ValidationException::withMessages(['date' => 'This lesson can no longer be moved.']);
        }
        $data = $request->validate(['date' => ['required', 'date_format:Y-m-d'], 'start' => ['required', 'date_format:H:i']]);

        $previous = $booking->startsAt();
        $booking->fill(['date' => $data['date'], 'start_time' => $data['start']]);
        if ($booking->startsAt()->equalTo($previous)) {
            throw ValidationException::withMessages(['date' => 'Choose another day or time.']);
        }
        if ($booking->startsAt()->isPast()) {
            throw ValidationException::withMessages(['date' => 'This time has already passed.']);
        }
        if ($booking->coach && $clash = $booking->clashFor($booking->coach)) {
            throw ValidationException::withMessages(['date' => $clash]);
        }
        $booking->fill(['handled_by_id' => $request->user()->id, 'handled_at' => now()])->save();
        Notify::bookingMoved($booking, $request->user(), $previous);

        return back()->with('success', 'Booking '.$booking->ref.' moved to '.$booking->startsAt()->format('D j M, H:i').'.'.$this->coachNeeded($booking, $request->user()->isAdmin()));
    }

    /** Where the lesson takes place, as text or a Google Maps link; empty clears it. */
    public function updateLocation(Request $request, Booking $booking): RedirectResponse
    {
        Gate::authorize('update', $booking);
        $booking->update($request->validate(['location' => ['present', 'nullable', 'string', 'max:1000']]));

        return back()->with('success', 'Location saved.');
    }

    /** Which of the user's swimmers the lesson was for, so it shows on their record. */
    public function updateSwimmer(Request $request, Booking $booking): RedirectResponse
    {
        Gate::authorize('viewReport', $booking);
        $data = $request->validate(['swimmer' => ['required', 'integer', Rule::exists('swimmers', 'id')->where('customer_id', $booking->customer_id)]]);
        $booking->update(['swimmer_id' => $data['swimmer']]);

        return back()->with('success', 'Lesson added to the swimmer.');
    }

    public function destroy(Booking $booking): RedirectResponse
    {
        Storage::disk('local')->deleteDirectory($booking->reportFolder());
        $booking->delete();

        return back()->with('success', 'Booking deleted.');
    }
}
