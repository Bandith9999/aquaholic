<?php

namespace App\Support;

use App\Models\Booking;
use App\Models\CoachPayment;
use App\Models\Customer;
use App\Models\Enquiry;
use App\Models\Payment;
use App\Models\User;
use App\Notifications\DashboardNotice;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;

/**
 * Who hears about what in the dashboard: admins about every booking and enquiry, coaches
 * only about their own lessons. The person who made a change is not told about it, nor are disabled accounts.
 * Parents hear about their lessons on Telegram, when they connected it (TelegramBot).
 */
class Notify
{
    /** A parent booked a lesson without a price on the website: it is confirmed already. An older request at that time may now need another coach. */
    public static function bookingMade(Booking $booking): void
    {
        $coaches = self::coachUsers($booking->coach_id);
        self::send($coaches->merge(self::admins()), 'confirmed', 'New lesson booked', $booking);
        self::coachNeeded($booking);
        TelegramBot::tell($booking, 'Lesson confirmed');
    }

    /** The payment is approved, by the AI or an admin. Only admins hear about the money; their notice opens the receipt. */
    public static function bookingPaid(Booking $booking, Payment $payment, ?User $actor): void
    {
        $isConfirmed = $booking->status === 'confirmed';
        $admins = self::admins();
        $more = '. $'.number_format((float) $payment->amount, 2).($payment->transaction_number ? ', transaction '.$payment->transaction_number : '')
            .($actor ? '. Approved by '.$actor->name : '. Receipt checked by the AI');
        $amount = '💵 $'.number_format((float) $payment->amount, 2);
        if ($isConfirmed) {
            self::send(self::coachUsers($booking->coach_id)->diff($admins), 'confirmed', 'New lesson booked', $booking);
            self::send($admins->except($actor?->id), 'confirmed', 'Paid lesson confirmed', $booking, '/dashboard/bookings?booking='.$booking->id, $more, $amount);
            self::coachNeeded($booking);
            TelegramBot::tell($booking, 'Paid and confirmed');
        } else {
            self::send($admins, 'cancelled', 'Paid, but the coach is busy: choose a new coach', $booking, '/dashboard/bookings?assign='.$booking->id, $more, $amount);
            TelegramBot::tell($booking, 'Paid. We are choosing your coach');
        }
    }

    /** The AI could not decide about a receipt. */
    public static function paymentToCheck(Payment $payment): void
    {
        self::send(self::admins(), 'new', 'Payment to check: $'.number_format((float) $payment->amount, 2), $payment->booking, '/dashboard/bookings?booking='.$payment->booking_id, '. '.$payment->reason);
    }

    /**
     * Lessons added by hand in the dashboard. More days, or every week, are still one message.
     *
     * @param  Collection<int, Booking>  $lessons  the first one first
     */
    public static function bookingAdded(Collection $lessons, User $actor, bool $isWeekly = false): void
    {
        $first = $lessons->first();
        $others = $lessons->slice(1)->map(fn (Booking $lesson) => $lesson->date->format('D j M').' at '.substr($lesson->start_time, 0, 5))->join(', ', ' and ');
        $more = array_filter([$others ? 'Also '.$others : null, $isWeekly ? 'Every week' : null]);
        $when = $lessons->slice(1)->map(fn (Booking $lesson) => '📅 '.TelegramBot::when($lesson->startsAt()))->when($isWeekly, fn ($lines) => $lines->push('🔁 Every week'))->values()->all();
        $people = self::coachUsers($first->coach_id)->merge(self::admins())->except($actor->id);
        self::send($people, 'confirmed', $isWeekly ? 'New weekly lesson booked' : ($others ? 'New lessons booked' : 'New lesson booked'), $first, more: implode('', array_map(fn (string $text) => '. '.$text, $more)), when: $when);
        TelegramBot::tell($first, $isWeekly ? 'Weekly lessons confirmed' : ($others ? 'Lessons confirmed' : 'Lesson confirmed'), when: $when);
    }

    /** The same lesson every week was stopped; this is the last one. */
    public static function weeklyStopped(Booking $last, User $actor): void
    {
        self::send(self::coachUsers($last->coach_id)->merge(self::admins())->except($actor->id), 'cancelled', 'Weekly lesson stopped', $last, more: ' is the last one', short: 'Last lesson');
        TelegramBot::tell($last, 'Weekly lessons stopped', 'Last lesson', 'alert');
    }

    /** A week that could not be booked, because the coach is busy or away. The lesson is not saved. */
    public static function weeklyLeftOut(Booking $lesson): void
    {
        self::send(self::coachUsers($lesson->coach_id)->merge(self::admins()), 'cancelled', 'Weekly lesson not booked: the coach is busy', $lesson);
    }

    public static function bookingChanged(Booking $booking, User $actor, string $previousStatus, ?int $previousCoachId): void
    {
        $statusChanged = $booking->status !== $previousStatus;
        $coachChanged = $booking->coach_id !== $previousCoachId;
        $coaches = self::coachUsers($booking->coach_id);
        if ($previousStatus === 'unpaid') { // the coach never heard about it
            $booking->status === 'cancelled' ? TelegramBot::tell($booking, 'Lesson cancelled', kind: 'cancelled') : self::bookingMade($booking);

            return;
        }

        if ($coachChanged) {
            self::send(self::coachUsers($previousCoachId)->except($actor->id), 'cancelled', 'Lesson moved to another coach', $booking);
        }
        if (! $statusChanged && ! $coachChanged) {
            return;
        }

        match (true) {
            $booking->status === 'cancelled' => TelegramBot::tell($booking, 'Lesson cancelled', kind: 'cancelled'),
            $booking->status === 'done' || $previousStatus === 'done' => null, // nothing for the parent to do
            $statusChanged => TelegramBot::tell($booking, 'Lesson confirmed'),
            default => TelegramBot::tell($booking, 'New coach', kind: 'new'),
        };

        [$kind, $title] = match (true) {
            $booking->status === 'cancelled' => ['cancelled', 'Lesson cancelled'],
            $booking->status === 'done' => ['done', 'Lesson finished'],
            $previousStatus === 'done' => ['new', 'Lesson no longer finished'],
            default => ['confirmed', 'Lesson confirmed'],
        };
        self::send($coaches->except($actor->id), $kind, $title, $booking);
        if ($statusChanged) {
            self::send(self::admins()->diff($coaches)->except($actor->id), $kind, $title, $booking);
        }
    }

