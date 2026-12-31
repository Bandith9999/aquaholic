<?php

namespace App\Models;

use App\Support\CoachPay;
use App\Support\MapPlace;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * A lesson. Booked on the website it is unpaid until the payment is approved (PaymentCheck), and then confirmed at once.
 * Only confirmed bookings block a coach's time.
 */
#[Fillable(['ref', 'weekly_booking_id', 'lesson_type_id', 'coach_id', 'customer_id', 'swimmer_id', 'date', 'start_time', 'length', 'location', 'status',
    'cancelled_by', 'cancel_reason', 'handled_by_id', 'handled_at',
    'customer_name', 'contact', 'swimmer_name', 'swimmer_age', 'notes', 'report_note', 'report_photos', 'report_approved_at'])]
#[Hidden(['coach_pay', 'price', 'transport_fee'])] // confidential: only shown through CoachPayController, FinanceController and TransportFeeController
class Booking extends Model
{
    public const STATUSES = ['unpaid', 'pending', 'confirmed', 'done', 'cancelled'];

    /** Lesson dates and times are saved in the club's local time. */
    public const TIMEZONE = 'Asia/Phnom_Penh';

    public const CANCELLED_BY = ['swimmer', 'coach', 'club'];

    /** Dollars for the coach's way to a lesson; 0 is no fee. */
    public const TRANSPORT_FEES = [1, 2, 0];

    /**
     * Set by findConflicts() on a request that is at the same time as another lesson of its coach.
     * free: who could take it.
     *
     * @var array{with: list<string>, free: list<string>}|null
     */
    public ?array $conflict = null;

    /** Set by prepareForDashboard() on a coming lesson: how many lessons the swimmer has done, with any coach. */
    public int $lessonsBefore = 0;

    /** The coach's pay follows the lesson: added when it is done, taken off when it is reopened. */
    protected static function booted(): void
    {
        // the price is fixed when a parent books on the website or an admin changes it, or else when the lesson is done, so new prices never change past earnings
        static::saving(function (self $booking) {
            if ($booking->status === 'done' && $booking->isDirty('status') && $booking->price === null) {
                $booking->price = $booking->lessonType?->totalFor((int) $booking->length);
            }
        });
        static::saving(function (self $booking) {
            if ($booking->isDirty('location')) {
                $booking->place_name = MapPlace::name($booking->location);
            }
        });
        static::saved(function (self $booking) {
            if ($booking->wasRecentlyCreated || $booking->wasChanged('status')) {
                CoachPay::settle($booking);
            }
        });
        static::deleted(fn (self $booking) => CoachPay::settle($booking));
    }

    protected function casts(): array
    {
        return ['coach_pay' => 'decimal:2', 'price' => 'decimal:2', 'transport_fee' => 'integer', 'date' => 'date:Y-m-d', 'handled_at' => 'datetime', 'report_photos' => 'array', 'report_approved_at' => 'datetime'];
    }

    public function coach(): BelongsTo
    {
        return $this->belongsTo(Coach::class);
    }

    public function lessonType(): BelongsTo
    {
        return $this->belongsTo(LessonType::class)->withTrashed(); // deleted types keep their bookings
    }

    /** The signed-in swimmer who sent the request, if any. */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function swimmer(): BelongsTo
    {
        return $this->belongsTo(Swimmer::class);
    }

