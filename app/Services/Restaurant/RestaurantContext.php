<?php

namespace App\Services\Restaurant;

use App\Enums\RestaurantRole;
use App\Models\User;
use App\Models\Restaurant\QrRestaurant;
use App\Models\Restaurant\QrRestaurantUser;

final class RestaurantContext
{
    public function membership(
        User $user,
        QrRestaurant $restaurant
    ): QrRestaurantUser {
        abort_unless($restaurant->is_active, 403);

        $membership = QrRestaurantUser::query()
            ->where('restaurant_id', $restaurant->id)
            ->where('user_id', $user->id)
            ->where('is_active', true)
            ->first();

        abort_unless($membership, 403);

        abort_unless(
            RestaurantRole::tryFrom($membership->role),
            403
        );

        return $membership;
    }

    public function authorize(
        User $user,
        QrRestaurant $restaurant,
        string $permission
    ): QrRestaurantUser {
        $membership = $this->membership(
            $user,
            $restaurant
        );

        $role = RestaurantRole::from(
            $membership->role
        );

        abort_unless(
            $role->allows($permission),
            403
        );

        return $membership;
    }
}
