<?php

namespace App\Providers;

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
        //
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
                    ? Order::where('seller_id', $user->id)->needsSellerAction()->count()
                    : 0;
                $request->attributes->set('sellingActionCount', $count);
            }

            if (! $request->attributes->has('buyerOpenOrderCount')) {
                $user = $request->user();
                $count = $user?->isStudent()
                    ? Order::where('buyer_id', $user->id)->open()->count()
                    : 0;
                $request->attributes->set('buyerOpenOrderCount', $count);
            }

            if (! $request->attributes->has('urgentRequestOpportunityCount')) {
                $user = $request->user();
                $seller = $user?->isStudent() ? $user->student?->seller : null;
                $count = 0;

                if ($seller?->is_available) {
                    $categoryIds = $seller->listings()
                        ->available()
                        ->select('category_id');

                    $count = UrgentRequest::query()
                        ->live()
                        ->where('buyer_id', '!=', $seller->seller_id)
                        ->whereIn('category_id', $categoryIds)
                        ->count();
                }

                $request->attributes->set('urgentRequestOpportunityCount', $count);
            }

            $view->with('sellingActionCount', $request->attributes->get('sellingActionCount'));
            $view->with('buyerOpenOrderCount', $request->attributes->get('buyerOpenOrderCount'));
            $view->with('urgentRequestOpportunityCount', $request->attributes->get('urgentRequestOpportunityCount'));
        });
    }
}
