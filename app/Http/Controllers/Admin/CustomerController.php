<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Coach;
use App\Models\Customer;
use App\Models\LessonType;
use App\Models\Swimmer;
use App\Models\User;
use App\Support\SocialSignIn;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

/**
 * User accounts (made by signing up with Google or Telegram): a list to search, and a page for each with its swimmers.
 * Admins see everyone and disable accounts; a coach sees the users they have lessons with.
 */
class CustomerController extends Controller
{
    public function index(Request $request): Response
    {
        $user = $request->user();
        $search = trim($request->string('search')->limit(100, '')->toString());
        $show = in_array($request->query('show'), ['with', 'without', ...($user->isAdmin() ? ['disabled'] : [])], true) ? $request->query('show') : 'all';
        $level = in_array($request->query('level'), Swimmer::LEVELS, true) ? $request->query('level') : '';

        $found = Customer::query()
            ->when(! $user->isAdmin(), fn (Builder $q) => $q->whereHas('bookings', fn (Builder $b) => $b->where('coach_id', $user->coach_id ?? 0)))
            ->when($search !== '', fn (Builder $q) => $q->search($search, withEmail: $user->isAdmin()));
        $all = (clone $found)->count();
        $with = (clone $found)->has('swimmers')->count();
        $disabled = $user->isAdmin() ? (clone $found)->whereNotNull('disabled_at')->count() : 0;

        return Inertia::render('dashboard/customers', [
            'customers' => $found->withCount('bookings')
                ->with(['swimmers' => fn ($q) => $q->orderByDesc('is_owner')->orderBy('name')])
                ->when($show === 'with', fn (Builder $q) => $q->has('swimmers'))
                ->when($show === 'without', fn (Builder $q) => $q->doesntHave('swimmers'))
                ->when($show === 'disabled', fn (Builder $q) => $q->whereNotNull('disabled_at'))
                ->when($level !== '', fn (Builder $q) => $q->whereHas('swimmers', fn (Builder $s) => $s->where('current_level', $level)))
                ->latest()->latest('id')->paginate(25)->withQueryString()
                ->through(fn (Customer $c) => [...$this->details($c, $user), 'swimmers' => $c->swimmers->pluck('name')]),
            'filters' => ['search' => $search, 'show' => $show, 'level' => $level],
            'counts' => ['all' => $all, 'with' => $with, 'without' => $all - $with, 'disabled' => $disabled],
            'levels' => Swimmer::LEVELS,
            'providers' => $user->isAdmin() ? collect(SocialSignIn::PROVIDERS)->keys()->map(fn (string $provider) => [
                'id' => $provider, 'isReady' => SocialSignIn::isReady($provider), 'callback' => route('customer.callback', $provider),
            ]) : [],
        ]);
    }

    public function show(Request $request, Customer $customer): Response
    {
        Gate::authorize('create', [Swimmer::class, $customer]);

        return Inertia::render('dashboard/customer', [
            'customer' => [
                ...$this->details($customer->loadCount('bookings'), $request->user()),
                'swimmers' => $customer->swimmers()->orderByDesc('is_owner')->orderBy('name')->get()->map->toFormArray(),
            ],
            'sessions' => $this->sessions($customer, $request->user()),
            'levels' => Swimmer::LEVELS,
            'coaches' => $request->user()->isAdmin() ? Coach::orderBy('name')->get(['slug', 'name']) : [],
            ...LessonType::bookingChoices(),
        ]);
    }

    /** Disabled: they can't sign in or book. Their swimmers and lessons stay, and it can be enabled again. */
    public function updateStatus(Request $request, Customer $customer): RedirectResponse
    {
        $isDisabled = $request->validate(['disabled' => ['required', 'boolean']])['disabled'];
        $customer->update(['disabled_at' => $isDisabled ? ($customer->disabled_at ?? now()) : null]);

        return back()->with('success', $customer->name.($isDisabled ? ' is disabled and can no longer sign in.' : ' can sign in again.'));
    }

    /**
     * The account's lessons, newest first. A coach works on their own lessons, and reads the date and
     * note of the ones other coaches have finished, so they know how the swimmer is doing.
     *
     * @return list<array<string, mixed>>
     */
    private function sessions(Customer $customer, User $user): array
    {
        $bookings = $customer->bookings()->with(['lessonType', 'coach', 'handledBy', 'swimmer', 'customer.swimmers'])->where('status', '!=', 'cancelled')
            ->latest('date')->latest('start_time')->get();
        Booking::findConflicts($bookings);

        return $bookings->map(function (Booking $booking) use ($user) {
            $canReport = $user->can('report', $booking);
            if (! $canReport && $booking->status !== 'done') {
                return null;
            }
            $session = $booking->toDashboardArray($user->isAdmin());

            return [
                ...($canReport ? $session : [...Arr::only($session, ['id', 'status', 'date', 'start', 'length', 'endsAt', 'lesson', 'coachName', 'reportNote', 'noteStatus']), 'reportPhotos' => []]),
                'swimmer' => $booking->swimmer_id,
                'canReport' => $canReport,
            ];
        })->filter()->values()->all();
    }

    /**
     * Coaches do not get the email or sign-up details.
     *
     * @return array<string, mixed>
     */
    private function details(Customer $customer, User $user): array
    {
        return [
            ...$customer->only(['id', 'name', 'photo', 'contact']),
            'isDisabled' => $customer->disabled_at !== null,
            ...($user->isAdmin() ? [
                ...$customer->only(['email', 'provider']),
                'bookings' => $customer->bookings_count,
                'joined' => $customer->created_at->format('Y-m-d'),
            ] : []),
        ];
    }
}
