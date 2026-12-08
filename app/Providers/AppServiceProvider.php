<?php

namespace App\Providers;

use App\Models\AppSetting;
use App\Models\ChangeApproval;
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
            $pendingApprovalsCount = 0;

            if (auth()->check()) {
                $role = strtolower(auth()->user()->role ?? '');
                if (in_array($role, ['super_admin', 'admin', 'kasir'], true) && Schema::hasTable('sales_orders')) {
                    $overdueBills = SalesOrder::overdueUnpaidAfterDelivery();
                }
                if ($role === 'super_admin' && Schema::hasTable('change_approvals')) {
                    $pendingApprovalsCount = ChangeApproval::where('status', 'pending')->count();
                }
            }

            $view->with('overdueBills', $overdueBills);
            $view->with('pendingApprovalsCount', $pendingApprovalsCount);
        });
    }
}
