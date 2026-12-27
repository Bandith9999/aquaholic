<?php

namespace App\Support;

use App\Models\Booking;
use App\Models\CoachPayment;
use App\Models\Customer;
use App\Models\Enquiry;
use App\Models\User;
use App\Notifications\DashboardNotice;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;

/**
 * Who hears about what in the dashboard: admins about every booking and enquiry, coaches
 * only about their own lessons. The person who made a change is not told about it, nor are disabled accounts.
 */
class Notify
{
    public static function bookingRequested(Booking $booking): void
    {
        $coaches = self::coachUsers($booking->coach_id);
        self::send($coaches, 'new', 'New lesson request', $booking);
        self::send(self::admins()->diff($coaches), 'new', 'New booking request', $booking);
    }

    /** A lesson added by hand in the dashboard. */
    public static function bookingAdded(Booking $booking, User $actor): void
    {
        [$kind, $title] = $booking->status === 'confirmed' ? ['confirmed', 'New lesson booked'] : ['new', 'Lesson to confirm'];
        $people = self::coachUsers($booking->coach_id)->merge(self::admins());
        self::send($people->except($actor->id), $kind, $title, $booking);
    }

    public static function bookingChanged(Booking $booking, User $actor, string $previousStatus, ?int $previousCoachId): void
    {
        $statusChanged = $booking->status !== $previousStatus;
        $coachChanged = $booking->coach_id !== $previousCoachId;
        $coaches = self::coachUsers($booking->coach_id);

        if ($coachChanged) {
            self::send(self::coachUsers($previousCoachId)->except($actor->id), 'cancelled', 'Lesson moved to another coach', $booking);
        }
        if (! $statusChanged && ! $coachChanged) {
            return;
        }

        [$kind, $title] = match (true) {
            $booking->status === 'cancelled' => ['cancelled', 'Lesson cancelled'],
            $booking->status === 'done' => ['done', 'Lesson done'],
            $previousStatus === 'done' => ['new', 'Lesson no longer marked as done'],
            $booking->status === 'confirmed' => ['confirmed', 'Lesson confirmed'],
            default => ['new', 'Lesson to confirm'],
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
        self::send($people, 'new', 'Lesson moved to a new time', $booking, more: '. Was '.$previous->format('D j M \\a\\t H:i').'. Moved by '.$actor->name);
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
            self::send(self::admins(), 'cancelled', 'Choose a new coach: '.$request->coach->name.' is busy', $request, '/dashboard/bookings?status=pending&assign='.$request->id);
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

    /** @param  Collection<int, User>  $users */
    private static function send(Collection $users, string $kind, string $title, Booking $booking, ?string $url = null, string $more = ''): void
    {
        $body = $booking->swimmerName().', '.$booking->date->format('D j M').' at '.substr($booking->start_time, 0, 5).$more;
        if ($booking->status === 'cancelled') {
            $body .= '. By '.$booking->cancelled_by.': '.$booking->cancel_reason;
        } elseif ($booking->status === 'done' && $booking->report_note) {
            $body .= '. '.Str::limit($booking->report_note, 80);
        }
        Notification::send($users, new DashboardNotice($kind, $title, $body, $url ?? '/dashboard/calendar?date='.$booking->date->format('Y-m-d')));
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
