<?php

namespace App\Providers;

use App\Enums\AdjustmentStatus;
use App\Enums\DiscrepancyStatus;
use App\Models\InventoryDiscrepancy;
use App\Models\ReceiptAdjustment;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;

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

        Paginator::defaultView('warehouse.partials.pagination');
        Paginator::defaultSimpleView('warehouse.partials.pagination');

        RateLimiter::for('login', function (Request $request) {
            $identifier = Str::lower((string) $request->input('login', ''));

            return Limit::perMinute(5)->by($identifier.'|'.$request->ip());
        });

        /**
         * Share version app with all layouts
         */
        View::share('appVersion', get_version());

        View::composer('layouts.partials._sidebar', function ($view) {
            $user = Auth::user();
            $pendingControlCount = 0;

            if ($user && has_permission(['adjustments.view', 'discrepancies.view'])) {
                $pendingControlCount = ReceiptAdjustment::query()
                    ->forUserUnit($user)
                    ->where('status', AdjustmentStatus::Pending->value)
                    ->count()
                    + InventoryDiscrepancy::query()
                        ->forUserUnit($user)
                        ->where('status', DiscrepancyStatus::Pending->value)
                        ->count();
            }

            $view->with('pendingControlCount', $pendingControlCount);
        });
    }
}
