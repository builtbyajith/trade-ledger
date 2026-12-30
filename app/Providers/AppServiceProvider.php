<?php

namespace App\Providers;

use App\Models\ShopSetting;
use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        if ($this->app->environment('production')) {
            URL::forceScheme('https');
        }

        Gate::define('is-owner', fn (User $user): bool => $user->role === 'owner');
        Gate::define('view-cost-and-profit', fn (User $user): bool => $user->role === 'owner');
        Gate::define('manage-purchases', fn (User $user): bool => $user->role === 'owner');
        Gate::define('manage-credit-notes', fn (User $user): bool => $user->role === 'owner');
        Gate::define('manage-reports', fn (User $user): bool => $user->role === 'owner');
        Gate::define('manage-settings', fn (User $user): bool => $user->role === 'owner');

        View::composer('layouts.app', function ($view) {
            if (Schema::hasTable('shop_settings')) {
                $view->with('shopSetting', ShopSetting::first());
            }
        });
    }
}