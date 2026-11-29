<?php

namespace App\Providers;

use App\Models\SiteSetting;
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
        // Brand, contact and page settings are available in every public view.
        View::composer(['layouts.*', 'pages.*', 'components.*', 'errors.*'], function ($view) {
            $view->with('settings', SiteSetting::current());
        });
    }
}
