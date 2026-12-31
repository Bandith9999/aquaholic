<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Coach;
use App\Models\Customer;
use App\Models\LessonType;
use App\Models\SessionLength;
use App\Models\Swimmer;
use App\Models\WeeklyBooking;
use App\Support\CambodianPhone;
use App\Support\MapPlace;
use App\Support\Notify;
use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/** Bookings: admins manage all, coaches their own. A lesson is confirmed as soon as it is booked; pending is only one that still needs a coach. */
class BookingController extends Controller
{
    private const LISTS = ['upcoming', 'payments', 'pending', 'confirmed', 'done', 'notes', 'cancelled', 'all'];

    /** How many days one new booking can have. */
    private const MAX_DAYS = 7;

    /** For the whole lesson, in US$. */
    private const PRICE = ['numeric', 'decimal:0,2', 'min:0', 'max:10000'];

    public function index(Request $request): Response
    {
        $status = in_array($request->query('status'), self::LISTS, true) ? $request->query('status') : 'upcoming';
        $week = $status === 'upcoming' ? $this->week($request->query('date')) : null;

        $bookings = Booking::forStaff()->with(['lessonType', 'coach', 'handledBy', 'swimmer', 'customer.swimmers'])
            // earlier lessons stay in the list until they are finished
            ->when($week, fn ($q) => $this->upcoming($q)->whereDate('date', '<=', $week['to'])->when(! $week['isNow'], fn ($q) => $q->whereDate('date', '>=', $week['from'])))
            ->when($status === 'notes', fn ($q) => $q->noteWaiting())
            ->when($status === 'pending', fn ($q) => $q->needsCoach())
            ->when($status === 'payments', fn ($q) => $q->paymentWaiting())
            ->when(in_array($status, ['confirmed', 'done', 'cancelled'], true), fn ($q) => $q->where('status', $status))
            ->orderBy('date', in_array($status, ['upcoming', 'pending'], true) ? 'asc' : 'desc')->orderBy('start_time')
            ->paginate($week ? 200 : 25)->withQueryString();
        Booking::prepareForDashboard($bookings->getCollection());
        $bookings->through(fn (Booking $b) => $b->toDashboardArray(forAdmin: true));

        return Inertia::render('dashboard/bookings', [
            'bookings' => $bookings,
            'status' => $status,
            'week' => $week,
            // from a notification
            'assign' => $this->opened($request->integer('assign'), 'pending'),
            'openBooking' => $this->opened($request->integer('booking')),
            'openNote' => $request->integer('note') ?: null, // from a notification
            'needsCoach' => Booking::needsCoach()->count(),
            'paymentsWaiting' => Booking::paymentWaiting()->count(),
            'notesWaiting' => Booking::noteWaiting()->count(),
            'coaches' => Coach::orderBy('name')->get(['slug', 'name']),
            ...LessonType::bookingChoices(),
        ]);
    }

    /**
     * @param  Builder<Booking>  $query
     * @return Builder<Booking>
     */
    private function upcoming(Builder $query): Builder
    {
        return $query->where(fn ($q) => $q->where('status', 'confirmed')->orWhere(fn ($q) => $q->needsCoach()));
    }

    /**
     * The week of upcoming lessons to show, Monday to Sunday. Without a date it is this week, or the first one with
     * lessons. Earlier lessons that are not finished yet are in this week.
     *
     * @return array{from: string, to: string, isNow: bool, previous: string|null, next: string|null}
     */
    private function week(mixed $date): array
    {
        $now = now(Booking::TIMEZONE)->startOfWeek(Carbon::MONDAY)->toDateString();
        if (! is_string($date) || ! Carbon::canBeCreatedFromFormat($date, 'Y-m-d')) {
            $date = $this->upcoming(Booking::query())->min('date') ?? $now;
        }
        $from = Carbon::parse(max(substr($date, 0, 10), $now))->startOfWeek(Carbon::MONDAY);
        $to = $from->copy()->addDays(6)->toDateString();
        $isNow = $from->toDateString() === $now;

        return [
            'from' => $from->toDateString(), 'to' => $to, 'isNow' => $isNow,
            'previous' => $isNow ? null : $from->copy()->subWeek()->toDateString(),
            'next' => $this->upcoming(Booking::query())->whereDate('date', '>', $to)->exists() ? $from->copy()->addWeek()->toDateString() : null,
        ];
    }