    /** Set while this lesson is one of the same lesson every week. */
    public function weeklyBooking(): BelongsTo
    {
        return $this->belongsTo(WeeklyBooking::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    /** The last payment sent for this lesson. */
    public function payment(): HasOne
    {
        return $this->hasOne(Payment::class)->latestOfMany();
    }

    /**
     * What the parent needs to pay an unpaid lesson, or null when there is nothing to pay.
     *
     * @return array{ref: string, amount: float, link: string|null, qr: string|null, name: string, account: string, isTaken: bool, status: string|null, reason: string|null}|null
     */
    public function toPay(): ?array
    {
        if ($this->status !== 'unpaid') {
            return null;
        }
        $settings = PaymentSetting::current();
        $amount = (float) $this->price;

        return ['ref' => $this->ref, 'amount' => $amount, ...$settings->for($amount),
            'name' => $settings->name, 'account' => $settings->account, 'isTaken' => $this->isTimeTaken($this->coach),
            'status' => $this->payment?->status, 'reason' => $this->payment?->status === 'rejected' ? $this->payment->reason : null];
    }

    /**
     * An admin's own price for this lesson. Swimmers who share a group lesson are one session with one price (Finance), so they
     * all get it, except those who are booked for nothing because another one carries the price.
     */
    public function changePrice(float $price): void
    {
        $this->forceFill(['price' => $price])->save();

        if ($this->coach_id !== null) {
            self::where('coach_id', $this->coach_id)->whereDate('date', $this->date)->where('start_time', $this->start_time)->where('length', $this->length)
                ->where('lesson_type_id', $this->lesson_type_id)->whereIn('status', ['confirmed', 'done'])->whereKeyNot($this->id)
                ->where(fn (Builder $q) => $q->whereNull('price')->orWhere('price', '>', 0))->update(['price' => $price]);
        }
    }

    /** Whether this coach can no longer give the lesson. */
    public function isTimeTaken(?Coach $coach): bool
    {
        return ! $coach?->is_active || $this->clashFor($coach) !== null;
    }

    /**
     * The last different locations of these lessons, to choose again.
     *
     * @param  Builder<self>|HasMany<self, Customer>  $lessons
     * @return list<array{location: string, name: string|null}>
     */
    public static function previousPlaces(Builder|HasMany $lessons): array
    {
        return $lessons->whereNotNull('location')->latest('id')->limit(100)->get(['location', 'place_name'])
            ->unique('location')->take(3)->map(fn (self $lesson) => ['location' => $lesson->location, 'name' => $lesson->place_name])->values()->all();
    }

    /** Who swims: the chosen swimmer, or the name typed on the form. */
    public function swimmerName(): string
    {
        return $this->swimmer?->name ?? $this->swimmer_name ?? $this->customer_name;
    }

    /** Puts a lesson that has no account yet on this one, so the parent sees it. The swimmer is found by name, in either name order. */
    public function assignToAccount(Customer $customer): self
    {
        $name = $this->swimmerName();
        $swimmer = $this->swimmer && $this->swimmer->customer_id === null ? $this->swimmer->joinAccount($customer)
            : $customer->swimmers()->get()->first(fn (Swimmer $swimmer) => Swimmer::isSameName($swimmer->name, $name));

        return $this->fill(['customer_id' => $customer->id, 'customer_name' => $customer->name,
            'swimmer_id' => $swimmer?->id, 'swimmer_name' => $swimmer ? null : $name]);
    }

    /** The parent, when the lesson is for someone else. */
    public function bookedBy(): ?string
    {
        $isForThemselves = $this->swimmer ? $this->swimmer->is_owner || $this->swimmer->customer_id === null : $this->swimmerName() === $this->customer_name;

        return $isForThemselves ? null : $this->customer_name;
    }

    /** The account that last confirmed, cancelled, reopened or finished this booking. */
    public function handledBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'handled_by_id');
    }

    /** A new unused reference, like the ones made on the website: AQ-261231-XZU. */
    public static function newRef(string $date): string
    {
        do {
            $ref = 'AQ-'.date('ymd', strtotime($date)).'-'.Str::upper(Str::random(3));
        } while (self::where('ref', $ref)->exists());

        return $ref;
    }

    public function startMinute(): int
    {
        return self::minuteOfDay($this->start_time);
    }

    public function startsAt(): Carbon
    {
        return Carbon::parse($this->date->format('Y-m-d').' '.$this->start_time, self::TIMEZONE);
    }

    public function endsAt(): Carbon
    {
        return $this->startsAt()->addMinutes($this->length);
    }

    /**
     * Coming lessons that no coach could take yet.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function needsCoach(Builder $query): void
    {
        $query->where('status', 'pending')->whereDate('date', '>=', now(self::TIMEZONE)->toDateString());
    }

    /**
     * Finished lessons of a coach. Their transportation fee is in the coach's balance.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function withTransport(Builder $query): void
    {
        $query->where('status', 'done')->whereNotNull('coach_id');
    }

    /**
     * What staff see. A lesson a parent has not paid yet is nothing for them: it shows once there is a receipt to check.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function forStaff(Builder $query): void
    {
        $query->where(fn (Builder $q) => $q->where('status', '!=', 'unpaid')->orWhere(fn (Builder $q) => $q->paymentWaiting()));
    }

    /** Receipts an admin has to check. */
    #[Scope]
    protected function paymentWaiting(Builder $query): void
    {
        $query->where('status', 'unpaid')->whereHas('payments', fn (Builder $payments) => $payments->where('status', 'review'));
    }

