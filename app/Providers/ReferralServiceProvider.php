<?php

namespace App\Providers;

use App\Observers\ReferralBookingObserver;
use App\Services\Referral\ReferralService;
use Illuminate\Support\ServiceProvider;
use Modules\TourBooking\App\Models\Booking;

/** «Приведи друга» referral program. */
class ReferralServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(ReferralService::class);
    }

    public function boot(): void
    {
        Booking::observe(ReferralBookingObserver::class);

        // New sanatoriums get the default percent from the program settings (1.1)
        \Modules\TourBooking\App\Models\Service::creating(function ($service) {
            try {
                if (ReferralService::ready() && $service->getAttribute('referral_percent') === null) {
                    $service->setAttribute('referral_percent', app(ReferralService::class)->settings()->default_percent);
                }
            } catch (\Throwable) {
            }
        });
    }
}
