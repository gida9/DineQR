<?php

namespace App\Http\Controllers\Restaurant;

use App\Enums\RestaurantRole;
use App\Http\Controllers\Controller;
use App\Models\Restaurant\QrRestaurant;
use App\Models\Restaurant\QrRestaurantUser;
use App\Services\Restaurant\RestaurantContext;
use Illuminate\Http\Request;

final class PortalController extends Controller
{
    public function index(Request $request)
    {
        $memberships = QrRestaurantUser::query()
            ->where('user_id', $request->user()->id)
            ->where('is_active', true)
            ->whereHas('restaurant', function ($query) {
                $query->where('is_active', true);
            })
            ->with('restaurant')
            ->get();

        // Memberships carrying an unknown role are not offered at all.
        $memberships = $memberships
            ->filter(fn ($membership) =>
                RestaurantRole::tryFrom($membership->role) !== null)
            ->values();

        if ($memberships->count() === 1) {
            $membership = $memberships->first();

            return redirect()->route(
                RestaurantRole::from($membership->role)->workspaceRoute(),
                ['restaurant' => $membership->restaurant]
            );
        }

        return view('restaurant.select', compact('memberships'));
    }

    public function dashboard(
        Request $request,
        QrRestaurant $restaurant,
        RestaurantContext $context
    ) {
        $membership = $context->membership(
            $request->user(),
            $restaurant
        );

        $stats = [
            'Menu Categories' => $restaurant->categories()->count(),
            'Menu Products' => $restaurant->products()->count(),
            'Tables' => $restaurant->tables()->count(),
            'Orders' => $restaurant->orders()->count(),
        ];

        return view(
            'dashboard.index',
            compact('restaurant', 'membership', 'stats')
        );
    }
}
