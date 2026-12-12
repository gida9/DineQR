<?php

namespace App\Services\Restaurant;

use App\Models\Restaurant\QrRestaurant;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Read-side queries shared by the station-code screens and the
 * authenticated employee workspaces. Every query is scoped to one
 * restaurant.
 */
final class WorkspaceBoardService
{
    public const ACTIVE_STATUSES = ['pending', 'accepted', 'preparing', 'ready'];

    public function kitchenOrders(QrRestaurant $restaurant): Collection
    {
        return $restaurant->orders()
            ->whereIn('status', self::ACTIVE_STATUSES)
            ->with(['items.product', 'table'])
            ->oldest()
            ->get();
    }

    public function waiterTables(QrRestaurant $restaurant): Collection
    {
        return $restaurant->tables()
            ->where('is_active', true)
            ->with(['sessions' => fn ($q) => $q->where('status', 'open')])
            ->get();
    }

    public function waiterProducts(QrRestaurant $restaurant): Collection
    {
        return $restaurant->products()
            ->where('is_active', true)
            ->whereHas('category', fn ($q) => $q->where('is_active', true))
            ->with([
                'modifierGroups' => fn ($groups) =>
                    $groups
                        ->where('is_active', true)
                        ->where('restaurant_id', $restaurant->id)
                        ->with([
                            'options' => fn ($options) =>
                                $options
                                    ->where('is_active', true)
                                    ->where('restaurant_id', $restaurant->id)
                        ])
            ])
            ->orderBy('sort_order')
            ->get();
    }

    /**
     * Active dine-in orders. When $employeeId is given, only orders that
     * employee created plus every order that is ready to serve.
     */
    public function waiterOrders(
        QrRestaurant $restaurant,
        ?int $employeeId = null
    ): Collection {
        return $restaurant->orders()
            ->where('order_type', 'dine_in')
            ->whereNotNull('table_id')
            ->whereIn('status', self::ACTIVE_STATUSES)
            ->when($employeeId !== null, fn ($q) =>
                $q->where(fn ($q) => $q
                    ->where('created_by_user_id', $employeeId)
                    ->orWhere('status', 'ready')))
            ->with(['table', 'items.product'])
            ->latest()
            ->limit(100)
            ->get();
    }

    /**
     * Live state of every table, for the waiter feed.
     */
    public function tableStates(QrRestaurant $restaurant): Collection
    {
        return $restaurant->tables()
            ->with(['sessions' => fn ($q) =>
                $q->where('status', 'open')])
            ->get()
            ->map(function ($table) {
                $reserved = $table->reserved_until &&
                    Carbon::parse($table->reserved_until)->isFuture();

                $state = !$table->is_active
                    ? 'disabled'
                    : ($table->sessions->isNotEmpty()
                        ? 'occupied'
                        : ($reserved ? 'reserved' : 'available'));

                return [
                    'id' => $table->id,
                    'state' => $state,
                ];
            });
    }
}
