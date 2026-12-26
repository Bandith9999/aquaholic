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
        return $this->viewReport($user, $booking) && $booking->status !== 'cancelled';
    }

    public function viewReport(User $user, Booking $booking): bool
    {
        return $user->coach_id !== null && $user->coach_id === $booking->coach_id;
    }
}