    /** @return array<string, mixed>|null one booking to open at once, when it still has this status */
    private function opened(int $id, ?string $status = null): ?array
    {
        $found = Booking::forStaff()->with(['lessonType', 'coach', 'handledBy', 'swimmer', 'customer.swimmers'])->whereKey($id)->when($status, fn ($q) => $q->where('status', $status))->get();
        Booking::prepareForDashboard($found);

        return $found->first()?->toDashboardArray(forAdmin: true);
    }

    /** What to add to the message when confirming left other requests without a coach. */
    private function coachNeeded(Booking $booking, bool $isAdmin): string
    {
        $count = Notify::coachNeeded($booking);
        if ($count === 0) {
            return '';
        }

        return ' '.($count === 1 ? '1 other lesson' : $count.' other lessons').' at this time '.($count === 1 ? 'needs' : 'need').' a new coach'.($isAdmin ? '.' : ': the admin has been told.');
    }

    /** Where the earlier lessons of the person with this phone number or Telegram were. Coaches only see their own lessons. */
    public function previousPlaces(Request $request): JsonResponse
    {
        Gate::authorize('create', Booking::class);
        $contact = trim((string) $request->validate(['contact' => ['required', 'string', 'max:120']])['contact']);
        $phone = CambodianPhone::normalize($contact);
        $lessons = Booking::when(! $request->user()->isAdmin(), fn ($q) => $q->where('coach_id', $request->user()->coach_id))
            ->where(fn ($q) => $q->where('contact', $contact)
                ->when($phone, fn ($q) => $q->orWhere('contact', $phone)->orWhereRelation('customer', 'phone', $phone)));

        return response()->json(Booking::previousPlaces($lessons));
    }

