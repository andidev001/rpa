<?php

namespace App\Providers;

use App\Models\AppSetting;
use App\Models\SalesOrder;
use Illuminate\Support\Facades\Schema;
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

        View::composer('layouts.app', function ($view) {
            $overdueBills = collect();
            if (auth()->check() && in_array(strtolower(auth()->user()->role ?? ''), ['admin', 'kasir'], true) && Schema::hasTable('sales_orders')) {
                $overdueBills = SalesOrder::overdueUnpaidAfterDelivery();
            }
            $view->with('overdueBills', $overdueBills);
        });
    }
}
