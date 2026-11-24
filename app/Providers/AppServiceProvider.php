<?php

namespace App\Providers;

use App\View\Composers\NavigationComposer;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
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
        Model::preventLazyLoading(! app()->isProduction());
        Carbon::setLocale(config('app.locale', 'id'));

        View::composer('layouts.app', NavigationComposer::class);
    }
}
