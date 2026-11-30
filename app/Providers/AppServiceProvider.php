<?php

namespace App\Providers;

use App\Models\TrackingAlert;
use App\Models\User;
use App\Services\CompareList;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(CompareList::class);
    }

    public function boot(): void
    {
        Carbon::setLocale(config('app.locale'));

        RateLimiter::for('gps', fn (Request $request) => Limit::perMinute(120)
            ->by($request->header('X-Device-Token') ?: $request->ip()));

        View::composer('components.site-layout', function ($view) {
            $view->with('compareVehicles', app(CompareList::class)->vehicles());
        });

        View::composer(['components.vehicle-card', 'vehicles.show'], function ($view) {
            $view->with('compareIds', app(CompareList::class)->ids());
        });

        View::composer('components.admin-layout', function ($view) {
            $view->with('pendingKycCount', User::where('kyc_status', 'pending')->count());
            $view->with('pendingPartnerCount', \App\Models\Partner::where('status', 'pending')->count());
            $view->with('disputedClaimCount', \App\Models\DamageClaim::where('status', \App\Enums\DamageClaimStatus::Dibantah)->count());
        });

        View::composer('components.mitra-layout', function ($view) {
            $partner = Auth::guard('partner')->user();
            $view->with('openAlertCount', $partner
                ? TrackingAlert::open()->whereHas('vehicle', fn ($q) => $q->where('partner_id', $partner->id))->count()
                : 0);
        });
    }
}
