<?php

namespace App\Http\Middleware;

use App\Models\Restaurant\QrRestaurant;
use App\Services\Restaurant\RestaurantContext;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class EnsureRestaurantPermission
{
    public function handle(
        Request $request,
        Closure $next,
        string $permission
    ): Response {
        abort_unless($request->user(), 401);

        $restaurant = $request->route('restaurant');

        abort_unless(
            $restaurant instanceof QrRestaurant,
            404
        );

        $membership = app(RestaurantContext::class)
            ->authorize(
                $request->user(),
                $restaurant,
                $permission
            );

        $request->attributes->set(
            'restaurant',
            $restaurant
        );

        $request->attributes->set(
            'restaurant_membership',
            $membership
        );

        return $next($request);
    }
}
