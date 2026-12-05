<?php

namespace App\Providers;

use App\Models\ShopListing;
use App\Models\User;
use App\Policies\ListingPolicy;
use Illuminate\Auth\Notifications\ResetPassword;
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
        Gate::policy(ShopListing::class, ListingPolicy::class);

        ResetPassword::createUrlUsing(function (User $user, string $token) {
            return rtrim(config('app.url'), '/').'/reset-password?token='.$token.'&email='.urlencode($user->email);
        });
    }
}
