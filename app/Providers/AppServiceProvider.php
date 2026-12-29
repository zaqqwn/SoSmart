<?php

namespace App\Providers;

use App\Enums\UrgentRequestStatus;
use App\Models\UrgentRequest;
use App\Models\Order;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // One per request, so every alert a page triggers is sent once,
        // after the response (TelegramAlerts).
        $this->app->singleton(\App\Services\TelegramAlerts::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // These partials also appear on the signed-in homepage. Calculate each
        // count once per request so every page shows the same current numbers.
        View::composer(['partials.app-nav', 'partials.selling-nav', 'partials.urgent-request-nav'], function ($view) {
            $request = request();

            if (! $request->attributes->has('sellingActionCount')) {
                $user = $request->user();
                $count = $user?->isStudent()
                    ? Order::where('sellerID', $user->userID)->needsSellerAction()->count()
                    : 0;
                $request->attributes->set('sellingActionCount', $count);
            }

            if (! $request->attributes->has('buyerOpenOrderCount')) {
                $user = $request->user();
                $count = $user?->isStudent()
                    ? Order::where('buyerID', $user->userID)->open()->count()
                    : 0;
                $request->attributes->set('buyerOpenOrderCount', $count);
            }

            if (! $request->attributes->has('urgentRequestOpportunityCount')) {
                $user = $request->user();
                $seller = $user?->isStudent() ? $user->student?->seller : null;

                // The same rule as the Available work feed, so they always agree.
                $count = $seller
                    ? UrgentRequest::matchingSeller($seller)->withStatus(UrgentRequestStatus::Active)->count()
                    : 0;

                $request->attributes->set('urgentRequestOpportunityCount', $count);
            }

            $view->with('sellingActionCount', $request->attributes->get('sellingActionCount'));
            $view->with('buyerOpenOrderCount', $request->attributes->get('buyerOpenOrderCount'));

            // Buy / Sell / Both (19 December 2026): a tab shows once the
            // student has that role at all, so a role turned off still leads
            // to its past orders. A student who never sold sees no Selling tab;
            // they start selling from their profile.
            $student = $request->user()?->student;
            $view->with('navBuying', $student?->buyer !== null);
            $view->with('navSelling', $student?->seller !== null);
            $view->with('urgentRequestOpportunityCount', $request->attributes->get('urgentRequestOpportunityCount'));
        });
    }
}
