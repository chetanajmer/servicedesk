<?php

namespace App\Providers;

use App\Models\Setting;
use Illuminate\Support\ServiceProvider;
use Throwable;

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
        // SMTP details are managed from Admin → Settings rather than .env.
        try {
            Setting::applyMailConfig();
        } catch (Throwable $e) {
            report($e);
        }
    }
}
