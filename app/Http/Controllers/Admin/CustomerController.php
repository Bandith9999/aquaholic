<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Coach;
use App\Models\Customer;
use App\Models\LessonType;
use App\Models\Swimmer;
use App\Support\CambodianPhone;
use App\Support\SocialSignIn;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Parent accounts: a list to search, and a page for each with its swimmers. Parents make them by signing up with Google
 * or Telegram, or an admin adds one by phone number, which the parent gets when they sign up with that number.
 * Only admins open these pages.
 */
class CustomerController extends Controller
{
    public function index(Request $request): Response
    {
        $search = trim($request->string('search')->limit(100, '')->toString());
        $show = in_array($request->query('show'), ['with', 'without', 'disabled'], true) ? $request->query('show') : 'all';
        $level = in_array($request->query('level'), Swimmer::LEVELS, true) ? $request->query('level') : '';

        $found = Customer::query()->when($search !== '', fn (Builder $q) => $q->search($search));
        $all = (clone $found)->count();
        $with = (clone $found)->has('swimmers')->count();
        $disabled = (clone $found)->whereNotNull('disabled_at')->count();

        return Inertia::render('dashboard/customers', [
            'customers' => $found->withCount(['bookings' => fn ($bookings) => $bookings->forStaff()])
                ->with(['swimmers' => fn ($q) => $q->orderByDesc('is_owner')->orderBy('name')])
                ->when($show === 'with', fn (Builder $q) => $q->has('swimmers'))
                ->when($show === 'without', fn (Builder $q) => $q->doesntHave('swimmers'))
                ->when($show === 'disabled', fn (Builder $q) => $q->whereNotNull('disabled_at'))
                ->when($level !== '', fn (Builder $q) => $q->whereHas('swimmers', fn (Builder $s) => $s->where('current_level', $level)))
                ->latest()->latest('id')->paginate(25)->withQueryString()
                ->through(fn (Customer $c) => [...$this->details($c), 'swimmers' => $c->swimmers->pluck('name')]),
            'filters' => ['search' => $search, 'show' => $show, 'level' => $level],
            'counts' => ['all' => $all, 'with' => $with, 'without' => $all - $with, 'disabled' => $disabled],
            'levels' => Swimmer::LEVELS,
            'providers' => collect(SocialSignIn::PROVIDERS)->keys()->map(fn (string $provider) => [
                'id' => $provider, 'isReady' => SocialSignIn::isReady($provider), 'callback' => route('customer.callback', $provider),
            ]),
        ]);
    }

    public function show(Customer $customer): Response
    {
        return Inertia::render('dashboard/customer', [
            'customer' => [
                ...$this->details($customer->loadCount(['bookings' => fn ($bookings) => $bookings->forStaff()])),
                'swimmers' => $customer->swimmers()->orderByDesc('is_owner')->orderBy('name')->get()->map->toFormArray(),
            ],
            'sessions' => $this->sessions($customer),
            'hasFreeSwimmers' => Swimmer::whereNull('customer_id')->exists(), // booked by hand, without an account
            'levels' => Swimmer::LEVELS,
            'coaches' => Coach::orderBy('name')->get(['slug', 'name']),
            ...LessonType::bookingChoices(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $customer = Customer::create($this->nameAndPhone($request, new Customer));
        $customer->connectBookings();

        return redirect()->route('dashboard.customers.show', $customer)->with('success', 'Account created. Add the swimmers next.');
    }

    /** Only until the parent signs up: then the name and phone number are theirs to change. */
    public function update(Request $request, Customer $customer): RedirectResponse
    {
        abort_unless($customer->isUnclaimed(), 403);
        $customer->update($this->nameAndPhone($request, $customer));
        $customer->connectBookings();

        return back()->with('success', 'Account saved.');
    }

    /** @return array{name: string, phone: string, contact: string} */
    private function nameAndPhone(Request $request, Customer $customer): array
    {
        $data = $request->validate(['name' => ['required', 'string', 'max:120'], 'phone' => $customer->phoneRules()]);
        $phone = CambodianPhone::normalize($data['phone']);

        return ['name' => $data['name'], 'phone' => $phone, 'contact' => $phone];
    }

    /** Disabled: they can't sign in or book. Their swimmers and lessons stay, and it can be enabled again. */
    public function updateStatus(Request $request, Customer $customer): RedirectResponse
    {
        $isDisabled = $request->validate(['disabled' => ['required', 'boolean']])['disabled'];
        $customer->update(['disabled_at' => $isDisabled ? ($customer->disabled_at ?? now()) : null]);

        return back()->with('success', $customer->name.($isDisabled ? ' is disabled and can no longer sign in.' : ' can sign in again.'));
    }

    /**
     * The account's lessons, newest first.
     *
     * @return list<array<string, mixed>>
     */
    private function sessions(Customer $customer): array
    {
        $bookings = $customer->bookings()->with(['lessonType', 'coach', 'handledBy', 'swimmer', 'customer.swimmers'])->whereNotIn('status', ['cancelled', 'unpaid'])
            ->latest('date')->latest('start_time')->get();
        Booking::prepareForDashboard($bookings);

        return $bookings->map(fn (Booking $booking) => $booking->toDashboardArray(forAdmin: true))->all();
    }

    /** @return array<string, mixed> */
    private function details(Customer $customer): array
    {
        return [
            ...$customer->only(['id', 'name', 'photo', 'contact', 'phone', 'email', 'provider']),
            'isUnclaimed' => $customer->isUnclaimed(),
            'hasTelegramBot' => $customer->telegram_chat_id !== null,
            'isDisabled' => $customer->disabled_at !== null,
            'bookings' => $customer->bookings_count,
            'joined' => $customer->created_at->format('Y-m-d'),
        ];
    }
}
