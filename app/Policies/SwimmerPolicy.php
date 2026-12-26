<?php

namespace App\Policies;

use App\Models\Customer;
use App\Models\Swimmer;
use App\Models\User;

/**
 * Coach: swimmers of the users they have lessons with. Only admins delete.
 * (Admins pass every check through Gate::before in AppServiceProvider.)
 */
class SwimmerPolicy
{
    public function create(User $user, Customer $customer): bool
    {
        return $user->coach_id !== null && $customer->bookings()->where('coach_id', $user->coach_id)->exists();
    }

    public function update(User $user, Swimmer $swimmer): bool
    {
        return $this->create($user, $swimmer->customer);
    }

    public function delete(User $user, Swimmer $swimmer): bool
    {
        return false;
    }
}