    /** Add a lesson by hand, on one or more days, once or every week until it is stopped. Admins choose the coach; a coach books only for themselves. */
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
            'coach' => ['nullable', 'string', Rule::exists('coaches', 'slug'), Rule::requiredIf($isAdmin)],
            'location' => ['nullable', 'string', 'max:1000'],
            'notes' => ['nullable', 'string', 'max:3000'],
            'swimmer' => ['nullable', 'integer', function (string $attribute, mixed $value, Closure $fail) use ($request) {
                if (Swimmer::knownBy($request->user())->whereKey($value)->doesntExist()) {
                    $fail('Choose the swimmer again.');
                }
            }],
            'weekly' => ['nullable', 'boolean'],
            'more' => ['nullable', 'array', 'max:'.(self::MAX_DAYS - 1)], // other days of the same lesson
            'more.*.date' => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
            'more.*.start' => ['required', 'date_format:H:i'],
            'price' => ['nullable', ...self::PRICE],
        ], ['coach.required' => 'Choose a coach.', 'more.*.date.required' => 'Choose a date.', 'more.*.date.after_or_equal' => 'Choose a day from today.', 'more.*.start.required' => 'Choose a time.']);
        $isWeekly = $request->boolean('weekly');
        $this->refuseSameDays($data, $isWeekly);

        // a swimmer we already have: the lesson goes on their record
        $swimmer = isset($data['swimmer']) ? Swimmer::with('customer')->findOrFail($data['swimmer']) : null;

        $coach = $isAdmin ? Coach::where('slug', $data['coach'] ?? null)->first() : $request->user()->coach;
        $lessonType = LessonType::firstWhere('slug', $data['lesson_type']);
        $booking = new Booking([
            'customer_id' => $swimmer?->customer_id,
            'swimmer_id' => $swimmer?->id,
            'ref' => Booking::newRef($data['date']),
            'lesson_type_id' => $lessonType->id,
            'coach_id' => $coach?->id,
            'date' => $data['date'],
            'start_time' => $data['start'],
            'length' => (int) $data['length'],
            'location' => $data['location'] ?? null,
            'status' => 'confirmed',
            'handled_by_id' => $request->user()->id,
            'handled_at' => now(),
            'customer_name' => $swimmer?->customer->name ?? $swimmer->name ?? $data['name'],
            'contact' => $data['contact'],
            'swimmer_age' => $data['swimmer_age'] ?? null,
            'notes' => $data['notes'] ?? null,
        ]);
        if ($isAdmin && isset($data['price']) && (float) $data['price'] !== $lessonType->totalFor((int) $data['length'])) {
            $booking->price = $data['price']; // else it follows the price list until the lesson is finished; weekly lessons keep it (bookAhead)
        }
        $phone = CambodianPhone::normalize($data['contact']);
        if (! $swimmer?->customer_id && $phone && $customer = Customer::firstWhere('phone', $phone)) {
            $booking->assignToAccount($customer);
        }
        $lessons = $this->saveDays($booking, $coach, $data['more'] ?? []);
        if ($swimmer?->customer && ! $swimmer->customer->contact) {
            $swimmer->customer->update(['contact' => $data['contact']]);
        } elseif ($booking->swimmer && ! $booking->customer_id) {
            $booking->swimmer->update(['contact' => $data['contact']]); // the newest one
        }
        Notify::bookingAdded($lessons, $request->user(), $isWeekly);
        $all = $lessons;
        $message = $lessons->count() === 1 ? 'Booking '.$booking->ref.' added.'
            : $lessons->count().' lessons added: '.$lessons->map(fn (Booking $lesson) => $lesson->date->format('D j M'))->join(', ', ' and ').'.';
        if ($isWeekly) {
            $leftOut = new Collection;
            foreach ($lessons as $lesson) {
                [$added, $busy] = WeeklyBooking::startFrom($lesson)->bookAhead();
                $all = $all->concat($added);
                $leftOut = $leftOut->concat($busy);
            }
            $message = 'Weekly lesson added, every '.$lessons->map(fn (Booking $lesson) => $lesson->date->format('l'))->unique()->join(', ', ' and ').'.'
                .($leftOut->isEmpty() ? '' : ' Not booked, because the coach is busy: '.$leftOut->sortBy('date')->map(fn (Booking $lesson) => $lesson->date->format('j M'))->join(', ', ' and ').'.');
        }

        return back()->with('success', $message.$all->map(fn (Booking $lesson) => $this->coachNeeded($lesson, $isAdmin))->join(''));
    }

    /**
     * Two days in one form can't be the same time, or for weekly lessons the same time on the same weekday.
     *
     * @param  array{date: string, start: string, more?: list<array{date: string, start: string}>|null}  $data
     */
    private function refuseSameDays(array $data, bool $isWeekly): void
    {
        $time = fn (array $day) => date($isWeekly ? 'l' : 'Y-m-d', strtotime($day['date'])).' '.$day['start'];
        $times = [$time($data)];
        foreach ($data['more'] ?? [] as $i => $day) {
            if (in_array($time($day), $times, true)) {
                throw ValidationException::withMessages(["more.$i.date" => $isWeekly ? 'This weekday and time is already in the list.' : 'This day and time is already in the list.']);
            }
            $times[] = $time($day);
        }
    }

    /**
     * Saves the lesson, and the same one on the other days: all of them, or none when the coach is not free.
     *
     * @param  list<array{date: string, start: string}>  $more
     * @return Collection<int, Booking>
     */
    private function saveDays(Booking $first, Coach $coach, array $more): Collection
    {
        MapPlace::name($first->location); // looks up a map link, so not while the coach is locked

        return DB::transaction(function () use ($first, $coach, $more) {
            Coach::whereKey($coach->id)->lockForUpdate()->first();
            $lessons = new Collection([$first]);
            foreach ($more as $day) {
                $lessons->push($first->replicate()->fill(['date' => $day['date'], 'start_time' => $day['start'], 'ref' => Booking::newRef($day['date'])]));
            }
            foreach ($lessons as $lesson) {
                if ($clash = $lesson->clashFor($coach)) {
                    throw ValidationException::withMessages(['coach' => ($more ? $lesson->date->format('D j M').': ' : '').$clash]);
                }
                if (! $first->swimmer_id) { // kept for the next booking
                    $first->swimmer()->associate(Swimmer::forLesson($first))->fill(['swimmer_name' => null]);
                }
                $lesson->fill(['swimmer_id' => $first->swimmer_id, 'swimmer_name' => null])->save();
            }

            return $lessons->sortBy(fn (Booking $lesson) => $lesson->startsAt())->values();
        });
    }

    /** Stop booking this lesson every week. This one and the ones before it stay. */
    public function stopWeekly(Request $request, Booking $booking): RedirectResponse
    {
        Gate::authorize('update', $booking);
        $weekly = $booking->weeklyBooking;
        if (! $weekly) {
            return back()->with('success', 'This lesson is not booked every week.');
        }
        abort_unless($request->user()->isAdmin() || $weekly->coach_id === $request->user()->coach_id, 403);
        $weekly->stopAfter($booking);
        Notify::weeklyStopped($booking, $request->user());

        return back()->with('success', 'Weekly booking stopped. The last lesson is '.$booking->date->format('D j M Y').'.');
    }

    /**
     * Cancel (by whom and why), or confirm: that gives the lesson its coach, reopens a cancelled one, or undoes
     * done. Only admins choose the coach. Marking a lesson as done is in BookingReportController.
     */
    public function update(Request $request, Booking $booking): RedirectResponse
    {
        Gate::authorize('update', $booking);
        $isAdmin = $request->user()->isAdmin();
        $status = $request->input('status');
        $data = $request->validate([
            'status' => ['required', Rule::in(['confirmed', 'cancelled'])],
            'coach' => ['nullable', 'string', Rule::exists('coaches', 'slug'), Rule::requiredIf($isAdmin && $status === 'confirmed')],
            'cancelled_by' => ['nullable', Rule::in(Booking::CANCELLED_BY), Rule::requiredIf($status === 'cancelled')],
            'cancel_reason' => ['nullable', 'string', 'max:300', Rule::requiredIf($status === 'cancelled')],
        ], [
            'coach.required' => 'Choose a coach.',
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

        return back()->with('success', 'Booking '.$booking->ref.' '.$status.'.'.$this->coachNeeded($booking, $isAdmin));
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

    /** Another price than the one on the price list, for this lesson and all weekly ones with it that are not finished. The club's income follows. */
    public function updatePrice(Request $request, Booking $booking): RedirectResponse
    {
        $data = $request->validate(['price' => ['required', ...self::PRICE]]);
        $problem = match (true) {
            $booking->status === 'cancelled' => 'This lesson is cancelled.',
            $booking->status === 'unpaid' => 'Check the payment of this lesson first.',
            default => null,
        };
        if ($problem) {
            throw ValidationException::withMessages(['price' => $problem]);
        }
        DB::transaction(function () use ($booking, $data) {
            $booking->weeklyBooking?->changePrice((float) $data['price']);
            $booking->changePrice((float) $data['price']);
        }, attempts: 3);

        return back()->with('success', $booking->weeklyBooking ? 'Price saved for all the weekly lessons.' : 'Price saved.');
    }

    /** Which of the user's swimmers the lesson was for, so it shows on their record. */
    public function updateSwimmer(Request $request, Booking $booking): RedirectResponse
    {
        $data = $request->validate(['swimmer' => ['required', 'integer', Rule::exists('swimmers', 'id')->where('customer_id', $booking->customer_id)]]);
        $booking->update(['swimmer_id' => $data['swimmer']]);

        return back()->with('success', 'Lesson added to the swimmer.');
    }

    public function destroy(Booking $booking): RedirectResponse
    {
        Storage::disk('local')->deleteDirectory($booking->reportFolder());
        Notify::bookingDeleted($booking);
        $booking->delete();

        return back()->with('success', 'Booking deleted.');
    }
}
