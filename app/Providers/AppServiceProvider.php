<?php

namespace App\Providers;

use Illuminate\Pagination\Paginator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\View;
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
        Paginator::useBootstrapFive();
        Carbon::setLocale(config('app.locale'));

        // Jumlah item keranjang & notifikasi untuk navbar.
        View::composer('layouts.app', function ($view) {
            $user = auth()->user();
            $view->with('cartCount', $user?->isPembeli() ? $user->cartItems()->sum('quantity') : 0);
            $view->with('unreadCount', $user ? $user->unreadNotifications()->count() : 0);
        });
    }
}