    /** Coach notes an admin has to approve before the user sees them. Lessons without a parent account have nobody to send to. */
    #[Scope]
    protected function noteWaiting(Builder $query): void
    {
        $query->where('status', 'done')->whereNotNull('customer_id')->whereNotNull('report_note')->whereNull('report_approved_at');
    }

    /** 'waiting' for an admin, 'approved' so the user sees it, or null when there is no note for a user. */
    public function noteStatus(): ?string
    {
        if ($this->status !== 'done' || $this->customer_id === null || $this->report_note === null) {
            return null;
        }

        return $this->report_approved_at ? 'approved' : 'waiting';
    }

    /** Where the report photos are kept on the private disk. */
    public function reportFolder(): string
    {
        return 'booking-reports/'.$this->id;
    }

    /** @return list<string> */
    public function reportPhotoUrls(): array
    {
        return array_map(fn (string $name) => route('dashboard.bookings.report.photo', [$this->id, $name], false), $this->report_photos ?? []);
    }

    /** Whether one coach can't give both lessons. Only swimmers of the same parent can share a group lesson. */
    public function overlaps(Booking $other): bool
    {
        $start = $this->startMinute();
        $sameGroup = $this->customer_id !== null && $other->customer_id === $this->customer_id
            && $other->lesson_type_id === $this->lesson_type_id && $this->lessonType->ratio !== '1:1'
            && $other->startMinute() === $start && $other->length === $this->length;

        return ! $sameGroup && $this->date->isSameDay($other->date)
            && $other->startMinute() < $start + $this->length && $start < $other->startMinute() + $other->length;
    }

    /**
     * Requests to the same coach that this confirmed lesson leaves without one.
     *
     * @return Collection<int, self>
     */
    public function displacedRequests(): Collection
    {
        if ($this->status !== 'confirmed' || $this->coach_id === null || $this->endsAt()->isPast()) {
            return new Collection;
        }

        return self::with(['swimmer', 'coach'])->where('coach_id', $this->coach_id)->where('status', 'pending')
            ->whereDate('date', $this->date)->whereKeyNot($this->id)->get()->filter(fn (Booking $other) => $this->overlaps($other))->values();
    }

    /**
     * What toDashboardArray() can't look up for each lesson on its own.
     *
     * @param  Collection<int, self>  $bookings
     */
    public static function prepareForDashboard(Collection $bookings): void
    {
        self::findConflicts($bookings);
        $bookings->loadMissing(['payment.reviewedBy', 'weeklyBooking']);

        $coming = $bookings->filter(fn (Booking $b) => $b->swimmer_id !== null && in_array($b->status, ['pending', 'confirmed'], true));
        $done = $coming->isEmpty() ? [] : self::whereIn('swimmer_id', $coming->pluck('swimmer_id')->unique())->where('status', 'done')
            ->groupBy('swimmer_id')->selectRaw('swimmer_id, count(*) as total')->pluck('total', 'swimmer_id');
        foreach ($coming as $booking) {
            $booking->lessonsBefore = (int) ($done[$booking->swimmer_id] ?? 0);
        }
    }

    /**
     * Marks the coming lessons in the list that need a new coach, because theirs has another lesson then.
     *
     * @param  Collection<int, self>  $bookings
     */
    public static function findConflicts(Collection $bookings): void
    {
        $requests = $bookings->filter(fn (Booking $b) => $b->status === 'pending' && $b->coach_id !== null && ! $b->endsAt()->isPast());
        if ($requests->isEmpty()) {
            return;
        }
        $lessons = self::with('swimmer')->whereIn('coach_id', $requests->pluck('coach_id')->unique())->whereIn('status', ['confirmed', 'done'])
            ->whereDate('date', '>=', $requests->min('date'))->whereDate('date', '<=', $requests->max('date'))->orderBy('start_time')->get();

        foreach ($requests as $request) {
            $others = $lessons->filter(fn (Booking $b) => $b->coach_id === $request->coach_id && $b->id !== $request->id && $request->overlaps($b));
            if ($others->isEmpty()) {
                continue;
            }
            $request->conflict = [
                'with' => $others->map(fn (Booking $b) => $b->swimmerName().', '.substr($b->start_time, 0, 5).' – '.$b->endsAt()->format('H:i'))->values()->all(),
                'free' => Coach::where('is_active', true)->whereKeyNot($request->coach_id)->get()
                    ->filter(fn (Coach $coach) => $request->clashFor($coach) === null)->pluck('slug')->values()->all(),
            ];
        }
    }