    /** Another day or time: the lesson's coach and the admins hear it, except the one who moved it. */
    public static function bookingMoved(Booking $booking, User $actor, Carbon $previous): void
    {
        $people = self::coachUsers($booking->coach_id)->merge(self::admins())->except($actor->id);
        self::send($people, 'new', 'Lesson moved', $booking, more: '. Was '.$previous->format('D j M \\a\\t H:i').'. Moved by '.$actor->name, when: ['Was '.TelegramBot::when($previous)]);
        TelegramBot::moved($booking, $previous);
    }

    /** An admin deletes a lesson: for the parent a coming one is cancelled. */
    public static function bookingDeleted(Booking $booking): void
    {
        if (in_array($booking->status, ['pending', 'confirmed'], true)) {
            TelegramBot::tell($booking, 'Lesson cancelled', kind: 'cancelled');
        }
    }

    /**
     * A coach's time is now taken, so their other requests at that time need a new coach. Every admin hears it,
     * also the one who confirmed: it is something to do. The notice opens the request to assign.
     *
     * @return int how many requests need a new coach
     */
    public static function coachNeeded(Booking $confirmed): int
    {
        $requests = $confirmed->displacedRequests();
        foreach ($requests as $request) {
            self::send(self::admins(), 'cancelled', 'Choose a new coach: '.$request->coach->name.' is busy', $request, '/dashboard/bookings?assign='.$request->id);
        }

        return $requests->count();
    }

    /** A coach wrote or changed a note. With a parent account it waits for an admin, and the notice opens that note. */
    public static function coachNote(Booking $booking): void
    {
        if ($booking->noteStatus() === 'waiting') {
            self::send(self::admins(), 'new', 'Coach note to approve', $booking, '/dashboard/bookings?status=notes&note='.$booking->id);
        } else {
            self::send(self::admins(), 'done', 'New coach note', $booking);
        }
    }

    /** Money paid to a coach, or a payment an admin cancelled. */
    public static function coachPaid(CoachPayment $payment, User $actor): void
    {
        [$kind, $title] = $payment->cancelled_at ? ['cancelled', 'Payment cancelled'] : ['done', 'Payment received'];
        $body = '$'.number_format((float) $payment->amount, 2).', '.$payment->paid_on->format('D j M').($payment->reference ? '. '.$payment->reference : '');
        Notification::send(self::coachUsers($payment->coach_id)->except($actor->id), new DashboardNotice($kind, $title, $body, '/dashboard/pay/'.$payment->coach->slug));
    }

    /** A parent signed up with the phone number of an account an admin added. The number is not proven, so admins check it. */
    public static function accountClaimed(Customer $customer): void
    {
        Notification::send(self::admins(), new DashboardNotice('confirmed', 'Parent signed up', $customer->name.' now uses the account for '.$customer->phone, '/dashboard/customers/'.$customer->id));
    }

    public static function enquiryReceived(Enquiry $enquiry): void
    {
        Notification::send(self::admins(), new DashboardNotice('enquiry', 'New question', $enquiry->name.': '.Str::limit($enquiry->message, 80), '/dashboard/enquiries'));
    }

    /**
     * The bell has it all in one line; Telegram gets a short card.
     *
     * @param  Collection<int, User>  $users
     * @param  string  $more  the end of the line under the bell
     * @param  string|null  $short  the last line on Telegram
     * @param  list<string>  $when  lines under the date on Telegram
     */
    private static function send(Collection $users, string $kind, string $title, Booking $booking, ?string $url = null, string $more = '', ?string $short = null, array $when = []): void
    {
        $body = $booking->swimmerName().', '.$booking->date->format('D j M').' at '.substr($booking->start_time, 0, 5).$more;
        if ($booking->status === 'cancelled') {
            $body .= '. By '.$booking->cancelled_by.': '.$booking->cancel_reason;
            $short = Str::limit((string) $booking->cancel_reason, 80);
        } elseif ($booking->status === 'done' && $booking->report_note) {
            $body .= '. '.Str::limit($booking->report_note, 80);
        }
        $url ??= '/dashboard/calendar?date='.$booking->date->format('Y-m-d');
        $icon = $kind === 'cancelled' && $booking->status !== 'cancelled' ? 'alert' : $kind;
        foreach ($users as $user) {
            $isOwn = $user->coach_id !== null && $user->coach_id === $booking->coach_id;
            $user->notify(new DashboardNotice($kind, $title, $body, $url, TelegramBot::text($booking, $title, $short, $icon, $when, ! $isOwn)));
        }
    }

    /** @return Collection<int, User> */
    private static function admins(): Collection
    {
        return User::where('role', 'admin')->whereNull('disabled_at')->get();
    }

    /** @return Collection<int, User> */
    private static function coachUsers(?int $coachId): Collection
    {
        return $coachId ? User::where('coach_id', $coachId)->whereNull('disabled_at')->get() : new Collection;
    }
}
