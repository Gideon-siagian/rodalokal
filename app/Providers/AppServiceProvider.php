<?php

namespace App\Providers;

use App\Models\DemoMail;
use App\Models\TrackingAlert;
use App\Models\User;
use App\Services\CompareList;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Mail\Events\MessageSent;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Event;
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

        Event::listen(MessageSent::class, function (MessageSent $event) {
            if (! config('rodalokal.mail_preview')) {
                return;
            }

            $message = $event->message;
            DemoMail::create([
                'to' => collect($message->getTo())->map(fn ($address) => $address->getAddress())->implode(', '),
                'subject' => (string) $message->getSubject(),
                'html' => (string) ($message->getHtmlBody() ?? nl2br(e((string) $message->getTextBody()))),
            ]);
        });

        View::composer('components.site-layout', function ($view) {
            $view->with('compareVehicles', app(CompareList::class)->vehicles());
            $view->with('unreadCount', Auth::guard('web')->user()?->unreadNotifications()->count() ?? 0);
            $view->with('siteCities', \App\Models\City::orderBy('id')->get());
        });

        View::composer(['components.vehicle-card', 'vehicles.show'], function ($view) {
            $view->with('compareIds', app(CompareList::class)->ids());
        });

        View::composer('components.admin-layout', function ($view) {
            $view->with('unreadCount', Auth::guard('web')->user()?->unreadNotifications()->count() ?? 0);
            $view->with('pendingKycCount', User::where('kyc_status', 'pending')->count());
            $view->with('pendingPartnerCount', \App\Models\Partner::where('status', 'pending')->count());
            $view->with('disputedClaimCount', \App\Models\DamageClaim::where('status', \App\Enums\DamageClaimStatus::Dibantah)->count());
        });

        View::composer('components.mitra-layout', function ($view) {
            $partner = Auth::guard('partner')->user();
            $view->with('unreadCount', $partner ? $partner->unreadNotifications()->count() : 0);
            $view->with('openAlertCount', $partner
                ? TrackingAlert::open()->whereHas('vehicle', fn ($q) => $q->where('partner_id', $partner->id))->count()
                : 0);
            $view->with('incomingCount', $partner
                ? $partner->bookings()->where('status', \App\Enums\BookingStatus::MenungguKonfirmasi)->count()
                : 0);
        });
    }
}
