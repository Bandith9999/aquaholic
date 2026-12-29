<?php

namespace App\Providers;

use App\Models\User;
use App\Support\RateLimits;
use Illuminate\Auth\EloquentUserProvider;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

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
        // a disabled account (staff or user) is signed out everywhere at once and can't come back until it is enabled
        Auth::provider('enabled-accounts', fn (Application $app, array $config) => (new EloquentUserProvider($app['hash'], $config['model']))
            ->withQuery(fn (Builder $query) => $query->whereNull('disabled_at')));

        RateLimits::register();
        Password::defaults(fn () => Password::min(8)->letters()->numbers());

        // Admins are allowed everything.
        Gate::before(fn (User $user) => $user->isAdmin() ? true : null);

        // Pages only admins may open (users, bookings, enquiries, news, prices).
        Gate::define('admin', fn (User $user) => $user->isAdmin());
    }
}
