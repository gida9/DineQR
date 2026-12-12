<?php

namespace App\Services\Restaurant;

use App\Models\Restaurant\QrRestaurant;
use App\Enums\RestaurantRole;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final class VehicleBillingService
{
    public function __construct(
        private BillingService $money
    ) {}

    public function pay(
        QrRestaurant $restaurant,
        int $orderId,
        array $data,
        int $userId
    ): void {
        DB::transaction(function () use (
            $restaurant, $orderId, $data, $userId
        ) {
            $restaurant = QrRestaurant::query()
                ->lockForUpdate()
                ->findOrFail($restaurant->id);

            abort_unless($restaurant->is_active, 403);

            $member = DB::table('qr_restaurant_users')
                ->where('restaurant_id', $restaurant->id)
                ->where('user_id', $userId)
                ->where('is_active', true)
                ->first();

            $role = RestaurantRole::tryFrom(
                $member?->role ?? ''
            );

            abort_unless(
                $role?->allows('payments.manage'),
                403
            );

            $order = $restaurant->orders()
                ->where('source', 'drive_thru')
                ->whereNull('session_id')
                ->whereNull('table_id')
                ->lockForUpdate()
                ->findOrFail($orderId);

            $key = 'vehicle:'.$restaurant->id
                .':'.$orderId.':'.$data['reference'];

            $previous = DB::table('qr_payments')
                ->where('restaurant_id', $restaurant->id)
                ->where('order_id', $order->id)
                ->where('idempotency_key', $key)
                ->first();

            if ($previous) {
                abort_unless(
                    $previous->method === $data['method'] &&
                    $this->money->cents($previous->amount) ===
                        $this->money->cents($data['amount']),
                    409,
                    'Payment reference already used.'
                );

                return;
            }

            abort_unless(
                in_array(
                    $order->status,
                    ['ready', 'served'],
                    true
                ),
                422,
                'Order must be ready or served.'
            );

            abort_unless(
                in_array(
                    $data['method'],
                    ['cash', 'card'],
                    true
                ),
                422
            );

            $total = $this->money->cents($order->total);
            $paid = $this->money->cents($order->paid_total);
            $amount = $this->money->cents($data['amount']);

            abort_unless(
                $paid >= 0 &&
                $paid <= $total &&
                $amount > 0 &&
                $amount <= $total - $paid,
                422,
                'Payment exceeds outstanding balance.'
            );

            DB::table('qr_payments')->insert([
                'restaurant_id' => $restaurant->id,
                'order_id' => $order->id,
                'public_id' => (string) Str::uuid(),
                'idempotency_key' => $key,
                'method' => $data['method'],
                'reference' => $data['external_reference'] ?? null,
                'currency' => $order->currency,
                'amount' => $this->money->money($amount),
                'refunded_amount' => '0.00',
                'status' => 'paid',
                'recorded_by' => $userId,
                'paid_at' => now(),
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $newPaid = $paid + $amount;

            $order->forceFill([
                'paid_total' => $this->money->money($newPaid),
                'payment_status' => $newPaid === $total
                    ? 'paid' : 'partial',
                'paid_at' => $newPaid === $total
                    ? now() : null,
            ])->save();

        }, 3);
    }

    public function complete(
        QrRestaurant $restaurant,
        int $orderId,
        int $userId
    ): void {
        DB::transaction(function () use (
            $restaurant, $orderId, $userId
        ) {
            $restaurant = QrRestaurant::query()
                ->lockForUpdate()
                ->findOrFail($restaurant->id);

            abort_unless($restaurant->is_active, 403);

            $member = DB::table('qr_restaurant_users')
                ->where('restaurant_id', $restaurant->id)
                ->where('user_id', $userId)
                ->where('is_active', true)
                ->first();

            abort_unless(
                RestaurantRole::tryFrom(
                    $member?->role ?? ''
                )?->allows('payments.manage'),
                403
            );

            $order = $restaurant->orders()
                ->where('source', 'drive_thru')
                ->whereNull('session_id')
                ->whereNull('table_id')
                ->lockForUpdate()
                ->findOrFail($orderId);

            if ($order->status === 'completed') {
                return;
            }

            abort_unless($order->status === 'served', 422);

            abort_unless(
                $this->money->cents($order->total) ===
                $this->money->cents($order->paid_total),
                422,
                'Outstanding balance exists.'
            );

            $order->forceFill([
                'status' => 'completed',
                'completed_at' => now(),
            ])->save();

            DB::table('qr_order_status_history')->insert([
                'restaurant_id' => $restaurant->id,
                'order_id' => $order->id,
                'user_id' => $userId,
                'from_status' => 'served',
                'to_status' => 'completed',
                'actor_type' => 'cashier',
                'created_at' => now(),
            ]);
        }, 3);
    }
}
