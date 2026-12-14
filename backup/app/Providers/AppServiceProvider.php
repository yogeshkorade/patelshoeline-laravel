<?php

namespace App\Providers;

use App\Models\AppNotification;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Paginator::useBootstrapFive();
        Route::bind('notification', fn ($value) => AppNotification::findOrFail($value));
    }
}
