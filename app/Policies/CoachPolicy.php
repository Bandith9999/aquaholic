<?php

namespace App\Policies;

use App\Models\Coach;
use App\Models\User;

/**
 * Admin: every coach. Coach: only the profile, schedule and pay linked to their account.
 * (Admins pass every check through Gate::before in AppServiceProvider.)
 */
class CoachPolicy
{
    public function viewAny(User $user): bool
    {
        return false;
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user, Coach $coach): bool
    {
        return $user->managesCoach($coach);
    }

    public function manageSchedule(User $user, Coach $coach): bool
    {
        return $user->managesCoach($coach);
    }

    /** Their balance, payments and receipts. */
    public function viewPay(User $user, Coach $coach): bool
    {
        return $user->managesCoach($coach);
    }

    public function delete(User $user, Coach $coach): bool
    {
        return false;
    }
}
