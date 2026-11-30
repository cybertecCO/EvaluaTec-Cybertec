<?php

namespace App\Providers;

use Illuminate\Support\Facades\URL;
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
        // Forzar HTTPS en URLs generadas cuando la app corre detrás de un
        // proxy/SSL terminado en Plesk.
        if ($this->app->environment('production')) {
            URL::forceScheme('https');
        }
    }
}
