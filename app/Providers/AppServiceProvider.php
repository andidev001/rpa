<?php

namespace App\Providers;

use App\Models\AppSetting;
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
        View::composer('*', function ($view) {
            static $cached = null;
            if ($cached === null) {
                $cached = AppSetting::getAll();
            }
            $view->with('appSettings', $cached);
        });
    }
}
