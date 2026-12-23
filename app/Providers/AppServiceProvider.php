<?php

namespace App\Providers;

use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Gate::define('is-owner', fn (User $user): bool => $user->role === 'owner');
        Gate::define('view-cost-and-profit', fn (User $user): bool => $user->role === 'owner');
        Gate::define('manage-purchases', fn (User $user): bool => $user->role === 'owner');
        Gate::define('manage-credit-notes', fn (User $user): bool => $user->role === 'owner');
        Gate::define('manage-reports', fn (User $user): bool => $user->role === 'owner');
        Gate::define('manage-settings', fn (User $user): bool => $user->role === 'owner');
    }
}