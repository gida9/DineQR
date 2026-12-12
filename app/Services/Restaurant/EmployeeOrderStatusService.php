<?php

namespace App\Services\Restaurant;

use App\Models\Restaurant\QrOrder;
use App\Models\Restaurant\QrRestaurant;
use App\Models\Restaurant\QrRestaurantUser;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Order status changes made by signed-in employees from their workspace.
 *
 * Station-code transitions stay in StationController and are untouched;
 * this service applies the same transition rules but records the
 * authenticated employee as the actor.
 */
final class EmployeeOrderStatusService
{
    /**
     * Allowed transitions per workspace, with the permission each needs.
     */
    private const RULES = [
        'kitchen' => [
            'permission' => 'kitchen.manage',
            'transitions' => [
                'pending' => 'accepted',
                'accepted' => 'preparing',
                'preparing' => 'ready',
            ],
        ],
        'waiter' => [
            'permission' => 'orders.create',
            'transitions' => [
                'ready' => 'served',
            ],
        ],
    ];

    public function __construct(
        private readonly RestaurantContext $context
    ) {
    }

    public function transition(
        QrRestaurant $restaurant,
        User $employee,
        string $workspace,
        int $orderId,
        string $next
    ): QrOrder {
        abort_unless(isset(self::RULES[$workspace]), 404);

        $rule = self::RULES[$workspace];

        return DB::transaction(function () use (
            $restaurant, $employee, $workspace, $orderId, $next, $rule
        ) {
            $restaurant = QrRestaurant::query()
                ->lockForUpdate()
                ->findOrFail($restaurant->id);

            QrRestaurantUser::query()
                ->where('restaurant_id', $restaurant->id)
                ->where('user_id', $employee->id)
                ->lockForUpdate()
                ->first();

            // Throws 403 when the restaurant is inactive, the membership was
            // disabled, or the role lacks the workspace permission.
            $this->context->authorize(
                $employee,
                $restaurant,
                $rule['permission']
            );

            // Scoped to the current restaurant: an order from another
            // restaurant is reported as not found.
            $order = $restaurant->orders()
                ->when($workspace === 'waiter', fn ($q) =>
                    $q->where('order_type', 'dine_in')
                      ->whereNotNull('table_id'))
                ->lockForUpdate()
                ->findOrFail($orderId);

            $previous = $order->status;

            abort_unless(
                ($rule['transitions'][$previous] ?? null) === $next,
                422,
                'This order status change is not allowed.'
            );

            $order->forceFill([
                'status' => $next,
                $next.'_at' => now(),
            ])->save();

            DB::table('qr_order_status_history')->insert([
                'restaurant_id' => $restaurant->id,
                'order_id' => $order->id,
                'user_id' => $employee->id,
                'from_status' => $previous,
                'to_status' => $next,
                'actor_type' => $workspace,
                'reason' => 'Employee workspace',
                'created_at' => now(),
            ]);

            return $order;
        });
    }
}