    /**
     * Why this coach can't take the lesson, or null when the time is free. Swimmers of
     * one parent may share a group lesson: same lesson type, start and length.
     */
    public function clashFor(Coach $coach): ?string
    {
        $start = $this->startMinute();
        $end = $start + $this->length;

        $clash = self::with('swimmer')->where('coach_id', $coach->id)->whereIn('status', ['confirmed', 'done'])
            ->whereDate('date', $this->date)->whereKeyNot($this->id)->get()->first(fn (Booking $other) => $this->overlaps($other));
        if ($clash) {
            return $coach->name.' already has a lesson at '.substr($clash->start_time, 0, 5).' ('.$clash->swimmerName().').';
        }

        $isAway = $coach->timeOffs()->whereDate('date', $this->date)->get()->contains(fn (CoachTimeOff $off) => $off->start_time === null
            || (self::minuteOfDay($off->start_time) < $end && $start < self::minuteOfDay($off->end_time)));

        return $isAway ? $coach->name.' has time off then.' : null;
    }

    /**
     * The shape the dashboard uses. Who cancelled or handled it is for admins only.
     *
     * @return array<string, mixed>
     */
    public function toDashboardArray(bool $forAdmin): array
    {
        return [
            'id' => $this->id, 'ref' => $this->ref, 'status' => $this->status,
            'date' => $this->date->format('Y-m-d'), 'start' => substr($this->start_time, 0, 5), 'length' => $this->length,
            'endsAt' => $this->endsAt()->toIso8601String(),
            // a coach who only takes over one lesson can't stop the others
            'isWeekly' => $this->weeklyBooking !== null && ($forAdmin || $this->weeklyBooking->coach_id === $this->coach_id),
            'location' => $this->location, 'placeName' => $this->place_name, 'conflict' => $this->conflict,
            'lesson' => $this->lessonType ? $this->lessonType->name.' '.$this->lessonType->ratio : '',
            'coach' => $this->coach?->slug, 'coachName' => $this->coach?->name,
            // who swam, or everyone on the account while nobody is chosen
            'swimmerId' => $this->swimmer_id, 'customerId' => $this->customer_id,
            'swimmers' => collect($this->swimmer ? [$this->swimmer] : $this->customer?->swimmers)
                ->map(fn (Swimmer $s) => ['id' => $s->id, 'name' => $s->name, 'level' => $s->level()])->values()->all(),
            'customer' => $this->swimmerName(), 'bookedBy' => $this->bookedBy(), 'contact' => $this->contact, 'age' => $this->swimmer_age, 'notes' => $this->notes,
            // typed by the parent, and not added to their account yet
            'newSwimmer' => $this->customer_id && ! $this->swimmer_id ? $this->swimmer_name : null,
            'reportNote' => $this->report_note, 'noteStatus' => $this->noteStatus(),
            'reportPhotos' => $this->reportPhotoUrls(), 'lessonsBefore' => $this->lessonsBefore,
            ...($forAdmin ? [
                'price' => $this->price === null ? null : (float) $this->price, 'payment' => $this->payment?->toDashboardArray(),
                'total' => $this->price === null ? $this->lessonType?->totalFor((int) $this->length) : (float) $this->price, // for a receipt by hand
                'cancelledBy' => $this->cancelled_by, 'cancelReason' => $this->cancel_reason,
                'handledBy' => $this->handledBy?->name, 'handledAt' => $this->handled_at?->toIso8601String(),
            ] : []),
        ];
    }

    private static function minuteOfDay(string $time): int
    {
        [$hours, $minutes] = explode(':', $time);

        return (int) $hours * 60 + (int) $minutes;
    }
}
