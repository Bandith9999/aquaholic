<?php

namespace App\Policies;

use App\Models\Booking;
use App\Models\User;

/**
 * Coach: add lessons for themselves; change only the lessons assigned to them.
 * (Admins pass every check through Gate::before in AppServiceProvider.)
 */
class BookingPolicy
{
    public function create(User $user): bool
    {
        return $user->coach_id !== null;
    }

    public function update(User $user, Booking $booking): bool
    {
        return $this->viewReport($user, $booking) && in_array($booking->status, ['pending', 'confirmed'], true);
    }

    /** Mark as done and write the report. */
    public function report(User $user, Booking $booking): bool
    {
        return $this->viewReport($user, $booking) && ! in_array($booking->status, ['unpaid', 'cancelled'], true);
    }

    /** The swimmer's earlier lessons, while this one is still to come. */
    public function viewHistory(User $user, Booking $booking): bool
    {
        return $this->update($user, $booking);
    }

    /** Report photos: the lesson's coach, and a coach with a coming lesson for the same swimmer. */
    public function viewPhoto(User $user, Booking $booking): bool
    {
        return $this->viewReport($user, $booking) || ($user->coach_id !== null && $booking->swimmer_id !== null
            && Booking::where('swimmer_id', $booking->swimmer_id)->where('coach_id', $user->coach_id)->whereIn('status', ['pending', 'confirmed'])->exists());
    }

    public function viewReport(User $user, Booking $booking): bool
    {
        return $user->coach_id !== null && $user->coach_id === $booking->coach_id;
    }
}
