<?php

namespace App\Providers;

use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Admins are allowed everything.
        Gate::before(fn (User $user) => $user->isAdmin() ? true : null);

        // Pages only admins may open (users, bookings, enquiries, news, prices).
        Gate::define('admin', fn (User $user) => $user->isAdmin());
    }
}
