<?php

namespace App\Providers;

use App\Listeners\SendOrderNotification;
use App\Models\Order;
use App\Models\ShopListing;
use App\Models\User;
use App\Policies\ListingPolicy;
use App\Policies\OrderPolicy;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Support\Facades\Event;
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
        Gate::policy(Order::class, OrderPolicy::class);
        Event::subscribe(SendOrderNotification::class);

        ResetPassword::createUrlUsing(function (User $user, string $token) {
            return rtrim(config('app.url'), '/').'/reset-password?token='.$token.'&email='.urlencode($user->email);
        });
    }
}
